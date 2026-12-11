<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Design Pattern: State - shared base for the concrete states.
 *
 * By default every transition is refused. A concrete state overrides only
 * the transitions that are valid from it, and performs them via moveTo(),
 * which changes the Context's state and records the approval history.
 */

namespace App\Patterns\EventState;

use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

abstract class AbstractEventState implements EventState
{
    public function allowedActions(): array
    {
        return [];
    }

    public function canEdit(): bool
    {
        return false;
    }

    public function canDelete(): bool
    {
        return false;
    }

    public function isPubliclyListed(): bool
    {
        return false;
    }

    public function isVisibleToServices(): bool
    {
        return false;
    }

    public function acceptsRegistrations(): bool
    {
        return false;
    }

    public function submit(Event $event, User $actor): void
    {
        throw InvalidEventTransition::for($this, 'submitted for approval');
    }

    public function approve(Event $event, User $reviewer, ?string $remarks = null): void
    {
        throw InvalidEventTransition::for($this, 'approved');
    }

    public function reject(Event $event, User $reviewer, string $remarks): void
    {
        throw InvalidEventTransition::for($this, 'rejected');
    }

    public function publish(Event $event, User $actor): void
    {
        throw InvalidEventTransition::for($this, 'published');
    }

    public function cancel(Event $event, User $actor, string $reason): void
    {
        throw InvalidEventTransition::for($this, 'cancelled');
    }

    /**
     * Change the Context to the next state and write one history row,
     * atomically.
     *
     * @param  array<string, mixed>  $attributes  Extra event columns to update.
     */
    protected function moveTo(
        Event $event,
        EventState $next,
        User $actor,
        string $action,
        ?string $remarks = null,
        array $attributes = [],
    ): void {
        DB::transaction(function () use ($event, $next, $actor, $action, $remarks, $attributes) {
            $from = $this->name();

            $event->forceFill(array_merge($attributes, ['status' => $next->name()]))->save();

            $event->approvals()->create([
                'reviewer_id' => $actor->id,
                'action' => $action,
                'from_status' => $from,
                'to_status' => $next->name(),
                'remarks' => $remarks,
            ]);
        });
    }

    /**
     * Approval decisions are reserved for administrators. Checked here as
     * well as in EventPolicy so the rule holds for every caller.
     */
    protected function ensureAdministrator(User $actor): void
    {
        if (! $actor->isAdministrator()) {
            throw new AuthorizationException('Only administrators can review events.');
        }
    }

    protected function ensureRemarks(?string $remarks, string $message): string
    {
        $remarks = trim((string) $remarks);

        if ($remarks === '') {
            throw new InvalidEventTransition($message);
        }

        return $remarks;
    }
}
