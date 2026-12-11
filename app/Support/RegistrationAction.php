<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * The registration action a visitor sees for an event (event page panel
 * and All Events cards). Calculated on the server from the event row,
 * its active registrations and the visitor's own latest registration;
 * nothing is taken from the browser. Registering itself is still decided
 * by the Chain of Responsibility inside RegistrationService.
 */

namespace App\Support;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;

final readonly class RegistrationAction
{
    public const REGISTER = 'register';

    public const REGISTERED = 'registered';

    public const FULL = 'full';

    public const CLOSED = 'closed';

    public const STARTED = 'started';

    public const PAST = 'past';

    public const CANCELLED = 'cancelled';

    public const STUDENTS_ONLY = 'students-only';

    private const LABELS = [
        self::REGISTER => 'REGISTER NOW',
        self::REGISTERED => 'VIEW MY REGISTRATION',
        self::FULL => 'FULLY BOOKED',
        self::CLOSED => 'REGISTRATION CLOSED',
        self::STARTED => 'EVENT STARTED',
        self::PAST => 'PAST EVENT',
        self::CANCELLED => 'REGISTRATION CANCELLED',
        self::STUDENTS_ONLY => 'STUDENT REGISTRATION ONLY',
    ];

    private function __construct(
        public string $state,
        public RegistrationAvailability $availability,
        public ?Registration $registration,
        public bool $canRegister,
    ) {}

    /**
     * @param  Registration|null  $latest  The visitor's most recent registration for this event (active or cancelled).
     */
    public static function for(Event $event, ?User $user, ?Registration $latest): ?self
    {
        $availability = RegistrationAvailability::for($event);

        if ($availability === null) {
            return null;
        }

        $isStudent = $user === null || $user->can('create', Registration::class);
        $active = $latest?->isActive() ? $latest : null;
        $opensForVisitor = $availability->isOpen() && $isStudent;

        $state = match (true) {
            $availability->status === RegistrationAvailability::PAST => self::PAST,
            $active !== null => self::REGISTERED,
            $event->start_at->lessThanOrEqualTo(now()) => self::STARTED,
            $availability->status === RegistrationAvailability::CLOSED => self::CLOSED,
            $availability->status === RegistrationAvailability::FULL => self::FULL,
            $latest !== null => self::CANCELLED,
            ! $isStudent => self::STUDENTS_ONLY,
            default => self::REGISTER,
        };

        return new self($state, $availability, $latest, $state !== self::REGISTERED && $opensForVisitor);
    }

    public function label(): string
    {
        return self::LABELS[$this->state];
    }

    /** Whether the label leads somewhere the visitor can act (register or view the registration). */
    public function isActionable(): bool
    {
        return $this->state === self::REGISTER || $this->state === self::REGISTERED || $this->canRegister;
    }

    /**
     * Latest registration of the user for each event, keyed by event ID.
     *
     * @param  list<int>  $eventIds
     * @return array<int, Registration>
     */
    public static function latestRegistrations(?User $user, array $eventIds): array
    {
        if ($user === null || $eventIds === []) {
            return [];
        }

        return Registration::query()
            ->where('user_id', $user->id)
            ->whereIn('event_id', $eventIds)
            ->orderBy('registered_at')
            ->orderBy('id')
            ->get()
            ->keyBy('event_id')
            ->all();
    }
}
