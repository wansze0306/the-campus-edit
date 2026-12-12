<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Real MySQL concurrency races for attendance. Each attempt runs in its own
 * PHP process with its own connection against campus_event_system_testing
 * only. Never uses campus_event_system.
 */

namespace Tests\MySql;

use App\Models\Attendance;
use App\Models\AttendanceQrToken;
use App\Patterns\AttendanceStrategy\AttendanceResult;
use App\Services\EventRegistration\RegistrationOutcome;
use Illuminate\Support\Facades\DB;

class ParallelAttendanceTest extends MySqlTestCase
{
    use AttendanceMySqlFixtures;

    public function test_a_qr_replay_race_records_exactly_one_attendance(): void
    {
        static::assertTestingDatabase();
        $scene = $this->openAttendanceScene(1);
        $payload = $this->issueQrPayload($scene['registration'], $scene['student']);

        $results = $this->raceWorkers([
            ['tests/MySql/bin/attendance-qr-confirm-worker.php', [(string) $scene['organiser']->id, (string) $scene['event']->id, $payload]],
            ['tests/MySql/bin/attendance-qr-confirm-worker.php', [(string) $scene['organiser']->id, (string) $scene['event']->id, $payload]],
        ]);

        $this->assertSame(1, $results->where('successful', true)->count(), 'Exactly one QR confirmation must succeed.');
        $this->assertSame(1, $results->where('reason', AttendanceResult::TOKEN_ALREADY_USED)->count()
            + $results->where('reason', AttendanceResult::ALREADY_CHECKED_IN)->count(), 'The other confirmation must be rejected.');
        $this->assertSame(1, $this->committedCurrentAttendances($scene['registration']->id));
        $this->assertSame(1, $this->committedTokenConsumed($scene['registration']->id));
        $this->assertSame(1, Attendance::query()->where('registration_id', $scene['registration']->id)->count());
    }

    public function test_b_manual_versus_qr_race_keeps_one_active_attendance(): void
    {
        static::assertTestingDatabase();
        $scene = $this->openAttendanceScene(2);
        $payload = $this->issueQrPayload($scene['registration'], $scene['student']);

        $results = $this->raceWorkers([
            ['tests/MySql/bin/attendance-manual-checkin-worker.php', [(string) $scene['organiser']->id, (string) $scene['event']->id, (string) $scene['registration']->id]],
            ['tests/MySql/bin/attendance-qr-confirm-worker.php', [(string) $scene['organiser']->id, (string) $scene['event']->id, $payload]],
        ]);

        $this->assertSame(1, $results->where('successful', true)->count(), 'Exactly one check-in method must win.');
        $this->assertSame(1, $this->committedCurrentAttendances($scene['registration']->id));
        $this->assertSame(1, Attendance::query()->where('registration_id', $scene['registration']->id)->where('active_marker', true)->count());
    }

    public function test_c_cancellation_versus_check_in_race_stays_consistent(): void
    {
        static::assertTestingDatabase();
        $scene = $this->openAttendanceScene(3);

        $results = $this->raceWorkers([
            ['tests/MySql/bin/attendance-cancel-worker.php', [(string) $scene['student']->id, (string) $scene['registration']->id]],
            ['tests/MySql/bin/attendance-manual-checkin-worker.php', [(string) $scene['organiser']->id, (string) $scene['event']->id, (string) $scene['registration']->id]],
        ]);

        $cancel = $results[0];
        $checkIn = $results[1];
        $registration = $scene['registration']->fresh();
        $current = $this->committedCurrentAttendances($scene['registration']->id);

        if ($cancel['successful'] === true) {
            $this->assertFalse($registration->isActive());
            $this->assertSame(0, $current, 'A cancelled registration must not keep a current attendance.');
            $this->assertFalse($checkIn['successful']);
            $this->assertContains($checkIn['reason'], [
                AttendanceResult::REGISTRATION_CANCELLED,
                AttendanceResult::NOT_REGISTERED,
            ]);
        } else {
            $this->assertTrue($checkIn['successful'], 'If cancel loses, check-in must succeed.');
            $this->assertTrue($registration->isActive());
            $this->assertSame(1, $current);
            $this->assertSame(RegistrationOutcome::ALREADY_CHECKED_IN, $cancel['reason']);
        }
    }

