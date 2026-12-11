<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Design Pattern: State - State interface.
 *
 * Every lifecycle status of an Event (the Context) is a class implementing
 * this interface. The Event delegates each lifecycle request to its current
 * state object, so the behaviour of submit(), approve(), reject(), publish()
 * and cancel() changes with the status without any switch statement.
 */

namespace App\Patterns\EventState;

use App\Models\Event;
use App\Models\User;

interface EventState
{
    /**
     * Value stored in events.status.
     */
    public function name(): string;

    public function label(): string;

    /**
     * Lifecycle actions available in this state, used by policies and views.
     *
     * @return list<string>
     */
    public function allowedActions(): array;

    public function canEdit(): bool;

    public function canDelete(): bool;

    /**
     * Whether the event appears in public listings (homepage, event browsing).
     */
    public function isPubliclyListed(): bool;

    /**
     * Whether other modules may retrieve the event through the Event Information API.
     */
    public function isVisibleToServices(): bool;

    /**
     * Whether students may register for the event (used by Module 2).
     */
    public function acceptsRegistrations(): bool;

    /**
     * @throws InvalidEventTransition
     */
    public function submit(Event $event, User $actor): void;

    /**
     * @throws InvalidEventTransition
     */
    public function approve(Event $event, User $reviewer, ?string $remarks = null): void;

    /**
     * @throws InvalidEventTransition
     */
    public function reject(Event $event, User $reviewer, string $remarks): void;

    /**
     * @throws InvalidEventTransition
     */
    public function publish(Event $event, User $actor): void;

    /**
     * @throws InvalidEventTransition
     */
    public function cancel(Event $event, User $actor, string $reason): void;
}
