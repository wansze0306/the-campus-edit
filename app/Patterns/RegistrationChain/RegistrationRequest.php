<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * The request passed along the registration chain.
 *
 * The Event is the row locked with lockForUpdate() inside the registration
 * transaction and is the only source for every check. The snapshot from
 * the Event Information API is kept for reference only: it was read before
 * the lock, so it may be older than the locked row.
 */

namespace App\Patterns\RegistrationChain;

use App\Models\Event;
use App\Models\User;
use App\Services\EventRegistration\EventSnapshot;
use Carbon\CarbonInterface;

final readonly class RegistrationRequest
{
    public function __construct(
        public User $user,
        public Event $event,
        public CarbonInterface $now,
        public ?EventSnapshot $snapshot = null,
    ) {}
}
