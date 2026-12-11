<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Worker process for the MySQL race tests. Each worker boots its own
 * application and database connection, waits until a shared start instant,
 * then calls RegistrationService::register() and prints a JSON result.
 *
 * Usage: php tests/MySql/bin/register-worker.php {userID} {eventID} {startAtUnixFloat}
 * Exit codes: 0 = ran (see JSON), 2 = bad arguments, 3 = database guard refused.
 */

use App\Http\Controllers\Api\V1\EventInfoController;
use App\Http\Controllers\Api\V1\UserInfoController;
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

[, $userId, $eventId, $startAt] = array_pad($argv, 4, null);

if (! ctype_digit((string) $userId) || ! ctype_digit((string) $eventId) || ! is_numeric($startAt)) {
    fwrite(STDERR, "Usage: register-worker.php {userID} {eventID} {startAtUnixFloat}\n");
    exit(2);
}

$database = DB::connection()->selectOne('SELECT DATABASE() AS name')->name ?? null;

if (config('database.default') !== 'mysql'
    || config('database.connections.mysql.database') !== 'campus_event_system_testing'
    || $database !== 'campus_event_system_testing') {
    fwrite(STDERR, "Refusing to run: worker is not connected to campus_event_system_testing.\n");
    exit(3);
}

// Inter-module calls answered by the real API controllers on the testing database.
config(['services.campus_api.base_url' => 'http://campus-api.test', 'services.campus_api.key' => 'worker-key']);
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

$user = User::findOrFail((int) $userId);
$service = app(RegistrationService::class);

// Barrier: every worker is fully booted before any of them registers.
while (microtime(true) < (float) $startAt) {
    usleep(1000);
}

try {
    $outcome = $service->register($user, (int) $eventId);
    $result = ['userID' => (int) $userId, 'successful' => $outcome->successful, 'reason' => $outcome->reason];
} catch (Throwable $e) {
    $result = ['userID' => (int) $userId, 'successful' => false, 'reason' => 'exception', 'error' => $e::class.': '.$e->getMessage()];
}

echo json_encode($result).PHP_EOL;
exit(0);
