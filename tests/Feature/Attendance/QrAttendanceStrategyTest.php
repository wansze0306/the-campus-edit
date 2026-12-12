<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * QrAttendanceStrategy on its own: HMAC signature, expiry, one-time nonce,
 * replay, separation from the registration QR, rollback and lock order.
 */

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\AttendanceQrToken;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Patterns\AttendanceStrategy\AttendanceRequest;
use App\Patterns\AttendanceStrategy\AttendanceResult;
use App\Patterns\AttendanceStrategy\QrAttendanceStrategy;
use App\Services\Attendance\AttendanceQrTokenService;
use App\Services\Attendance\AttendanceTokenException;
use App\Services\Attendance\IssuedAttendanceToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Feature\Attendance\Concerns\FakesRegistrationApi;
use Tests\TestCase;

class QrAttendanceStrategyTest extends TestCase
{
    use FakesRegistrationApi;
    use RefreshDatabase;

    private Event $event;

    private User $student;

    private Registration $registration;

    private User $organiser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-18 01:30:00 UTC');
        config(['attendance.qr_secret' => 'base64:'.base64_encode(str_repeat('k', 32))]);
        $this->event = Event::factory()->published()->create([
            'start_at' => '2026-12-18 02:00:00',
            'end_at' => '2026-12-18 05:00:00',
        ]);
        $this->student = User::factory()->create(['name' => 'Aisha Tan', 'email' => 'aisha@student.test']);
        $this->registration = Registration::factory()->for($this->student)->forEvent($this->event)->create();
        $this->organiser = User::factory()->clubRepresentative()->create();
        $this->fakeRegistrationApi();
    }

    public function test_valid_qr_records_attendance_and_consumes_the_token(): void
    {
        $issued = $this->issue();

        $result = $this->scan($issued->payload);

        $this->assertTrue($result->successful, (string) $result->message);
        $attendance = Attendance::sole();
        $this->assertSame(Attendance::METHOD_QR, $attendance->method);
        $this->assertSame($issued->token->id, $attendance->qr_token_id);
        $this->assertSame($this->organiser->id, $attendance->checked_in_by);
        $token = $issued->token->fresh();
        $this->assertNotNull($token->consumed_at);
        $this->assertSame($this->organiser->id, $token->consumed_by);
        $this->assertNoApiCallInsideTransaction();
    }

    public function test_payload_is_signed_opaque_and_free_of_personal_data(): void
    {
        $payload = $this->issue()->payload;

        $this->assertMatchesRegularExpression(AttendanceQrTokenService::PATTERN, $payload);
        foreach (['Aisha', 'aisha@student.test', $this->registration->registration_code, '.'.$this->registration->id.'.'] as $secret) {
            $this->assertStringNotContainsString($secret, $payload);
        }
        $this->assertSame(64, strlen(AttendanceQrToken::sole()->nonce_hash));
        $this->assertStringNotContainsString(AttendanceQrToken::sole()->nonce_hash, $payload);
    }

    public function test_forged_signature_is_rejected(): void
    {
        [$version, $nonce, $expires] = explode('.', $this->issue()->payload);
        $forged = implode('.', [$version, $nonce, $expires, str_repeat('A', 43)]);

        $this->assertSame(AttendanceResult::FORGED_TOKEN, $this->scan($forged)->reason);
        $this->assertSame(0, Attendance::count());
    }

    public function test_modified_nonce_or_expiry_is_rejected(): void
    {
        [$version, $nonce, $expires, $signature] = explode('.', $this->issue()->payload);
        $otherNonce = ($nonce[0] === 'A' ? 'B' : 'A').substr($nonce, 1);

        $this->assertSame(AttendanceResult::FORGED_TOKEN, $this->scan("{$version}.{$otherNonce}.{$expires}.{$signature}")->reason);
        $this->assertSame(AttendanceResult::FORGED_TOKEN, $this->scan($version.'.'.$nonce.'.'.($expires + 3600).'.'.$signature)->reason);
        $this->assertSame(0, Attendance::count());
    }

    public function test_token_signed_with_another_secret_is_rejected(): void
    {
        $payload = $this->issue()->payload;
        config(['attendance.qr_secret' => 'base64:'.base64_encode(str_repeat('z', 32))]);

        $this->assertSame(AttendanceResult::FORGED_TOKEN, $this->scan($payload)->reason);
    }

    public function test_expired_token_is_rejected_after_the_ttl(): void
    {
        $payload = $this->issue()->payload;

        $this->travel(119)->seconds();
        $this->assertSame(1, AttendanceQrToken::query()->where('expires_at', '>', now())->count());

        $this->travel(1)->seconds();
        $this->assertSame(AttendanceResult::EXPIRED_TOKEN, $this->scan($payload)->reason);
        $this->assertSame(0, Attendance::count());
    }

    public function test_ttl_is_configurable(): void
    {
        config(['attendance.qr_ttl_seconds' => 30]);

        $issued = $this->issue();

        $this->assertSame('2026-12-18 01:30:30', $issued->expiresAt->format('Y-m-d H:i:s'));
    }

    public function test_unknown_nonce_is_rejected(): void
    {
        $payload = $this->issue()->payload;
        AttendanceQrToken::query()->delete();

        $this->assertSame(AttendanceResult::UNKNOWN_TOKEN, $this->scan($payload)->reason);
    }

    public function test_replaced_token_is_revoked(): void
    {
        $first = $this->issue();
        $second = $this->issue();

        $this->assertNotNull($first->token->fresh()->revoked_at);
        $this->assertSame(AttendanceResult::TOKEN_REVOKED, $this->scan($first->payload)->reason);
        $this->assertTrue($this->scan($second->payload)->successful);
    }

    public function test_replayed_token_is_rejected(): void
    {
        $payload = $this->issue()->payload;

        $this->assertTrue($this->scan($payload)->successful);
        $replay = $this->scan($payload);

        $this->assertSame(AttendanceResult::TOKEN_ALREADY_USED, $replay->reason);
        $this->assertSame(1, Attendance::count());
    }

    public function test_consumed_nonce_cannot_be_reused_even_after_a_correction(): void
    {
        $payload = $this->issue()->payload;
        $this->assertTrue($this->scan($payload)->successful);
        Attendance::sole()->forceFill(['active_marker' => null, 'voided_at' => now(), 'voided_by' => $this->organiser->id, 'void_reason' => 'Test'])->save();

        $this->assertSame(AttendanceResult::TOKEN_ALREADY_USED, $this->scan($payload)->reason);
        $this->assertSame(0, Attendance::current()->count());
    }

    public function test_consumption_is_rechecked_on_the_locked_token_row(): void
    {
        $issued = $this->issue();
        $this->afterRegistrationApiCall = fn () => AttendanceQrToken::query()->whereKey($issued->token->id)->update(['consumed_at' => now()]);

        $this->assertSame(AttendanceResult::TOKEN_ALREADY_USED, $this->scan($issued->payload)->reason);
        $this->assertSame(0, Attendance::count());
    }

    public function test_registration_qr_is_never_accepted_as_attendance(): void
    {
        $result = $this->scan($this->registration->confirmationUrl());

        $this->assertSame(AttendanceResult::INVALID_TOKEN, $result->reason);
        $this->assertSame(AttendanceResult::INVALID_TOKEN, $this->scan($this->registration->registration_code)->reason);
        $this->assertSame([], $this->registrationApiCalls);
    }

    public function test_token_for_another_event_is_rejected(): void
    {
        $payload = $this->issue()->payload;
        $otherEvent = Event::factory()->published()->create(['start_at' => '2026-12-18 02:00:00', 'end_at' => '2026-12-18 05:00:00']);

        $result = app(QrAttendanceStrategy::class)->record(AttendanceRequest::qr($otherEvent, $this->organiser, $payload));

        $this->assertSame(AttendanceResult::WRONG_EVENT, $result->reason);
        $this->assertNull(AttendanceQrToken::sole()->consumed_at);
    }

    public function test_registration_cancelled_after_issue_is_rejected_and_token_kept(): void
    {
        $payload = $this->issue()->payload;
        $this->registration->forceFill(['status' => Registration::STATUS_CANCELLED, 'active_marker' => null, 'cancelled_at' => now()])->save();

        $this->assertSame(AttendanceResult::REGISTRATION_CANCELLED, $this->scan($payload)->reason);
        $this->assertNull(AttendanceQrToken::sole()->consumed_at);
    }

    public function test_failed_insert_rolls_back_the_token_consumption(): void
    {
        $issued = $this->issue();
        Attendance::creating(fn () => throw new RuntimeException('Simulated database failure.'));

        try {
            $this->scan($issued->payload);
            $this->fail('The simulated failure was not raised.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulated database failure.', $e->getMessage());
        }

        $this->assertNull($issued->token->fresh()->consumed_at);
        $this->assertSame(0, Attendance::count());
    }

    public function test_locks_event_then_registration_then_token(): void
    {
        $payload = $this->issue()->payload;
        $tables = [];
        DB::listen(function ($query) use (&$tables) {
            if (DB::transactionLevel() > $this->baselineTransactionLevel
                && preg_match('/^select .* from "(events|registrations|attendance_qr_tokens)" where "\1"."id" = \?/i', $query->sql, $match) === 1) {
                $tables[] = $match[1];
            }
        });

        $this->assertTrue($this->scan($payload)->successful);
        $this->assertSame(['events', 'registrations', 'attendance_qr_tokens'], $tables);
    }

    public function test_tokens_are_only_issued_to_the_owner_of_an_active_registration(): void
    {
        $this->assertIssueRefused(User::factory()->create(), 'This registration does not belong to your account.');

        $this->registration->forceFill(['status' => Registration::STATUS_CANCELLED, 'active_marker' => null, 'cancelled_at' => now()])->save();
        $this->assertIssueRefused($this->student, 'A cancelled registration has no attendance QR code.');
    }

    public function test_tokens_are_not_issued_after_the_event_or_after_check_in(): void
    {
        Attendance::factory()->forRegistration($this->registration)->create();
        $this->assertIssueRefused($this->student, 'You have already checked in to this event.');

        $this->travelTo('2026-12-18 05:00:00 UTC');
        $this->assertIssueRefused($this->student, 'This event has ended, so attendance QR codes are no longer issued.');
        $this->assertSame(0, AttendanceQrToken::count());
    }

    public function test_tokens_are_not_issued_before_the_check_in_window_opens(): void
    {
        $this->travelTo('2026-12-18 00:50:00 UTC');

        $this->assertIssueRefused($this->student, 'Check-in opens at 18 Dec 2026, 9:00 AM (Malaysia Time (MYT, UTC+8)).');
        $this->assertSame(0, AttendanceQrToken::count());
    }

    public function test_short_explicit_secret_is_refused(): void
    {
        config(['attendance.qr_secret' => 'too-short']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ATTENDANCE_QR_SECRET must be at least 32 bytes.');
        $this->issue();
    }

    public function test_key_is_derived_from_app_key_when_no_secret_is_set(): void
    {
        config(['attendance.qr_secret' => null]);
        $payload = $this->issue()->payload;

        $this->assertTrue($this->scan($payload)->successful);
    }

    private function issue(): IssuedAttendanceToken
    {
        return app(AttendanceQrTokenService::class)->issue($this->registration, $this->student);
    }

    private function scan(string $payload): AttendanceResult
    {
        return app(QrAttendanceStrategy::class)->record(AttendanceRequest::qr($this->event, $this->organiser, $payload));
    }

    private function assertIssueRefused(User $user, string $message): void
    {
        try {
            app(AttendanceQrTokenService::class)->issue($this->registration, $user);
            $this->fail('A token was issued.');
        } catch (AttendanceTokenException $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}
