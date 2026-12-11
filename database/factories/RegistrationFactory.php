<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 */

namespace Database\Factories;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds test fixtures directly; the application itself only creates and
 * cancels registrations through RegistrationService.
 *
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'registration_code' => fn () => Registration::generateCode(),
            'event_id' => Event::factory()->published(),
            'user_id' => User::factory(),
            'status' => Registration::STATUS_REGISTERED,
            'active_marker' => true,
            'registered_at' => now(),
        ];
    }

    public function forEvent(Event $event): static
    {
        return $this->state(fn () => ['event_id' => $event->id]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => Registration::STATUS_CANCELLED,
            'active_marker' => null,
            'cancelled_at' => now(),
        ]);
    }
}
