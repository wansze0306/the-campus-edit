<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Web service consumption: verifies event organisers and submitting users
 * through the User Information API of Module 4 (User Management), over
 * real HTTP via UserServiceClient. Module 1 never reads Module 4's
 * controllers directly.
 */

namespace App\Services\EventManagement;

use App\Models\Organisation;
use App\Models\Role;
use App\Services\Api\UserServiceClient;

class OrganiserVerifier
{
    public function __construct(private readonly UserServiceClient $users) {}

    /**
     * Check that a user may create or submit events: the User Information API must
     * confirm the account exists and holds an organiser or administrator role.
     *
     * @return string|null Null when verified, otherwise an error message for the user.
     */
    public function verifySubmitter(int $userId): ?string
    {
        return $this->verify($userId, [...array_keys(Organisation::memberRoles()), Role::ADMINISTRATOR]);
    }

    /**
     * Check that a user may join the organisation, using the role reported
     * by the User Information API.
     */
    public function verifyMember(int $userId, Organisation $organisation): ?string
    {
        $allowedRoles = array_keys(Organisation::memberRoles(), $organisation->type, true);

        return $this->verify($userId, $allowedRoles);
    }

    /**
     * @param  list<string>  $allowedRoles
     */
    private function verify(int $userId, array $allowedRoles): ?string
    {
        $result = $this->users->getUser($userId);

        if ($result->isError()) {
            return 'The User Information service is currently unavailable, so the user could not be verified. Please try again later.';
        }

        if ($result->httpStatus === 401) {
            return 'The User Information service rejected this application\'s credentials, so the user could not be verified. Please contact the system administrator.';
        }

        if ($result->httpStatus === 404) {
            return 'The User Information service could not find this user account.';
        }

        if (! $result->isSuccess() || ! is_array($result->data)) {
            return 'The user could not be verified by the User Information service.';
        }

        if (! in_array($result->data['role'] ?? null, $allowedRoles, true)) {
            return 'The User Information service reports that this user does not have a permitted organiser role.';
        }

        return null;
    }
}
