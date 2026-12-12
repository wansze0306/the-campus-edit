<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Design Pattern: Strategy - Strategy interface.
 *
 * Common contract of every way of recording attendance. Each concrete
 * strategy performs its own checks (for example QR signature, expiry and
 * nonce) and then records the check-in; callers only see this interface
 * and an AttendanceResult.
 */

namespace App\Patterns\AttendanceStrategy;

interface AttendanceStrategy
{
    /**
     * Attendance method stored with the record (Attendance::METHOD_*).
     */
    public function method(): string;

    public function record(AttendanceRequest $request): AttendanceResult;
}
