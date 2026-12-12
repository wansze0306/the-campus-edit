<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Client for the Attendance Information API. Sends real HTTP requests
 * through the shared ApiClient (X-API-KEY and X-Request-ID). Used by
 * Module 1 — Event Management on the organiser event detail page; Module 1
 * must not read Module 3 tables or controllers directly.
 */

namespace App\Services\Api;

class AttendanceServiceClient
{
    public function __construct(private readonly ApiClient $client) {}

    /**
     * @param  array{perPage?: int, page?: int}  $filters
     */
    public function getEventAttendance(int $eventId, array $filters = []): ApiResult
    {
        return $this->client->get("/api/v1/events/{$eventId}/attendance", $filters);
    }
}
