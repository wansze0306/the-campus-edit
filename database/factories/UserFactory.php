<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => Role::STUDENT,
            'role_id' => fn (array $attributes) => $this->roleId($attributes['role']),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function withRole(string $roleName): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => $roleName,
            'role_id' => $this->roleId($roleName),
        ]);
    }

    public function administrator(): static
    {
        return $this->withRole(Role::ADMINISTRATOR);
    }

    public function clubRepresentative(): static
    {
        return $this->withRole(Role::CLUB_REPRESENTATIVE);
    }

    public function externalOrganisation(): static
    {
        return $this->withRole(Role::EXTERNAL_ORGANISATION);
    }

    private function roleId(string $roleName): int
    {
        return Role::firstOrCreate(
            ['name' => $roleName],
            ['label' => Role::defaults()[$roleName] ?? Str::headline($roleName)]
        )->id;
    }
}
