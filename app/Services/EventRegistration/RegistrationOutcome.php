<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Result of a register or cancel attempt: the registration on success,
 * otherwise a reason code and an English message for the user.
 */

namespace App\Services\EventRegistration;

use App\Models\Registration;

final readonly class RegistrationOutcome
{
    public const USER_NOT_VERIFIED = 'user_not_verified';

    public const SERVICE_UNAVAILABLE = 'service_unavailable';

    public const EVENT_NOT_FOUND = 'event_not_found';

    public const NOT_ACTIVE = 'not_active';

    /** Added by Module 3 - Attendance Management: cancellation refused after check-in. */
    public const ALREADY_CHECKED_IN = 'already_checked_in';

    private function __construct(
        public bool $successful,
        public ?Registration $registration = null,
        public ?string $reason = null,
        public ?string $message = null,
    ) {}

    public static function success(Registration $registration): self
    {
        return new self(true, $registration);
    }

    public static function failure(string $reason, string $message): self
    {
        return new self(false, null, $reason, $message);
    }
}
