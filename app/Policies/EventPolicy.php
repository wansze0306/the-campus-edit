<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Who may act on an event. Combined with the State pattern: the policy
 * checks the user's role and organisation ownership, and the event's
 * current state decides whether the action is valid at all.
 *
 * Organisers (club representatives and external organisation users) may
 * only manage events of their own active organisation. This blocks IDOR:
 * changing the event ID in a URL never grants access to another
 * organisation's event.
 */

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator() || $user->isOrganiser();
    }

    public function view(User $user, Event $event): Response
    {
        return $this->manages($user, $event) ? Response::allow() : Response::denyAsNotFound();
    }

    public function create(User $user): Response
    {
        if ($user->isAdministrator()) {
            return Response::allow();
        }

        if (! $user->isOrganiser()) {
            return Response::deny('Only organisers and administrators can create events.');
        }

        return $user->organisation?->is_active
            ? Response::allow()
            : Response::deny('Your account is not linked to an active organisation. Please contact an administrator.');
    }

    public function update(User $user, Event $event): Response
    {
        return $this->decide($user, $event, $event->state()->canEdit(), 'edited');
    }

    public function delete(User $user, Event $event): Response
    {
        return $this->decide($user, $event, $event->state()->canDelete(), 'deleted');
    }

    /**
     * Duplicate creates a new Draft owned by the same organisation.
     * Requires permission to view the source event and to create events.
     */
    public function duplicate(User $user, Event $event): Response
    {
        if (! $this->manages($user, $event)) {
            return Response::denyAsNotFound();
        }

        return $this->create($user);
    }

    public function submit(User $user, Event $event): Response
    {
        return $this->decide($user, $event, $event->allows('submit'), 'submitted for approval');
    }

    public function cancel(User $user, Event $event): Response
    {
        return $this->decide($user, $event, $event->allows('cancel'), 'cancelled');
    }

    public function publish(User $user, Event $event): Response
    {
        return $this->review($user, $event, 'publish', 'published');
    }

    public function approve(User $user, Event $event): Response
    {
        return $this->review($user, $event, 'approve', 'approved');
    }

    public function reject(User $user, Event $event): Response
    {
        return $this->review($user, $event, 'reject', 'rejected');
    }

    /**
     * Access to the approval queue.
     */
    public function review(User $user, ?Event $event = null, ?string $action = null, ?string $verb = null): Response
    {
        if (! $user->isAdministrator()) {
            return Response::deny('Only administrators can review events.');
        }

        if ($event === null || $action === null) {
            return Response::allow();
        }

        return $event->allows($action)
            ? Response::allow()
            : Response::deny("A {$event->state()->label()} event cannot be {$verb}.");
    }

    private function decide(User $user, Event $event, bool $stateAllows, string $verb): Response
    {
        if (! $this->manages($user, $event)) {
            return Response::denyAsNotFound();
        }

        return $stateAllows
            ? Response::allow()
            : Response::deny("A {$event->state()->label()} event cannot be {$verb}.");
    }

    private function manages(User $user, Event $event): bool
    {
        if ($user->isAdministrator()) {
            return true;
        }

        return $user->isOrganiser()
            && $user->organisation_id !== null
            && $user->organisation?->is_active === true
            && $event->organisation_id !== null
            && (int) $event->organisation_id === (int) $user->organisation_id;
    }
}
