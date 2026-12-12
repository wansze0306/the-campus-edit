<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 */

namespace App\Services\Attendance;

use Carbon\CarbonInterface;

final readonly class QrScanPreviewResult
{
    private function __construct(
        public bool $successful,
        public ?int $registrationId = null,
        public ?string $registrationCode = null,
        public ?string $participantName = null,
        public ?int $tokenId = null,
        public ?CarbonInterface $expiresAt = null,
        public ?string $reason = null,
        public ?string $message = null,
    ) {}

    public static function ready(
        int $registrationId,
        string $registrationCode,
        string $participantName,
        int $tokenId,
        CarbonInterface $expiresAt,
    ): self {
        return new self(true, $registrationId, $registrationCode, $participantName, $tokenId, $expiresAt);
    }

    public static function failure(string $reason, string $message): self
    {
        return new self(false, reason: $reason, message: $message);
    }
}
