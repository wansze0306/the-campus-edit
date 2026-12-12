<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * A freshly issued attendance QR token. The signed payload exists only in
 * memory and in the QR shown to the student; the database keeps its hash.
 */

namespace App\Services\Attendance;

use App\Models\AttendanceQrToken;
use Carbon\CarbonImmutable;

final readonly class IssuedAttendanceToken
{
    public function __construct(
        public string $payload,
        public CarbonImmutable $expiresAt,
        public AttendanceQrToken $token,
    ) {}
}
