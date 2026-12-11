<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace App\Policies;

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrganisationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function view(User $user, Organisation $organisation): bool
    {
        return $user->isAdministrator();
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function update(User $user, Organisation $organisation): bool
    {
        return $user->isAdministrator();
    }

    public function manageMembers(User $user, Organisation $organisation): bool
    {
        return $user->isAdministrator();
    }

    public function delete(User $user, Organisation $organisation): Response
    {
        if (! $user->isAdministrator()) {
            return Response::deny('Only administrators can delete organisations.');
        }

        return $organisation->events()->exists()
            ? Response::deny('This organisation has events. Deactivate it instead.')
            : Response::allow();
    }
}
