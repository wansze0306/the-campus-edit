<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Attendance figures of one event. registered is null when the
 * Registration Information API could not be reached.
 */

namespace App\Services\Attendance;

final readonly class AttendanceSummary
{
    private function __construct(
        public ?int $registered,
        public int $checkedIn,
        public ?int $remaining,
        public ?float $rate,
        public int $manualCount = 0,
        public int $qrCount = 0,
    ) {}

    public static function from(?int $registered, int $checkedIn, int $manualCount = 0, int $qrCount = 0): self
    {
        if ($registered === null) {
            return new self(null, $checkedIn, null, null, $manualCount, $qrCount);
        }

        return new self(
            $registered,
            $checkedIn,
            max(0, $registered - $checkedIn),
            $registered > 0 ? round($checkedIn * 100 / $registered, 1) : 0.0,
            $manualCount,
            $qrCount,
        );
    }

    public function rateLabel(): string
    {
        return $this->rate === null ? '—' : rtrim(rtrim(number_format($this->rate, 1), '0'), '.').'%';
    }
}
