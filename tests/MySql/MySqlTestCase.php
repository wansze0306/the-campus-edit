<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Base class of the isolated MySQL suite (phpunit.mysql.xml).
 *
 * Safety: before anything touches the database, the guard confirms that
 * the default connection is MySQL and that both the configured name and
 * SELECT DATABASE() are exactly campus_event_system_testing. The main
 * database campus_event_system is refused explicitly. Only additive,
 * non-destructive migrations are run, and each test deletes only the
 * fixture rows it created (tagged with a run ID).
 */

namespace Tests\MySql;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Registration;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class MySqlTestCase extends TestCase
{
    public const TESTING_DATABASE = 'campus_event_system_testing';

    public const MAIN_DATABASE = 'campus_event_system';

    private static bool $migrated = false;

    protected string $runId;

    /** @var array{users: list<int>, events: list<int>, venues: list<int>, categories: list<int>} */
    private array $fixtures = ['users' => [], 'events' => [], 'venues' => [], 'categories' => []];

    protected function setUp(): void
    {
        parent::setUp();

        static::assertTestingDatabase();

        if (! self::$migrated) {
            Artisan::call('migrate', ['--force' => true]);
            self::$migrated = true;
        }

        $this->runId = 'RUN'.Str::upper(Str::random(8));
    }

    protected function tearDown(): void
    {
        static::assertTestingDatabase();

        // Attendance rows (Module 3) must be removed before registrations because
        // of RESTRICT foreign keys. Safe for Module 2 tests when no rows exist.
        $registrationIds = Registration::query()
            ->where(function ($query) {
                $query->whereIn('event_id', $this->fixtures['events'])
                    ->orWhereIn('user_id', $this->fixtures['users']);
            })
            ->pluck('id');

        if ($registrationIds->isNotEmpty()) {
            DB::table('attendances')->whereIn('registration_id', $registrationIds)->delete();
            DB::table('attendance_qr_tokens')->whereIn('registration_id', $registrationIds)->delete();
        }

        Registration::query()->whereIn('event_id', $this->fixtures['events'])->delete();
        Registration::query()->whereIn('user_id', $this->fixtures['users'])->delete();
        Event::query()->whereIn('id', $this->fixtures['events'])->delete();
        Venue::query()->whereIn('id', $this->fixtures['venues'])->delete();
        EventCategory::query()->whereIn('id', $this->fixtures['categories'])->delete();
        User::query()->whereIn('id', $this->fixtures['users'])->delete();

        parent::tearDown();
    }

    /**
     * Abort unless every check points at the isolated testing database.
     */
    public static function assertTestingDatabase(): void
    {
        $default = config('database.default');
        $configured = config("database.connections.{$default}.database");

        if ($default !== 'mysql' || $configured !== self::TESTING_DATABASE) {
            static::abort("Refusing to run: connection [{$default}] database [{$configured}] is not ".self::TESTING_DATABASE.'.');
        }

        $actual = DB::connection('mysql')->selectOne('SELECT DATABASE() AS name')->name ?? null;

        if ($actual === self::MAIN_DATABASE || $actual !== self::TESTING_DATABASE) {
            static::abort("Refusing to run: connected to [{$actual}] instead of ".self::TESTING_DATABASE.'.');
        }
    }

    private static function abort(string $message): never
    {
        fwrite(STDERR, $message.PHP_EOL);

        throw new \RuntimeException($message);
    }

    /**
     * Committed fixtures (autocommit, no wrapping transaction) so that
     * worker processes on other connections can see them.
     */
    protected function eventWithCapacity(int $capacity): Event
    {
        $creator = $this->track('users', User::factory()->clubRepresentative()->create(['email' => Str::lower($this->runId).'-creator@mysql.test']));
        $category = $this->track('categories', EventCategory::factory()->create(['name' => $this->runId.' Category']));
        $venue = $this->track('venues', Venue::factory()->create(['name' => $this->runId.' Hall', 'capacity' => 500]));

        $start = now('UTC')->addDays(30)->setTime(2, 0);

        return $this->track('events', Event::factory()->published()->internal()->create([
            'title' => $this->runId.' Race Event',
            'event_category_id' => $category->id,
            'venue_id' => $venue->id,
            'created_by' => $creator->id,
            'start_at' => $start,
            'end_at' => $start->copy()->addHours(3),
            'registration_deadline' => $start->copy()->subDay(),
            'capacity' => $capacity,
        ]));
    }

    protected function student(int $index = 0): User
    {
        return $this->track('users', User::factory()->create([
            'name' => "{$this->runId} Student {$index}",
            'email' => Str::lower($this->runId)."-student{$index}@mysql.test",
        ]));
    }

    /**
     * Count rows through a brand-new connection to prove they are committed.
     */
    protected function committedActiveRegistrations(int $eventId): int
    {
        config(['database.connections.mysql_verify' => config('database.connections.mysql')]);
        DB::purge('mysql_verify');

        return (int) DB::connection('mysql_verify')->table('registrations')
            ->where('event_id', $eventId)
            ->where('status', Registration::STATUS_REGISTERED)
            ->count();
    }

    /**
     * @template T of \Illuminate\Database\Eloquent\Model
     *
     * @param  T  $model
     * @return T
     */
    protected function track(string $type, $model)
    {
        $this->fixtures[$type][] = $model->id;

        return $model;
    }
}
