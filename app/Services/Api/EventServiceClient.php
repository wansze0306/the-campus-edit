<?php

/**
 * Module: Event Management (Module 1) - client for the Event Information API.
 * Author: Lee Wan Sze
 *
 * Sends real HTTP requests (through the shared ApiClient) to the Event
 * Information API. Intended for Event Registration (Module 2) and any
 * other module that needs event details, so no module reads Module 1's
 * tables or controllers directly.
 */

namespace App\Services\Api;

class EventServiceClient
{
    public function __construct(private readonly ApiClient $client) {}

    /**
     * @param  array{status?: string, category?: string, organisationID?: int, from?: string, to?: string, upcoming?: bool, perPage?: int, page?: int}  $filters
     */
    public function listEvents(array $filters = []): ApiResult
    {
        if (array_key_exists('upcoming', $filters)) {
            $filters['upcoming'] = $filters['upcoming'] ? 1 : 0;
        }

        return $this->client->get('/api/v1/events', $filters);
    }

    public function getEvent(int $eventId): ApiResult
    {
        return $this->client->get("/api/v1/events/{$eventId}");
    }

    /**
     * True only when the Event Information API confirms the event exists
     * and is currently open for registration.
     */
    public function isOpenForRegistration(int $eventId): bool
    {
        $result = $this->getEvent($eventId);

        return $result->isSuccess()
            && is_array($result->data)
            && ($result->data['isOpenForRegistration'] ?? false) === true;
    }
}
