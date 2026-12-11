<?php

/**
 * Module: Event Registration (Module 2) - client for the Registration
 * Information and Registration History APIs.
 * Author: Gan Li Hui
 *
 * Sends real HTTP requests (through the shared ApiClient). Used by User
 * Management (Module 4) for the profile registration history and intended
 * for Attendance Management (Module 3), so no module reads Module 2's
 * tables or controllers directly.
 */

namespace App\Services\Api;

class RegistrationServiceClient
{
    public function __construct(private readonly ApiClient $client) {}

    /**
     * @param  array{status?: string, perPage?: int, page?: int}  $filters
     */
    public function getEventRegistrations(int $eventId, array $filters = []): ApiResult
    {
        return $this->client->get("/api/v1/events/{$eventId}/registrations", $filters);
    }

    /**
     * @param  array{status?: string, limit?: int}  $filters
     */
    public function getUserRegistrations(int $userId, array $filters = []): ApiResult
    {
        return $this->client->get("/api/v1/users/{$userId}/registrations", $filters);
    }
}
