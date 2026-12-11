<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * MySQL-specific checks: migrated schema, FOR UPDATE row lock and UTC
 * DATETIME storage (the MySQL session time zone is not changed).
 */

namespace Tests\MySql;

use App\Models\Registration;
use App\Services\EventRegistration\RegistrationService;
use Illuminate\Support\Facades\DB;
use Tests\Feature\EventRegistration\Concerns\FakesCampusApis;

class RegistrationStorageTest extends MySqlTestCase
{
    use FakesCampusApis;

    public function test_registrations_table_matches_the_migration(): void
    {
        $columns = collect(DB::select(
            'SELECT COLUMN_NAME AS name, DATA_TYPE AS type, IS_NULLABLE AS nullable FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [self::TESTING_DATABASE, 'registrations']
        ))->keyBy('name');

        foreach (['registered_at', 'cancelled_at', 'created_at', 'updated_at'] as $column) {
            $this->assertSame('datetime', $columns[$column]->type, "{$column} must be DATETIME.");
        }

        $this->assertSame('NO', $columns['registered_at']->nullable);
        $this->assertSame('YES', $columns['active_marker']->nullable);

        $unique = collect(DB::select(
            'SELECT COLUMN_NAME AS name FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ? ORDER BY SEQ_IN_INDEX',
            [self::TESTING_DATABASE, 'registrations', 'registrations_one_active_per_user']
        ))->pluck('name')->all();

        $this->assertSame(['event_id', 'user_id', 'active_marker'], $unique);
    }

    public function test_registration_locks_the_event_row_with_for_update(): void
    {
        $this->fakeCampusApis();
        $event = $this->eventWithCapacity(5);
        $student = $this->student();
        $statements = [];
        DB::listen(function ($query) use (&$statements) {
            $statements[] = strtolower($query->sql);
        });

        $outcome = app(RegistrationService::class)->register($student, $event->id);

        $this->assertTrue($outcome->successful);
        $this->assertNotEmpty(array_filter($statements, fn (string $sql) => str_contains($sql, '`events`') && str_ends_with(trim($sql), 'for update')));
        $this->assertNoApiCallInsideTransaction();
    }

    public function test_registered_and_cancelled_times_are_stored_as_utc_datetime(): void
    {
        $this->fakeCampusApis();
        $event = $this->eventWithCapacity(5);
        $student = $this->student();
        $service = app(RegistrationService::class);

        $this->travelTo(now('UTC')->setTime(10, 0, 0));
        $registration = $service->register($student, $event->id)->registration;

        $this->travelTo(now('UTC')->setTime(11, 30, 0));
        $service->cancel($registration, $student, 'Timezone check');

        $raw = DB::table('registrations')->where('id', $registration->id)->first();
        $today = now('UTC')->format('Y-m-d');

        $this->assertSame("{$today} 10:00:00", $raw->registered_at);
        $this->assertSame("{$today} 11:30:00", $raw->cancelled_at);
        $this->assertSame("{$today} 11:30:00", $raw->updated_at);

        $fresh = Registration::findOrFail($registration->id);
        $this->assertSame('6:00 PM', $fresh->registered_at->campus()->format('g:i A'));
        $this->assertSame('7:30 PM', $fresh->cancelled_at->campus()->format('g:i A'));
    }
}
