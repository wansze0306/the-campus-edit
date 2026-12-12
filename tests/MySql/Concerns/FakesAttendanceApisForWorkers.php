<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Shared Http::fake for MySQL attendance worker processes. Answers the
 * Registration and User Information APIs through the real API controllers
 * on campus_event_system_testing (same pattern as register-worker.php).
 */

namespace Tests\MySql\Concerns;

use App\Http\Controllers\Api\V1\RegistrationInfoController;
use App\Http\Controllers\Api\V1\UserInfoController;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

trait FakesAttendanceApisForWorkers
{
    protected static function fakeAttendanceApis(): void
    {
        config([
            'services.campus_api.base_url' => 'http://campus-api.test',
            'services.campus_api.key' => 'attendance-worker-key',
            'attendance.qr_secret' => 'base64:'.base64_encode(str_repeat('m', 32)),
        ]);

        Http::preventStrayRequests();
        Http::fake(['campus-api.test/*' => function (ClientRequest $request) {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);
            $query = [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
            $incoming = Request::create($path, 'GET', $query);

            $response = match (true) {
                (bool) preg_match('#^/api/v1/users/(\d+)$#', $path, $m) => app(UserInfoController::class)->show($incoming, (int) $m[1]),
                (bool) preg_match('#^/api/v1/events/(\d+)/registrations$#', $path, $m) => app(RegistrationInfoController::class)->index($incoming, (int) $m[1]),
                default => ApiResponse::fail('Not found.', 404),
            };

            return Http::response($response->getData(true), $response->getStatusCode());
        }]);
    }
}
