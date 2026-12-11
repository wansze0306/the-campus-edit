<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Design Pattern: Chain of Responsibility - Handler.
 *
 * Each handler checks one registration rule. A request that passes is
 * forwarded to the next handler; the first failure stops the chain.
 */

namespace App\Patterns\RegistrationChain;

interface RegistrationHandler
{
    /**
     * Link the next handler and return it, so chains read left to right:
     * $first->setNext($second)->setNext($third).
     */
    public function setNext(RegistrationHandler $next): RegistrationHandler;

    public function handle(RegistrationRequest $request): RegistrationDecision;
}
