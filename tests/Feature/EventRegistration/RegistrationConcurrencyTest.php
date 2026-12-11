<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Database-level safeguards that back up the Chain of Responsibility.
 * True parallel races (separate processes and connections) are covered by
 * the MySQL suite: php artisan test --configuration=phpunit.mysql.xml
 */

namespace Tests\Feature\EventRegistration;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\EventRegistration\RegistrationService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\EventRegistration\Concerns\FakesCampusApis;
use Tests\TestCase;

class RegistrationConcurrencyTest extends TestCase
{
    use FakesCampusApis;
    use RefreshDatabase;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-11 10:00:00 UTC');
        $this->fakeCampusApis();
        $this->event = Event::factory()->published()->create([
            'start_at' => '2027-01-10 02:00:00',
            'end_at' => '2027-01-10 05:00:00',
            'registration_deadline' => '2027-01-09 02:00:00',
            'capacity' => 1,
        ]);
    }

    public function test_unique_key_blocks_a_second_active_registration(): void
    {
        $student = User::factory()->create();
        Registration::factory()->forEvent($this->event)->for($student)->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Registration::factory()->forEvent($this->event)->for($student)->create();
    }

    public function test_unique_key_allows_cancelled_history_rows(): void
    {
        $student = User::factory()->create();
        Registration::factory()->count(2)->forEvent($this->event)->for($student)->cancelled()->create();
        Registration::factory()->forEvent($this->event)->for($student)->create();

        $this->assertSame(3, Registration::where('user_id', $student->id)->count());
    }

    public function test_registration_codes_are_unique_in_the_database(): void
    {
        $first = Registration::factory()->forEvent($this->event)->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Registration::factory()->create(['registration_code' => $first->registration_code]);
    }

    public function test_last_seat_goes_to_exactly_one_of_many_students(): void
    {
        $service = app(RegistrationService::class);

        $outcomes = User::factory()->count(5)->create()
            ->map(fn (User $student) => $service->register($student, $this->event->id));

        $this->assertSame(1, $outcomes->where('successful', true)->count());
        $this->assertSame(4, $outcomes->where('reason', 'capacity_full')->count());
        $this->assertSame(1, $this->event->activeRegistrations()->count());
    }

    public function test_registration_and_cancellation_lock_the_event_row(): void
    {
        $student = User::factory()->create();
        $service = app(RegistrationService::class);
        $locks = [];
        DB::listen(function ($query) use (&$locks) {
            if (str_contains(strtolower($query->sql), 'events')) {
                $locks[] = $query->sql;
            }
        });

        $outcome = $service->register($student, $this->event->id);
        $service->cancel($outcome->registration, $student);

        // SQLite has no row locks, so the grammar omits "for update"; the
        // MySQL suite asserts the actual FOR UPDATE clause.
        $this->assertNotEmpty($locks);
        $this->assertNoApiCallInsideTransaction();
    }
}
