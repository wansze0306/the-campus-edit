<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Web service consumption: confirms through the User Information API of
 * Module 4 (User Management), over real HTTP via UserServiceClient, that
 * the registering account exists and is a student.
 */

namespace App\Services\EventRegistration;

use App\Models\Role;
use App\Services\Api\UserServiceClient;

class StudentVerifier
{
    public function __construct(private readonly UserServiceClient $users) {}

    /**
     * @return string|null Null when verified, otherwise an English message for the user.
     */
    public function verify(int $userId): ?string
    {
        $result = $this->users->getUser($userId);

        if ($result->isError()) {
            return 'The User Information service is currently unavailable, so your account could not be verified. Please try again later.';
        }

        if ($result->httpStatus === 401) {
            return 'The User Information service rejected this application\'s credentials. Please contact the system administrator.';
        }

        if ($result->httpStatus === 404) {
            return 'The User Information service could not find your account.';
        }

        if (! $result->isSuccess() || ! is_array($result->data)) {
            return 'Your account could not be verified by the User Information service.';
        }

        if (($result->data['role'] ?? null) !== Role::STUDENT) {
            return 'Only student accounts can register for events.';
        }

        return null;
    }
}
