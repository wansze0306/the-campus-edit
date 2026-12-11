<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Design Pattern: Chain of Responsibility - client that assembles the chain.
 *
 * Order: Published -> Deadline -> Duplicate -> Capacity. Cheap checks on
 * the event come first; the checks that query registrations run last.
 */

namespace App\Patterns\RegistrationChain;

class RegistrationChainBuilder
{
    public function build(): RegistrationHandler
    {
        $chain = new PublishedEventHandler;

        $chain->setNext(new DeadlineHandler)
            ->setNext(new DuplicateHandler)
            ->setNext(new CapacityHandler);

        return $chain;
    }
}
