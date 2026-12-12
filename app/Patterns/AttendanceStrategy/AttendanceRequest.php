<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Design Pattern: Strategy - input passed to every strategy.
 *
 * Built by controllers from validated input: the event comes from the URL
 * (already authorised), the actor is the signed-in organiser, and either
 * a registration ID (manual) or the scanned QR payload (QR) is supplied.
 */

namespace App\Patterns\AttendanceStrategy;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\User;

final readonly class AttendanceRequest
{
    private function __construct(
        public string $method,
        public Event $event,
        public User $actor,
        public ?int $registrationId = null,
        public ?string $qrPayload = null,
    ) {}

    public static function manual(Event $event, User $actor, int $registrationId): self
    {
        return new self(Attendance::METHOD_MANUAL, $event, $actor, registrationId: $registrationId);
    }

    public static function qr(Event $event, User $actor, string $qrPayload): self
    {
        return new self(Attendance::METHOD_QR, $event, $actor, qrPayload: $qrPayload);
    }
}
