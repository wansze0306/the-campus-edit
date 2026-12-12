<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Worker: cancel a registration (Module 2 service) during a race with check-in.
 *
 * Usage: php tests/MySql/bin/attendance-cancel-worker.php {studentUserId} {registrationId} {startAtUnixFloat}
 * Exit: 0 ran, 2 bad args, 3 database guard refused.
 */

use App\Http\Controllers\Api\V1\EventInfoController;
use App\Http\Controllers\Api\V1\UserInfoController;
use App\Models\Registration;
use App\Models\User;
use App\Services\EventRegistration\RegistrationService;
use App\Support\Api\ApiResponse;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

require __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $studentId, $registrationId, $startAt] = array_pad($argv, 4, null);

if (! ctype_digit((string) $studentId) || ! ctype_digit((string) $registrationId) || ! is_numeric($startAt)) {
    fwrite(STDERR, "Usage: attendance-cancel-worker.php {studentUserId} {registrationId} {startAtUnixFloat}\n");
    exit(2);
}

$database = DB::connection()->selectOne('SELECT DATABASE() AS name')->name ?? null;

if (config('database.default') !== 'mysql'
    || config('database.connections.mysql.database') !== 'campus_event_system_testing'
    || $database !== 'campus_event_system_testing') {
    fwrite(STDERR, "Refusing to run: worker is not connected to campus_event_system_testing.\n");
    exit(3);
}

config(['services.campus_api.base_url' => 'http://campus-api.test', 'services.campus_api.key' => 'attendance-worker-key']);
Http::preventStrayRequests();
Http::fake(['campus-api.test/*' => function (ClientRequest $request) {
    $path = (string) parse_url($request->url(), PHP_URL_PATH);
    $incoming = Request::create($path, 'GET');

    $response = match (true) {
        (bool) preg_match('#^/api/v1/users/(\d+)$#', $path, $m) => app(UserInfoController::class)->show($incoming, (int) $m[1]),
        (bool) preg_match('#^/api/v1/events/(\d+)$#', $path, $m) => app(EventInfoController::class)->show($incoming, (int) $m[1]),
        default => ApiResponse::fail('Not found.', 404),
    };

    return Http::response($response->getData(true), $response->getStatusCode());
}]);

$student = User::findOrFail((int) $studentId);
$registration = Registration::findOrFail((int) $registrationId);

while (microtime(true) < (float) $startAt) {
    usleep(1000);
}

try {
    $outcome = app(RegistrationService::class)->cancel($registration, $student, 'Concurrency race cancel');
    $out = [
        'successful' => $outcome->successful,
        'reason' => $outcome->reason,
        'registrationStatus' => $registration->fresh()->status,
    ];
} catch (Throwable $e) {
    $out = ['successful' => false, 'reason' => 'exception', 'error' => $e::class.': '.$e->getMessage()];
}

echo json_encode($out).PHP_EOL;
exit(0);
