<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Event details received from the Event Information API (Module 1) over
 * HTTP. Used to confirm that the event exists and is visible to services;
 * the final registration checks always use the locked database row.
 */

namespace App\Services\EventRegistration;

use Carbon\CarbonImmutable;

final readonly class EventSnapshot
{
    public function __construct(
        public int $eventId,
        public string $title,
        public string $status,
        public bool $isOpenForRegistration,
        public int $capacity,
        public CarbonImmutable $startAt,
        public ?CarbonImmutable $registrationDeadline,
    ) {}

    /**
     * @param  array<string, mixed>  $data  The "data" object of the Event Information API.
     */
    public static function fromApi(array $data): ?self
    {
        if (! isset($data['eventID'], $data['title'], $data['status'], $data['capacity'], $data['startAt'])) {
            return null;
        }

        return new self(
            eventId: (int) $data['eventID'],
            title: (string) $data['title'],
            status: (string) $data['status'],
            isOpenForRegistration: ($data['isOpenForRegistration'] ?? false) === true,
            capacity: (int) $data['capacity'],
            startAt: CarbonImmutable::parse($data['startAt'])->utc(),
            registrationDeadline: isset($data['registrationDeadline']) ? CarbonImmutable::parse($data['registrationDeadline'])->utc() : null,
        );
    }
}
