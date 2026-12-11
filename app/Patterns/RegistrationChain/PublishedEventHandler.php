<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Design Pattern: Chain of Responsibility - concrete handler.
 *
 * Responsibility: the event must be published. The decision is delegated
 * to the event's State object (Module 1), so only the Published state
 * accepts registrations.
 */

namespace App\Patterns\RegistrationChain;

class PublishedEventHandler extends AbstractRegistrationHandler
{
    protected function check(RegistrationRequest $request): RegistrationDecision
    {
        if ($request->event->state()->acceptsRegistrations()) {
            return RegistrationDecision::pass();
        }

        return RegistrationDecision::fail(
            RegistrationDecision::NOT_PUBLISHED,
            'This event is not open for registration.'
        );
    }
}
