<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdministrator();
    }

    public function create(User $actor): bool
    {
        return $actor->isAdministrator();
    }

    /**
     * Administrators may change other users' roles, but not their own,
     * so the system can never be left without an administrator by mistake.
     */
    public function updateRole(User $actor, User $target): Response
    {
        if (! $actor->isAdministrator()) {
            return Response::deny('Only administrators can change user roles.');
        }

        if ($actor->is($target)) {
            return Response::deny('You cannot change your own role.');
        }

        return Response::allow();
    }
}
