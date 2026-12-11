<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Design Pattern: State - Concrete State "Rejected".
 *
 * The organiser can revise the event using the reviewer's remarks and
 * submit it again, or delete it.
 */

namespace App\Patterns\EventState;

use App\Models\Event;
use App\Models\EventApproval;
use App\Models\User;

class RejectedState extends AbstractEventState
{
    public const NAME = 'rejected';

    public function name(): string
    {
        return self::NAME;
    }

    public function label(): string
    {
        return 'Rejected';
    }

    public function allowedActions(): array
    {
        return ['submit'];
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
        $this->moveTo($event, new PendingApprovalState, $actor, EventApproval::ACTION_SUBMITTED, 'Resubmitted after revision.', [
            'submitted_at' => now(),
        ]);
    }
}
