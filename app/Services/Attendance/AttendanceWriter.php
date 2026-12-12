<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Records a check-in in one database transaction, shared by both
 * attendance strategies. No web service is called here.
 *
 * Lock order (the same as Module 2 cancellation and token issuance):
 * Event -> Registration -> Attendance QR token. Inside the locks the event
 * status, the check-in window and the registration status are checked
 * again, so an API answer that became stale (for example a cancellation
 * in between) is never trusted. For QR check-in the token is consumed with
 * a conditional UPDATE (only while unused, unrevoked and unexpired); if the
 * attendance insert then fails, the whole transaction rolls back and the
 * token stays usable. The unique keys on attendances are the final
 * safeguard against duplicates.
 */

namespace App\Services\Attendance;

use App\Models\Attendance;
use App\Models\AttendanceQrToken;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Patterns\AttendanceStrategy\AttendanceResult;
use App\Patterns\EventState\PublishedState;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class AttendanceWriter
{
    public const TRANSACTION_ATTEMPTS = 3;

    public function __construct(private readonly CheckInWindow $window) {}

    public function record(Event $event, int $registrationId, string $method, User $actor, ?AttendanceQrToken $token = null): AttendanceResult
    {
        try {
            return DB::transaction(
                fn () => $this->recordLocked($event->id, $registrationId, $method, $actor, $token),
                self::TRANSACTION_ATTEMPTS
            );
        } catch (UniqueConstraintViolationException) {
            return $this->alreadyCheckedIn();
        }
    }

    private function recordLocked(int $eventId, int $registrationId, string $method, User $actor, ?AttendanceQrToken $token): AttendanceResult
    {
        $event = Event::query()->whereKey($eventId)->lockForUpdate()->first();

        if ($event === null || $event->status !== PublishedState::NAME) {
            return AttendanceResult::failure(AttendanceResult::EVENT_NOT_ELIGIBLE, 'Check-in is only available for published events.');
        }

        $now = now('UTC');

        if (! $this->window->isOpen($event, $now)) {
            return AttendanceResult::failure(AttendanceResult::OUTSIDE_WINDOW, $this->window->closedMessage($event, $now));
        }

        $registration = Registration::query()
            ->whereKey($registrationId)
            ->where('event_id', $event->id)
            ->lockForUpdate()
            ->first();

        if ($registration === null) {
            return AttendanceResult::failure(AttendanceResult::NOT_REGISTERED, 'This person is not registered for this event.');
        }

        if (! $registration->isActive()) {
            return AttendanceResult::failure(AttendanceResult::REGISTRATION_CANCELLED, 'This registration has been cancelled, so the participant cannot check in.');
        }

        if ($registration->currentAttendance()->exists()) {
            return $this->alreadyCheckedIn();
        }

        if ($token !== null && ($failure = $this->consume($token, $registration, $actor, $now))) {
            return $failure;
        }

        $attendance = new Attendance;
        $attendance->forceFill([
            'registration_id' => $registration->id,
            'active_marker' => true,
            'method' => $method,
            'qr_token_id' => $token?->id,
            'checked_in_at' => $now,
            'checked_in_by' => $actor->id,
        ])->save();

        return AttendanceResult::success($attendance->setRelation('registration', $registration->setRelation('event', $event)));
    }

    /**
     * Consume the QR token exactly once. Null on success.
     */
    private function consume(AttendanceQrToken $token, Registration $registration, User $actor, CarbonInterface $now): ?AttendanceResult
    {
        $locked = AttendanceQrToken::query()
            ->whereKey($token->id)
            ->where('registration_id', $registration->id)
            ->lockForUpdate()
            ->first();

        if ($locked === null) {
            return AttendanceResult::failure(AttendanceResult::UNKNOWN_TOKEN, 'This QR code is not valid for this event.');
        }

        $consumed = AttendanceQrToken::query()
            ->whereKey($locked->id)
            ->whereNull('consumed_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', $now)
            ->update(['consumed_at' => $now, 'consumed_by' => $actor->id, 'updated_at' => $now]);

        if ($consumed === 1) {
            return null;
        }

        return match (true) {
            $locked->consumed_at !== null => AttendanceResult::failure(AttendanceResult::TOKEN_ALREADY_USED, 'This QR code has already been used.'),
            $locked->revoked_at !== null => AttendanceResult::failure(AttendanceResult::TOKEN_REVOKED, 'This QR code has been replaced or withdrawn. Ask the student to open a new one.'),
            default => AttendanceResult::failure(AttendanceResult::EXPIRED_TOKEN, 'This QR code has expired. Ask the student to refresh it.'),
        };
    }

    private function alreadyCheckedIn(): AttendanceResult
    {
        return AttendanceResult::failure(AttendanceResult::ALREADY_CHECKED_IN, 'This participant has already checked in.');
    }
}
