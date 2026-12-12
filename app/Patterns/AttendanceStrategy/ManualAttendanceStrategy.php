<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Design Pattern: Strategy - Concrete strategy (manual check-in).
 *
 * An authorised organiser picks a participant from the list. The
 * registration is verified through the Registration Information API
 * (outside any transaction), then AttendanceWriter rechecks it on locked
 * rows and records the check-in.
 */

namespace App\Patterns\AttendanceStrategy;

use App\Models\Attendance;
use App\Services\Attendance\AttendanceWriter;
use App\Services\Attendance\RegistrationVerifier;
use InvalidArgumentException;

final class ManualAttendanceStrategy implements AttendanceStrategy
{
    public function __construct(
        private readonly RegistrationVerifier $verifier,
        private readonly AttendanceWriter $writer,
    ) {}

    public function method(): string
    {
        return Attendance::METHOD_MANUAL;
    }

    public function record(AttendanceRequest $request): AttendanceResult
    {
        $registrationId = $request->registrationId
            ?? throw new InvalidArgumentException('A manual check-in needs a registration ID.');

        if ($failure = $this->verifier->check($request->event, $registrationId)) {
            return $failure;
        }

        return $this->writer->record($request->event, $registrationId, $this->method(), $request->actor);
    }
}
