<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Registration availability of an event, calculated from the event row and
 * its active registrations (never stored or hardcoded):
 *
 *   PAST   - the event has ended.
 *   CLOSED - the event has started or the registration deadline has passed.
 *   FULL   - active registrations have reached the capacity.
 *   OPEN   - published, before the deadline and start, with seats left.
 *
 * The rules are checked in that order, so an ended event is PAST rather
 * than CLOSED, and a closed event is CLOSED even if it is also full.
 * Events that are not published have no availability (null).
 */

namespace App\Support;

use App\Models\Event;

final readonly class RegistrationAvailability
{
    public const OPEN = 'open';

    public const FULL = 'full';

    public const CLOSED = 'closed';

    public const PAST = 'past';

    private function __construct(
        public string $status,
        public int $capacity,
        public int $taken,
    ) {}

    /**
     * Uses the active_registrations_count attribute when it was loaded
     * with withCount(), otherwise counts the active registrations.
     */
    public static function for(Event $event): ?self
    {
        if (! $event->state()->acceptsRegistrations()) {
            return null;
        }

        $taken = (int) ($event->active_registrations_count ?? $event->activeRegistrations()->count());
        $now = now();

        $status = match (true) {
            $event->end_at->lessThanOrEqualTo($now) => self::PAST,
            $event->start_at->lessThanOrEqualTo($now),
            $event->registration_deadline?->lessThanOrEqualTo($now) === true => self::CLOSED,
            $taken >= $event->capacity => self::FULL,
            default => self::OPEN,
        };

        return new self($status, $event->capacity, $taken);
    }

    public function remaining(): int
    {
        return max(0, $this->capacity - $this->taken);
    }

    public function isOpen(): bool
    {
        return $this->status === self::OPEN;
    }

    public function label(): string
    {
        return strtoupper($this->status);
    }
}
