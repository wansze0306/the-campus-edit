<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace App\Console\Commands;

use App\Services\Api\EventServiceClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('services:event-info {eventId? : Event ID to look up; omit to list upcoming published events}')]
#[Description('Call the Event Information API over HTTP (SERVICE_BASE_URL) and print the IFA response')]
class CheckEventInformationService extends Command
{
    public function handle(EventServiceClient $client): int
    {
        $this->line('Target: '.config('services.campus_api.base_url'));

        $eventId = $this->argument('eventId');

        $result = $eventId === null
            ? $client->listEvents(['upcoming' => true, 'perPage' => 5])
            : $client->getEvent((int) $eventId);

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
