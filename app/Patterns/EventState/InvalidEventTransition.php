<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Thrown when a lifecycle action is not allowed in the event's current state.
 */

namespace App\Patterns\EventState;

use DomainException;

class InvalidEventTransition extends DomainException
{
    public static function for(EventState $state, string $action): self
    {
        return new self("A {$state->label()} event cannot be {$action}.");
    }
}
