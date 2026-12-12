<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 */

namespace Database\Factories;

use App\Models\AttendanceQrToken;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Stores a token row for a random nonce. Tests that need a scannable QR
 * code use AttendanceQrTokenService, which returns the signed payload.
 *
 * @extends Factory<AttendanceQrToken>
 */
class AttendanceQrTokenFactory extends Factory
{
    public function definition(): array
    {
        return [
            'registration_id' => Registration::factory(),
            'nonce_hash' => fn () => AttendanceQrToken::hashNonce(bin2hex(random_bytes(32))),
            'expires_at' => now()->addSeconds((int) config('attendance.qr_ttl_seconds', 120)),
        ];
    }

    public function forRegistration(Registration $registration): static
    {
        return $this->state(fn () => ['registration_id' => $registration->id]);
    }

    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subSecond()]);
    }
}
