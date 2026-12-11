<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Design Pattern: State - Concrete State "Published".
 *
 * Visible to students and other modules and open for registration. It is
 * locked for editing so registered students always see what they signed
 * up for; it can only be cancelled.
 */

namespace App\Patterns\EventState;

use App\Models\Event;
use App\Models\EventApproval;
use App\Models\User;

class PublishedState extends AbstractEventState
{
    public const NAME = 'published';

    public function name(): string
    {
        return self::NAME;
    }

    public function label(): string
    {
        return 'Published';
    }

    public function allowedActions(): array
    {
        return ['cancel'];
    }

    public function isPubliclyListed(): bool
    {
        return true;
    }

    public function isVisibleToServices(): bool
    {
        return true;
    }

    public function acceptsRegistrations(): bool
    {
        return true;
    }

    public function cancel(Event $event, User $actor, string $reason): void
    {
        $reason = $this->ensureRemarks($reason, 'Please give a reason for cancelling the event.');

        $this->moveTo($event, new CancelledState, $actor, EventApproval::ACTION_CANCELLED, $reason, [
            'cancelled_at' => now(),
        ]);
    }
}
