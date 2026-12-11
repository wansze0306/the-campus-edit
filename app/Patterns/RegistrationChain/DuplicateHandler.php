<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Design Pattern: Chain of Responsibility - concrete handler.
 *
 * Responsibility: one active registration per student and event. Runs
 * while the event row is locked; the unique database key
 * registrations_one_active_per_user is the final safeguard.
 */

namespace App\Patterns\RegistrationChain;

use App\Models\Registration;

class DuplicateHandler extends AbstractRegistrationHandler
{
    protected function check(RegistrationRequest $request): RegistrationDecision
    {
        $alreadyRegistered = Registration::query()
            ->where('event_id', $request->event->id)
            ->where('user_id', $request->user->id)
            ->active()
            ->exists();

        if (! $alreadyRegistered) {
            return RegistrationDecision::pass();
        }

        return RegistrationDecision::fail(
            RegistrationDecision::DUPLICATE,
            'You are already registered for this event.'
        );
    }
}
