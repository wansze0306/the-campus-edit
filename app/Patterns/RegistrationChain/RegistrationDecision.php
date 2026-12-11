<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Result of the registration chain: passed, or the reason code and the
 * English message of the first rule that failed.
 */

namespace App\Patterns\RegistrationChain;

final readonly class RegistrationDecision
{
    public const NOT_PUBLISHED = 'not_published';

    public const EVENT_STARTED = 'event_started';

    public const DEADLINE_PASSED = 'deadline_passed';

    public const DUPLICATE = 'duplicate';

    public const CAPACITY_FULL = 'capacity_full';

    private function __construct(
        public bool $passed,
        public ?string $reason = null,
        public ?string $message = null,
    ) {}

    public static function pass(): self
    {
        return new self(true);
    }

    public static function fail(string $reason, string $message): self
    {
        return new self(false, $reason, $message);
    }
}
