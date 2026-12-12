<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Active attendance record for the Attendance Information API. Times are
 * UTC ISO 8601 with a "Z" suffix. Names, emails, passwords, QR secrets and
 * nonce values are never included.
 *
 * @mixin \App\Models\Attendance
 */

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceInfoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'attendanceID' => $this->id,
            'registrationID' => $this->registration_id,
            'registrationCode' => $this->registration->registration_code,
            'userID' => $this->registration->user_id,
            'attendanceMethod' => $this->method,
            'checkedInAt' => $this->checked_in_at->toIso8601ZuluString(),
            'checkedInBy' => $this->checked_in_by,
        ];
    }
}
