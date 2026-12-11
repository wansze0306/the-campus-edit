<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventApproval;
use App\Models\User;
use App\Patterns\EventState\DraftState;
use App\Patterns\EventState\PendingApprovalState;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventApproval>
 */
class EventApprovalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'reviewer_id' => User::factory()->clubRepresentative(),
            'action' => EventApproval::ACTION_SUBMITTED,
            'from_status' => DraftState::NAME,
            'to_status' => PendingApprovalState::NAME,
            'remarks' => null,
        ];
    }
}
