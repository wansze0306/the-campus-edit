<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Design Pattern: Chain of Responsibility - concrete handler.
 *
 * Responsibility: registration time. The event must not have started and
 * its registration deadline (if any) must not have passed.
 */

namespace App\Patterns\RegistrationChain;

use App\Support\CampusTime;

class DeadlineHandler extends AbstractRegistrationHandler
{
    protected function check(RegistrationRequest $request): RegistrationDecision
    {
        $event = $request->event;

        if ($request->now->greaterThanOrEqualTo($event->start_at)) {
            return RegistrationDecision::fail(
                RegistrationDecision::EVENT_STARTED,
                'Registration is closed because this event has already started.'
            );
        }

        if ($event->registration_deadline !== null && $request->now->greaterThanOrEqualTo($event->registration_deadline)) {
            return RegistrationDecision::fail(
                RegistrationDecision::DEADLINE_PASSED,
                'Registration for this event closed on '.CampusTime::format($event->registration_deadline, 'd M Y, g:i A').' (Malaysia Time).'
            );
        }

        return RegistrationDecision::pass();
    }
}
