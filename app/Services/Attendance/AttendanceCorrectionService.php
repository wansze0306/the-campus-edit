<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Authorised correction of an accidental check-in. The record is never
 * deleted: it is voided (active_marker NULL, voided_at, voided_by and a
 * reason), which keeps the audit trail and lets the participant check in
 * again. Only allowed while the event's check-in window is open.
 *
 * Lock order: Event -> Registration -> Attendance (the same order as
 * check-in and Module 2 cancellation).
 */

namespace App\Services\Attendance;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Patterns\AttendanceStrategy\AttendanceResult;
use Illuminate\Support\Facades\DB;

final class AttendanceCorrectionService
{
    public function __construct(private readonly CheckInWindow $window) {}

    public function void(Attendance $attendance, User $actor, string $reason): AttendanceResult
    {
        return DB::transaction(function () use ($attendance, $actor, $reason) {
            $registration = Registration::query()->select(['id', 'event_id'])->findOrFail($attendance->registration_id);
            $event = Event::query()->whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
            Registration::query()->whereKey($registration->id)->lockForUpdate()->firstOrFail();
            $locked = Attendance::query()->whereKey($attendance->id)->lockForUpdate()->firstOrFail();
            $now = now('UTC');

            if (! $this->window->isOpen($event, $now)) {
                return AttendanceResult::failure(
                    AttendanceResult::OUTSIDE_WINDOW,
                    'Check-ins can only be corrected while the check-in window is open. '.$this->window->closedMessage($event, $now)
                );
            }

            if (! $locked->isCurrent()) {
                return AttendanceResult::failure(AttendanceResult::NOT_CURRENT, 'This check-in has already been corrected.');
            }

            $locked->forceFill([
                'active_marker' => null,
                'voided_at' => $now,
                'voided_by' => $actor->id,
                'void_reason' => trim($reason),
            ])->save();

            return AttendanceResult::success($locked);
        });
    }
}
