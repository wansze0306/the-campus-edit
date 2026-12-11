<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Real races on MySQL: every attempt runs in its own PHP process with its
 * own database connection, released at the same instant.
 */

namespace Tests\MySql;

use App\Models\Registration;
use Illuminate\Process\Pool;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Process;

class ParallelRegistrationTest extends MySqlTestCase
{
    /**
     * @param  list<int>  $userIds
     * @return Collection<int, array{userID: int, successful: bool, reason: ?string}>
     */
    private function raceRegistrations(array $userIds, int $eventId): Collection
    {
        $startAt = sprintf('%.6F', microtime(true) + 3.0);

        $results = Process::pool(function (Pool $pool) use ($userIds, $eventId, $startAt) {
            foreach ($userIds as $index => $userId) {
                $pool->as("worker-{$index}")
                    ->path(base_path())
                    ->timeout(60)
                    ->env([
                        'APP_ENV' => 'testing',
                        'DB_CONNECTION' => 'mysql',
                        'DB_DATABASE' => self::TESTING_DATABASE,
                        'DB_URL' => '',
                        'CACHE_STORE' => 'array',
                    ])
                    ->command([PHP_BINARY, 'tests/MySql/bin/register-worker.php', (string) $userId, (string) $eventId, $startAt]);
            }
        })->start()->wait();

        return collect($results->collect())->map(function ($result, $name) {
            $this->assertSame(0, $result->exitCode(), "{$name} failed: ".$result->errorOutput());

            $decoded = json_decode(trim($result->output()), true);
            $this->assertIsArray($decoded, "{$name} printed invalid JSON: ".$result->output());
            $this->assertArrayNotHasKey('error', $decoded, "{$name} threw: ".($decoded['error'] ?? ''));

            return $decoded;
        })->values();
    }

    public function test_a_ten_students_race_for_one_seat(): void
    {
        $event = $this->eventWithCapacity(1);
        $students = collect(range(1, 10))->map(fn (int $i) => $this->student($i)->id)->all();

        $results = $this->raceRegistrations($students, $event->id);

        $this->assertCount(10, $results);
        $this->assertSame(1, $results->where('successful', true)->count(), 'Exactly one student must get the seat.');
        $this->assertSame(9, $results->where('reason', 'capacity_full')->count(), 'Nine students must be rejected as fully booked.');
        $this->assertSame(1, $this->committedActiveRegistrations($event->id));
        $this->assertSame(1, Registration::where('event_id', $event->id)->count());
    }

    public function test_b_same_student_submits_twice_at_once(): void
    {
        $event = $this->eventWithCapacity(10);
        $student = $this->student();

        $results = $this->raceRegistrations([$student->id, $student->id], $event->id);

        $this->assertSame(1, $results->where('successful', true)->count(), 'Exactly one submission must succeed.');
        $this->assertSame(1, $results->where('reason', 'duplicate')->count(), 'The other submission must be rejected as a duplicate.');
        $this->assertSame(1, $this->committedActiveRegistrations($event->id));
        $this->assertSame(1, Registration::where('event_id', $event->id)->where('user_id', $student->id)->count());
    }
}
