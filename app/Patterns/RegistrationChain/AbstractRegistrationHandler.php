<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Design Pattern: Chain of Responsibility - base handler.
 *
 * Holds the link to the next handler and implements the forwarding rule
 * once: run this handler's own check, stop on failure, otherwise pass the
 * request on. Concrete handlers only implement check().
 */

namespace App\Patterns\RegistrationChain;

abstract class AbstractRegistrationHandler implements RegistrationHandler
{
    private ?RegistrationHandler $next = null;

    public function setNext(RegistrationHandler $next): RegistrationHandler
    {
        $this->next = $next;

        return $next;
    }

    public function handle(RegistrationRequest $request): RegistrationDecision
    {
        $decision = $this->check($request);

        if (! $decision->passed) {
            return $decision;
        }

        return $this->next?->handle($request) ?? RegistrationDecision::pass();
    }

    /**
     * This handler's single responsibility.
     */
    abstract protected function check(RegistrationRequest $request): RegistrationDecision;
}
