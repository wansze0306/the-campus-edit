<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace App\Policies;

use App\Models\User;
use App\Models\Venue;
use Illuminate\Auth\Access\Response;

class VenuePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function update(User $user, Venue $venue): bool
    {
        return $user->isAdministrator();
    }

    public function delete(User $user, Venue $venue): Response
    {
        if (! $user->isAdministrator()) {
            return Response::deny('Only administrators can delete venues.');
        }

        return $venue->events()->exists()
            ? Response::deny('This venue is used by events. Deactivate it instead.')
            : Response::allow();
    }
}
