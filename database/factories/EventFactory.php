<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Venue;
use App\Patterns\EventState\CancelledState;
use App\Patterns\EventState\PendingApprovalState;
use App\Patterns\EventState\PublishedState;
use App\Patterns\EventState\RejectedState;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory states set events.status directly to build test fixtures; the
 * application itself only changes status through the State pattern.
 *
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addDays(fake()->numberBetween(7, 40))->setTime(10, 0);

        return [
            'organisation_id' => Organisation::factory(),
            'event_category_id' => EventCategory::factory(),
            'venue_id' => Venue::factory(),
            'created_by' => User::factory()->clubRepresentative(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'start_at' => $start,
            'end_at' => (clone $start)->addHours(3),
            'registration_deadline' => (clone $start)->subDay(),
            'capacity' => 100,
        ];
    }

    public function forOrganisation(Organisation $organisation): static
    {
        return $this->state(fn () => ['organisation_id' => $organisation->id]);
    }

    public function internal(): static
    {
        return $this->state(fn () => ['organisation_id' => null]);
    }

    public function pendingApproval(): static
    {
        return $this->state(fn () => ['status' => PendingApprovalState::NAME, 'submitted_at' => now()]);
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => PublishedState::NAME, 'submitted_at' => now(), 'published_at' => now()]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => ['status' => RejectedState::NAME, 'submitted_at' => now()]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => CancelledState::NAME, 'cancelled_at' => now()]);
    }
}
