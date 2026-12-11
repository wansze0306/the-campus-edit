<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace App\Console\Commands;

use App\Services\Api\UserServiceClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('services:user-info {userId : The user ID to look up}')]
#[Description('Call the User Information API over HTTP (SERVICE_BASE_URL) and print the IFA response')]
class CheckUserInformationService extends Command
{
    public function handle(UserServiceClient $client): int
    {
        $this->line('Target: '.config('services.campus_api.base_url'));

        $result = $client->getUser((int) $this->argument('userId'));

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
