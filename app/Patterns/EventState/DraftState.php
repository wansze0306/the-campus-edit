<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Design Pattern: State - Concrete State "Draft".
 *
 * A new event. It can be edited or deleted, submitted for approval, or
 * published directly by an administrator.
 */

namespace App\Patterns\EventState;

use App\Models\Event;
use App\Models\EventApproval;
use App\Models\User;

class DraftState extends AbstractEventState
{
    public const NAME = 'draft';

    public function name(): string
    {
        return self::NAME;
    }

    public function label(): string
    {
        return 'Draft';
    }

    public function allowedActions(): array
    {
        return ['submit', 'publish'];
    }

    public function canEdit(): bool
    {
        return true;
    }

    public function canDelete(): bool
    {
        return true;
    }

    public function submit(Event $event, User $actor): void
    {
        $this->moveTo($event, new PendingApprovalState, $actor, EventApproval::ACTION_SUBMITTED, null, [
            'submitted_at' => now(),
        ]);
    }

    public function publish(Event $event, User $actor): void
    {
        $this->ensureAdministrator($actor);

        $this->moveTo($event, new PublishedState, $actor, EventApproval::ACTION_PUBLISHED, 'Published directly by an administrator.', [
            'published_at' => now(),
        ]);
    }
}
