<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace App\Policies;

use App\Models\EventCategory;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EventCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function update(User $user, EventCategory $category): bool
    {
        return $user->isAdministrator();
    }

    public function delete(User $user, EventCategory $category): Response
    {
        if (! $user->isAdministrator()) {
            return Response::deny('Only administrators can delete categories.');
        }

        return $category->events()->exists()
            ? Response::deny('This category is used by events. Deactivate it instead.')
            : Response::allow();
    }
}
