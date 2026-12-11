<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Design Pattern: State - Concrete State "Pending Approval".
 *
 * Locked for editing while an administrator reviews it. Approval publishes
 * the event; rejection requires remarks so the organiser knows what to fix.
 */

namespace App\Patterns\EventState;

use App\Models\Event;
use App\Models\EventApproval;
use App\Models\User;

class PendingApprovalState extends AbstractEventState
{
    public const NAME = 'pending_approval';

    public function name(): string
    {
        return self::NAME;
    }

    public function label(): string
    {
        return 'Pending Approval';
    }

    public function allowedActions(): array
    {
        return ['approve', 'reject', 'cancel'];
    }

    public function approve(Event $event, User $reviewer, ?string $remarks = null): void
    {
        $this->ensureAdministrator($reviewer);

        $this->moveTo($event, new PublishedState, $reviewer, EventApproval::ACTION_APPROVED, $remarks ?: null, [
            'published_at' => now(),
        ]);
    }

    public function reject(Event $event, User $reviewer, string $remarks): void
    {
        $this->ensureAdministrator($reviewer);

        $remarks = $this->ensureRemarks($remarks, 'Please give a reason for rejecting the event.');

        $this->moveTo($event, new RejectedState, $reviewer, EventApproval::ACTION_REJECTED, $remarks);
    }

    public function cancel(Event $event, User $actor, string $reason): void
    {
        $reason = $this->ensureRemarks($reason, 'Please give a reason for cancelling the event.');

        $this->moveTo($event, new CancelledState, $actor, EventApproval::ACTION_CANCELLED, $reason, [
            'cancelled_at' => now(),
        ]);
    }
}
