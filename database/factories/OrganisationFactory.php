<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace Database\Factories;

use App\Models\Organisation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organisation>
 */
class OrganisationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company().' Club',
            'type' => Organisation::TYPE_CLUB,
            'contact_email' => fake()->unique()->safeEmail(),
            'website' => null,
            'description' => fake()->sentence(12),
            'is_active' => true,
        ];
    }

    public function external(): static
    {
        return $this->state(fn () => [
            'name' => fake()->unique()->company(),
            'type' => Organisation::TYPE_EXTERNAL,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
