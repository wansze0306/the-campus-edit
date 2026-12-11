<?php

/**
 * Module: User Management (Module 4) - client for the User Information API.
 * Author: Rafael Hon Zhong Hang
 *
 * Consumed by Event Management (Module 1) to verify event organisers and by
 * Event Registration (Module 2) to verify registering students.
 */

namespace App\Services\Api;

class UserServiceClient
{
    public function __construct(private readonly ApiClient $client) {}

    public function getUser(int $userId): ApiResult
    {
        return $this->client->get("/api/v1/users/{$userId}");
    }

    /**
     * True only when the User Information API confirms the user exists and
     * holds one of the given roles.
     */
    public function userHasRole(int $userId, string ...$roleNames): bool
    {
        $result = $this->getUser($userId);

        return $result->isSuccess()
            && is_array($result->data)
            && in_array($result->data['role'] ?? null, $roleNames, true);
    }
}
