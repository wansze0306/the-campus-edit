<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Worker: confirm a QR attendance token on campus_event_system_testing.
 *
 * Usage: php tests/MySql/bin/attendance-qr-confirm-worker.php {organiserUserId} {eventId} {qrPayload} {startAtUnixFloat}
 * Exit: 0 ran, 2 bad args, 3 database guard refused.
 */

use App\Models\Event;
use App\Models\User;
use App\Patterns\AttendanceStrategy\AttendanceRequest;
use App\Services\Attendance\AttendanceRecorder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\MySql\Concerns\FakesAttendanceApisForWorkers;

require __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $organiserId, $eventId, $payload, $startAt] = array_pad($argv, 5, null);

if (! ctype_digit((string) $organiserId) || ! ctype_digit((string) $eventId) || ! is_string($payload) || $payload === '' || ! is_numeric($startAt)) {
    fwrite(STDERR, "Usage: attendance-qr-confirm-worker.php {organiserUserId} {eventId} {qrPayload} {startAtUnixFloat}\n");
    exit(2);
}

$database = DB::connection()->selectOne('SELECT DATABASE() AS name')->name ?? null;

if (config('database.default') !== 'mysql'
    || config('database.connections.mysql.database') !== 'campus_event_system_testing'
    || $database !== 'campus_event_system_testing') {
    fwrite(STDERR, "Refusing to run: worker is not connected to campus_event_system_testing.\n");
    exit(3);
}

$faker = new class
{
    use FakesAttendanceApisForWorkers;

    public function boot(): void
    {
        self::fakeAttendanceApis();
    }
};
$faker->boot();

$organiser = User::findOrFail((int) $organiserId);
$event = Event::findOrFail((int) $eventId);

while (microtime(true) < (float) $startAt) {
    usleep(1000);
}

try {
    $result = app(AttendanceRecorder::class)->forMethod('qr')->record(
        AttendanceRequest::qr($event, $organiser, $payload)
    );
    $out = [
        'successful' => $result->successful,
        'reason' => $result->reason,
        'attendanceId' => $result->attendance?->id,
    ];
} catch (Throwable $e) {
    $out = ['successful' => false, 'reason' => 'exception', 'error' => $e::class.': '.$e->getMessage()];
}

echo json_encode($out).PHP_EOL;
exit(0);
