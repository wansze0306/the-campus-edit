<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Registrations of one event as returned by the Registration Information
 * API (field names exactly as documented in docs/api/IFA.md section 5).
 */

namespace App\Services\Attendance;

use App\Models\Registration;

final readonly class EventRegistrationList
{
    public const AVAILABLE = 'available';

    public const NOT_FOUND = 'not_found';

    public const UNAVAILABLE = 'unavailable';

    /**
     * @param  array<string, mixed>  $event  data.event of the API response
     * @param  list<array<string, mixed>>  $registrations  data.registrations of every page
     */
    private function __construct(
        public string $status,
        public array $event = [],
        public array $registrations = [],
    ) {}

    public static function available(array $event, array $registrations): self
    {
        return new self(self::AVAILABLE, $event, $registrations);
    }

    public static function notFound(): self
    {
        return new self(self::NOT_FOUND);
    }

    public static function unavailable(): self
    {
        return new self(self::UNAVAILABLE);
    }

    public function isAvailable(): bool
    {
        return $this->status === self::AVAILABLE;
    }

    /**
     * Active registrations according to the API (data.event.registeredCount).
     */
    public function registeredCount(): ?int
    {
        return isset($this->event['registeredCount']) ? (int) $this->event['registeredCount'] : null;
    }

    /**
     * @return list<int>
     */
    public function activeRegistrationIds(): array
    {
        return array_values(array_map(
            fn (array $row) => (int) $row['registrationID'],
            array_filter($this->registrations, fn (array $row) => ($row['status'] ?? null) === Registration::STATUS_REGISTERED)
        ));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $registrationId): ?array
    {
        foreach ($this->registrations as $row) {
            if ((int) ($row['registrationID'] ?? 0) === $registrationId) {
                return $row;
            }
        }

        return null;
    }
}