    public function test_d_correction_versus_recheckin_preserves_active_marker_uniqueness(): void
    {
        static::assertTestingDatabase();
        $scene = $this->openAttendanceScene(4);
        $attendance = $this->seedManualAttendance($scene['registration'], $scene['organiser']);

        $results = $this->raceWorkers([
            ['tests/MySql/bin/attendance-correct-worker.php', [(string) $scene['organiser']->id, (string) $attendance->id]],
            ['tests/MySql/bin/attendance-manual-checkin-worker.php', [(string) $scene['organiser']->id, (string) $scene['event']->id, (string) $scene['registration']->id]],
        ]);

        $current = $this->committedCurrentAttendances($scene['registration']->id);
        $this->assertContains($current, [0, 1], 'At most one current attendance may exist after the race.');

        $correct = $results[0];
        $recheck = $results[1];

        $this->assertTrue($correct['successful'], 'The existing check-in must be voidable under the race.');
        $this->assertFalse($attendance->fresh()->isCurrent());

        if ($recheck['successful']) {
            $this->assertSame(1, $current);
            $this->assertSame(2, Attendance::query()->where('registration_id', $scene['registration']->id)->count());
        } else {
            $this->assertSame(AttendanceResult::ALREADY_CHECKED_IN, $recheck['reason']);
            $this->assertSame(0, $current);
        }
    }

    public function test_e_database_integrity_foreign_keys_unique_indexes_and_utc_storage(): void
    {
        static::assertTestingDatabase();
        $this->assertSame(self::TESTING_DATABASE, DB::selectOne('SELECT DATABASE() AS name')->name);

        $attendanceColumns = collect(DB::select(
            'SELECT COLUMN_NAME AS name, DATA_TYPE AS type, IS_NULLABLE AS nullable FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [self::TESTING_DATABASE, 'attendances']
        ))->keyBy('name');

        foreach (['checked_in_at', 'voided_at', 'created_at', 'updated_at'] as $column) {
            $this->assertSame('datetime', $attendanceColumns[$column]->type, "{$column} must be DATETIME.");
        }
        $this->assertArrayNotHasKey('event_id', $attendanceColumns->all());

        $tokenColumns = collect(DB::select(
            'SELECT COLUMN_NAME AS name, DATA_TYPE AS type FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [self::TESTING_DATABASE, 'attendance_qr_tokens']
        ))->keyBy('name');

        foreach (['expires_at', 'consumed_at', 'revoked_at', 'created_at', 'updated_at'] as $column) {
            $this->assertSame('datetime', $tokenColumns[$column]->type, "{$column} must be DATETIME.");
        }

        $attendanceUnique = collect(DB::select(
            'SELECT COLUMN_NAME AS name FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ? ORDER BY SEQ_IN_INDEX',
            [self::TESTING_DATABASE, 'attendances', 'attendances_one_current_per_registration']
        ))->pluck('name')->all();
        $this->assertSame(['registration_id', 'active_marker'], $attendanceUnique);

        $nonceUnique = collect(DB::select(
            'SELECT NON_UNIQUE AS non_unique FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
            [self::TESTING_DATABASE, 'attendance_qr_tokens', 'nonce_hash']
        ))->first();
        $this->assertNotNull($nonceUnique);
        $this->assertSame(0, (int) $nonceUnique->non_unique);

        $scene = $this->openAttendanceScene(5);
        $payload = $this->issueQrPayload($scene['registration'], $scene['student']);
        $results = $this->raceWorkers([
            ['tests/MySql/bin/attendance-qr-confirm-worker.php', [(string) $scene['organiser']->id, (string) $scene['event']->id, $payload]],
        ]);
        $this->assertTrue($results[0]['successful']);

        $raw = DB::table('attendances')->where('registration_id', $scene['registration']->id)->first();
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $raw->checked_in_at);

        $token = AttendanceQrToken::query()->where('registration_id', $scene['registration']->id)->whereNotNull('consumed_at')->first();
        $this->assertNotNull($token);
        $this->assertNotNull($token->consumed_at);

        // History: void keeps the row, unique current marker still holds.
        $attendance = Attendance::query()->where('registration_id', $scene['registration']->id)->firstOrFail();
        $attendance->forceFill([
            'active_marker' => null,
            'voided_at' => now('UTC'),
            'voided_by' => $scene['organiser']->id,
            'void_reason' => 'Integrity history check',
        ])->save();

        $this->assertSame(0, $this->committedCurrentAttendances($scene['registration']->id));
        $this->assertSame(1, Attendance::query()->where('registration_id', $scene['registration']->id)->count());
    }
}
