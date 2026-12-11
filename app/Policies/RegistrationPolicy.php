<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Server-side authorisation for registrations.
 *
 * IDOR prevention: a registration belongs to one student. Any other user
 * receives 404 (not 403), so changing the registration ID in a URL reveals
 * nothing about other students' registrations. Participant lists are only
 * visible to administrators and the organisation that owns the event.
 */

namespace App\Policies;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RegistrationPolicy
{
    public function create(User $user): Response
    {
        return $user->isStudent()
            ? Response::allow()
            : Response::deny('Only student accounts can register for events.');
    }

    public function viewAny(User $user): bool
    {
        return $user->isStudent();
    }

    public function view(User $user, Registration $registration): Response
    {
        return $registration->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    public function cancel(User $user, Registration $registration): Response
    {
        return $registration->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    public function viewParticipants(User $user, Event $event): Response
    {
        if ($user->isAdministrator()) {
            return Response::allow();
        }

        return $user->isOrganiser()
            && $user->organisation_id !== null
            && $event->organisation_id === $user->organisation_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
