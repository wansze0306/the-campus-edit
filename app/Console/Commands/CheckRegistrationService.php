<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 */

namespace App\Console\Commands;

use App\Services\Api\RegistrationServiceClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('services:registration-info {eventId? : Event ID for the Registration Information API} {--user= : User ID for the Registration History API instead}')]
#[Description('Call the Registration Information or History API over HTTP (SERVICE_BASE_URL) and print the IFA response')]
class CheckRegistrationService extends Command
{
    public function handle(RegistrationServiceClient $client): int
    {
        $this->line('Target: '.config('services.campus_api.base_url'));

        $userId = $this->option('user');
        $eventId = $this->argument('eventId');

        if ($userId === null && $eventId === null) {
            $this->error('Provide an event ID or --user=<userID>.');

            return self::INVALID;
        }

        $result = $userId !== null
            ? $client->getUserRegistrations((int) $userId)
            : $client->getEventRegistrations((int) $eventId);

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
