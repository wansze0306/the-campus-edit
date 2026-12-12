<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Worker: void (correct) an attendance record on campus_event_system_testing.
 *
 * Usage: php tests/MySql/bin/attendance-correct-worker.php {organiserUserId} {attendanceId} {startAtUnixFloat}
 * Exit: 0 ran, 2 bad args, 3 database guard refused.
 */

use App\Models\Attendance;
use App\Models\User;
use App\Services\Attendance\AttendanceCorrectionService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $organiserId, $attendanceId, $startAt] = array_pad($argv, 4, null);

if (! ctype_digit((string) $organiserId) || ! ctype_digit((string) $attendanceId) || ! is_numeric($startAt)) {
    fwrite(STDERR, "Usage: attendance-correct-worker.php {organiserUserId} {attendanceId} {startAtUnixFloat}\n");
    exit(2);
}

$database = DB::connection()->selectOne('SELECT DATABASE() AS name')->name ?? null;

if (config('database.default') !== 'mysql'
    || config('database.connections.mysql.database') !== 'campus_event_system_testing'
    || $database !== 'campus_event_system_testing') {
    fwrite(STDERR, "Refusing to run: worker is not connected to campus_event_system_testing.\n");
    exit(3);
}

$organiser = User::findOrFail((int) $organiserId);
$attendance = Attendance::findOrFail((int) $attendanceId);

while (microtime(true) < (float) $startAt) {
    usleep(1000);
}

try {
    $result = app(AttendanceCorrectionService::class)->void($attendance, $organiser, 'Concurrency race correction');
    $out = [
        'successful' => $result->successful,
        'reason' => $result->reason,
        'attendanceId' => $result->attendance?->id,
        'isCurrent' => $result->attendance?->fresh()?->isCurrent(),
    ];
} catch (Throwable $e) {
    $out = ['successful' => false, 'reason' => 'exception', 'error' => $e::class.': '.$e->getMessage()];
}

echo json_encode($out).PHP_EOL;
exit(0);
