<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Shared fixture helpers for MySQL attendance concurrency tests.
 * Events are scheduled against wall-clock UTC so worker processes (which
 * do not share Carbon::setTestNow) stay inside the check-in window.
 */

namespace Tests\MySql;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Organisation;
use App\Models\Registration;
use App\Models\User;
use App\Models\Venue;
use App\Services\Attendance\AttendanceQrTokenService;
use Illuminate\Process\Pool;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

trait AttendanceMySqlFixtures
{
    protected Organisation $organisation;

    protected User $organiser;

    protected function prepareAttendanceSecret(): void
    {
        config(['attendance.qr_secret' => 'base64:'.base64_encode(str_repeat('m', 32))]);
    }

    /**
     * @return array{event: Event, organiser: User, student: User, registration: Registration}
     */
    protected function openAttendanceScene(int $studentIndex = 0): array
    {
        $this->prepareAttendanceSecret();
        static::assertTestingDatabase();

        $this->organisation = Organisation::factory()->create([
            'name' => $this->runId.' Club',
            'is_active' => true,
        ]);
        $this->organiser = $this->track('users', User::factory()->clubRepresentative()->create([
            'name' => $this->runId.' Organiser',
            'email' => Str::lower($this->runId).'-organiser@mysql.test',
            'organisation_id' => $this->organisation->id,
        ]));

        $category = $this->track('categories', EventCategory::factory()->create(['name' => $this->runId.' Category']));
        $venue = $this->track('venues', Venue::factory()->create(['name' => $this->runId.' Hall', 'capacity' => 500]));

        $start = now('UTC')->addMinutes(30);
        $event = $this->track('events', Event::factory()->published()->forOrganisation($this->organisation)->create([
            'title' => $this->runId.' Attendance Race',
            'event_category_id' => $category->id,
            'venue_id' => $venue->id,
            'created_by' => $this->organiser->id,
            'start_at' => $start,
            'end_at' => $start->copy()->addHours(3),
            'registration_deadline' => $start->copy()->subDay(),
            'capacity' => 50,
        ]));

        $student = $this->student($studentIndex);
        $registration = Registration::factory()->for($student)->forEvent($event)->create();

        return [
            'event' => $event,
            'organiser' => $this->organiser,
            'student' => $student,
            'registration' => $registration,
        ];
    }

    protected function issueQrPayload(Registration $registration, User $student): string
    {
        $this->prepareAttendanceSecret();

        return app(AttendanceQrTokenService::class)->issue($registration, $student)->payload;
    }

    protected function committedCurrentAttendances(int $registrationId): int
    {
        config(['database.connections.mysql_verify' => config('database.connections.mysql')]);
        DB::purge('mysql_verify');

        return (int) DB::connection('mysql_verify')->table('attendances')
            ->where('registration_id', $registrationId)
            ->where('active_marker', 1)
            ->count();
    }

    protected function committedTokenConsumed(int $registrationId): int
    {
        config(['database.connections.mysql_verify' => config('database.connections.mysql')]);
        DB::purge('mysql_verify');

        return (int) DB::connection('mysql_verify')->table('attendance_qr_tokens')
            ->where('registration_id', $registrationId)
            ->whereNotNull('consumed_at')
            ->count();
    }

    /**
     * @param  list<array{0: string, 1: list<string>}>  $commands
     * @return Collection<int, array<string, mixed>>
     */
    protected function raceWorkers(array $commands): Collection
    {
        $startAt = sprintf('%.6F', microtime(true) + 3.0);

        $results = Process::pool(function (Pool $pool) use ($commands, $startAt) {
            foreach ($commands as $index => [$script, $args]) {
                $pool->as("worker-{$index}")
                    ->path(base_path())
                    ->timeout(90)
                    ->env([
                        'APP_ENV' => 'testing',
                        'DB_CONNECTION' => 'mysql',
                        'DB_DATABASE' => self::TESTING_DATABASE,
                        'DB_URL' => '',
                        'CACHE_STORE' => 'array',
                        'ATTENDANCE_QR_SECRET' => 'base64:'.base64_encode(str_repeat('m', 32)),
                    ])
                    ->command(array_merge(
                        [PHP_BINARY, $script],
                        $args,
                        [$startAt]
                    ));
            }
        })->start()->wait();

        return collect($results->collect())->map(function ($result, $name) {
            $this->assertSame(0, $result->exitCode(), "{$name} failed: ".$result->errorOutput()."\n".$result->output());

            $decoded = json_decode(trim($result->output()), true);
            $this->assertIsArray($decoded, "{$name} printed invalid JSON: ".$result->output());
            $this->assertArrayNotHasKey('error', $decoded, "{$name} threw: ".($decoded['error'] ?? ''));

            return $decoded;
        })->values();
    }

    protected function seedManualAttendance(Registration $registration, User $organiser): Attendance
    {
        return Attendance::factory()->forRegistration($registration)->create([
            'method' => Attendance::METHOD_MANUAL,
            'checked_in_by' => $organiser->id,
            'checked_in_at' => now('UTC'),
            'active_marker' => true,
        ]);
    }
}
