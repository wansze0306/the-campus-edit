<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Design Pattern: Strategy - common result returned by every strategy.
 *
 * Success carries the new attendance record; failure carries a reason code
 * and an English message that is safe to show to the organiser.
 */

namespace App\Patterns\AttendanceStrategy;

use App\Models\Attendance;

final readonly class AttendanceResult
{
    // Registration and event eligibility (both strategies)
    public const NOT_REGISTERED = 'not_registered';

    public const REGISTRATION_CANCELLED = 'registration_cancelled';

    public const ALREADY_CHECKED_IN = 'already_checked_in';

    public const EVENT_NOT_ELIGIBLE = 'event_not_eligible';

    public const OUTSIDE_WINDOW = 'outside_window';

    public const SERVICE_UNAVAILABLE = 'service_unavailable';

    // QR token checks (QR strategy only)
    public const INVALID_TOKEN = 'invalid_token';

    public const FORGED_TOKEN = 'forged_token';

    public const EXPIRED_TOKEN = 'expired_token';

    public const UNKNOWN_TOKEN = 'unknown_token';

    public const TOKEN_ALREADY_USED = 'token_already_used';

    public const TOKEN_REVOKED = 'token_revoked';

    public const WRONG_EVENT = 'wrong_event';

    // Attendance correction
    public const NOT_CURRENT = 'not_current';

    private function __construct(
        public bool $successful,
        public ?Attendance $attendance = null,
        public ?string $reason = null,
        public ?string $message = null,
    ) {}

    public static function success(Attendance $attendance): self
    {
        return new self(true, $attendance);
    }

    public static function failure(string $reason, string $message): self
    {
        return new self(false, null, $reason, $message);
    }
}
