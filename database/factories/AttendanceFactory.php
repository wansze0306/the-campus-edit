<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 */

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds test fixtures directly; the application itself only records
 * attendance through AttendanceWriter.
 *
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'registration_id' => Registration::factory(),
            'active_marker' => true,
            'method' => Attendance::METHOD_MANUAL,
            'checked_in_at' => now(),
            'checked_in_by' => User::factory()->administrator(),
        ];
    }

    public function forRegistration(Registration $registration): static
    {
        return $this->state(fn () => ['registration_id' => $registration->id]);
    }

    public function qr(): static
    {
        return $this->state(fn () => ['method' => Attendance::METHOD_QR]);
    }

    public function voided(?User $by = null, string $reason = 'Checked in by mistake.'): static
    {
        return $this->state(fn () => [
            'active_marker' => null,
            'voided_at' => now(),
            'voided_by' => $by?->id ?? User::factory()->administrator(),
            'void_reason' => $reason,
        ]);
    }
}
