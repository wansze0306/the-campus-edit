<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Design Pattern: Chain of Responsibility - concrete handler.
 *
 * Responsibility: a seat must be free. Active registrations are counted
 * while the event row is locked, so two students can never both take the
 * last seat.
 */

namespace App\Patterns\RegistrationChain;

use App\Models\Registration;

class CapacityHandler extends AbstractRegistrationHandler
{
    protected function check(RegistrationRequest $request): RegistrationDecision
    {
        $taken = Registration::query()
            ->where('event_id', $request->event->id)
            ->active()
            ->count();

        if ($taken < $request->event->capacity) {
            return RegistrationDecision::pass();
        }

        return RegistrationDecision::fail(
            RegistrationDecision::CAPACITY_FULL,
            'This event is fully booked.'
        );
    }
}
