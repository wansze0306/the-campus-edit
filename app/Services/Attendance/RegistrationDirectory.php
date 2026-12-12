<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Reads all registrations of one event from the Registration Information
 * API of Event Registration (Module 2), over real HTTP, page by page
 * (100 per call). The answer is kept for the rest of the request so a page
 * never calls the API twice for the same event.
 */

namespace App\Services\Attendance;

use App\Models\Event;
use App\Services\Api\RegistrationServiceClient;

final class RegistrationDirectory
{
    public const PER_PAGE = 100;

    /** @var array<int, EventRegistrationList> */
    private array $lists = [];

    public function __construct(private readonly RegistrationServiceClient $registrations) {}

    public function forEvent(Event $event): EventRegistrationList
    {
        return $this->lists[$event->id] ??= $this->load($event->id);
    }

    private function load(int $eventId): EventRegistrationList
    {
        $rows = [];
        $summary = [];
        $page = 1;

        do {
            $result = $this->registrations->getEventRegistrations($eventId, ['perPage' => self::PER_PAGE, 'page' => $page]);

            if ($result->isFail() && $result->httpStatus === 404) {
                return EventRegistrationList::notFound();
            }

            if (! $result->isSuccess() || ! is_array($result->data['registrations'] ?? null) || ! is_array($result->data['event'] ?? null)) {
                return EventRegistrationList::unavailable();
            }

            $summary = $result->data['event'];
            array_push($rows, ...$result->data['registrations']);
            $lastPage = (int) ($result->data['pagination']['lastPage'] ?? 1);
            $page++;
        } while ($page <= $lastPage);

        return EventRegistrationList::available($summary, $rows);
    }
}
