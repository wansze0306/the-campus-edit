<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 */

namespace App\Console\Commands;

use App\Services\Api\AttendanceServiceClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('services:attendance-info {eventId : Event ID for the Attendance Information API}')]
#[Description('Call the Attendance Information API over HTTP (SERVICE_BASE_URL) and print the IFA response')]
class CheckAttendanceService extends Command
{
    public function handle(AttendanceServiceClient $client): int
    {
        $this->line('Target: '.config('services.campus_api.base_url'));
        $this->comment('If status is E with a Registration service message while using `php artisan serve`, start a second API process for nested HTTP (see .env.example).');

        $result = $client->getEventAttendance((int) $this->argument('eventId'));

        $this->line(json_encode([
            'status' => $result->status,
            'timestamp' => $result->timestamp,
            'requestID' => $result->requestId,
            'message' => $result->message,
            'data' => $result->data,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return $result->isSuccess() ? self::SUCCESS : self::FAILURE;
    }
}
