<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Issues and verifies attendance QR tokens (threat mitigation: QR forgery
 * and replay). Completely separate from the Phase 3 registration QR, which
 * only links to the public confirmation page.
 *
 * Payload: TCEA1.{nonce}.{expires}.{signature}
 * - nonce: 32 bytes from random_bytes(), base64url (43 characters)
 * - expires: Unix time in seconds (10 digits)
 * - signature: base64url(HMAC-SHA256(key, "TCEA1|nonce|expires"))
 * The payload carries no registration ID, user ID, name or email: the
 * server finds the registration from the SHA-256 hash of the nonce. The
 * signature is compared with hash_equals() (constant time).
 */

namespace App\Services\Attendance;

use App\Models\AttendanceQrToken;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Patterns\AttendanceStrategy\AttendanceResult;
use App\Patterns\EventState\PublishedState;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class AttendanceQrTokenService
{
    public const VERSION = 'TCEA1';

    public const PATTERN = '/^TCEA1\.([A-Za-z0-9_-]{43})\.(\d{10})\.([A-Za-z0-9_-]{43})$/';

    private const MIN_SECRET_BYTES = 32;

    public function __construct(private readonly CheckInWindow $window) {}

    /**
     * Issue a new token for the student's own active registration and revoke
     * the earlier unused ones. Locks Event -> Registration -> tokens.
     *
     * @throws AttendanceTokenException when no token may be issued
     */
    public function issue(Registration $registration, User $student): IssuedAttendanceToken
    {
        return DB::transaction(function () use ($registration, $student) {
            $event = Event::query()->whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
            $locked = Registration::query()->whereKey($registration->id)->lockForUpdate()->firstOrFail();
            $now = now('UTC');

            if ($locked->user_id !== $student->id) {
                throw new AttendanceTokenException('This registration does not belong to your account.');
            }

            if (! $locked->isActive()) {
                throw new AttendanceTokenException('A cancelled registration has no attendance QR code.');
            }

            if ($event->status !== PublishedState::NAME) {
                throw new AttendanceTokenException('Attendance QR codes are only available for published events.');
            }

            if (! $this->window->isOpen($event, $now)) {
                throw new AttendanceTokenException(
                    $this->window->hasEnded($event, $now)
                        ? 'This event has ended, so attendance QR codes are no longer issued.'
                        : $this->window->closedMessage($event, $now)
                );
            }

            if ($locked->currentAttendance()->exists()) {
                throw new AttendanceTokenException('You have already checked in to this event.');
            }

            AttendanceQrToken::query()
                ->where('registration_id', $locked->id)
                ->whereNull('consumed_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => $now, 'updated_at' => $now]);

            $nonce = self::base64Url(random_bytes(32));
            $expiresAt = CarbonImmutable::instance($now)->addSeconds((int) config('attendance.qr_ttl_seconds', 120));

            $token = new AttendanceQrToken;
            $token->forceFill([
                'registration_id' => $locked->id,
                'nonce_hash' => AttendanceQrToken::hashNonce($nonce),
                'expires_at' => $expiresAt,
            ])->save();

            return new IssuedAttendanceToken($this->sign($nonce, $expiresAt->getTimestamp()), $expiresAt, $token);
        });
    }

    /**
     * Verify signature, expiry and nonce of a scanned payload for the event
     * being checked in. Read-only: the token is consumed by AttendanceWriter.
     */
    public function resolve(string $payload, Event $event): AttendanceQrToken|AttendanceResult
    {
        if (preg_match(self::PATTERN, trim($payload), $parts) !== 1) {
            return AttendanceResult::failure(AttendanceResult::INVALID_TOKEN, 'This is not a THE CAMPUS EDIT attendance QR code.');
        }

        [, $nonce, $expires, $signature] = $parts;

        if (! hash_equals($this->signature($nonce, (int) $expires), $signature)) {
            return AttendanceResult::failure(AttendanceResult::FORGED_TOKEN, 'This QR code failed the security check and was rejected.');
        }

        $now = now('UTC');

        if ((int) $expires <= $now->getTimestamp()) {
            return AttendanceResult::failure(AttendanceResult::EXPIRED_TOKEN, 'This QR code has expired. Ask the student to refresh it.');
        }

        $token = AttendanceQrToken::query()->with('registration')->where('nonce_hash', AttendanceQrToken::hashNonce($nonce))->first();

        if ($token === null) {
            return AttendanceResult::failure(AttendanceResult::UNKNOWN_TOKEN, 'This QR code is not recognised.');
        }

        if ($token->consumed_at !== null) {
            return AttendanceResult::failure(AttendanceResult::TOKEN_ALREADY_USED, 'This QR code has already been used.');
        }

        if ($token->revoked_at !== null) {
            return AttendanceResult::failure(AttendanceResult::TOKEN_REVOKED, 'This QR code has been replaced or withdrawn. Ask the student to open a new one.');
        }

        if (! $token->expires_at->greaterThan($now)) {
            return AttendanceResult::failure(AttendanceResult::EXPIRED_TOKEN, 'This QR code has expired. Ask the student to refresh it.');
        }

        if ($token->registration?->event_id !== $event->id) {
            return AttendanceResult::failure(AttendanceResult::WRONG_EVENT, 'This QR code belongs to a different event.');
        }

        return $token;
    }

    private function sign(string $nonce, int $expires): string
    {
        return self::VERSION.'.'.$nonce.'.'.$expires.'.'.$this->signature($nonce, $expires);
    }

    private function signature(string $nonce, int $expires): string
    {
        return self::base64Url(hash_hmac('sha256', self::VERSION.'|'.$nonce.'|'.$expires, $this->key(), true));
    }

    /**
     * ATTENDANCE_QR_SECRET when set (plain or "base64:..."), otherwise a key
     * derived from APP_KEY with HKDF so the two keys are never the same.
     */
    private function key(): string
    {
        $secret = (string) config('attendance.qr_secret');

        if ($secret !== '') {
            $key = str_starts_with($secret, 'base64:') ? (string) base64_decode(substr($secret, 7), true) : $secret;

            if (strlen($key) < self::MIN_SECRET_BYTES) {
                throw new RuntimeException('ATTENDANCE_QR_SECRET must be at least 32 bytes.');
            }

            return $key;
        }

        $appKey = (string) config('app.key');
        $appKey = str_starts_with($appKey, 'base64:') ? (string) base64_decode(substr($appKey, 7), true) : $appKey;

        if ($appKey === '') {
            throw new RuntimeException('Set ATTENDANCE_QR_SECRET or APP_KEY before issuing attendance QR codes.');
        }

        return hash_hkdf('sha256', $appKey, 32, 'the-campus-edit/attendance-qr/v1');
    }

    private static function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
