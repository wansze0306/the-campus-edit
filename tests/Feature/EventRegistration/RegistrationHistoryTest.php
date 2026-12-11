<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 */

namespace Tests\Feature\EventRegistration;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-11 10:00:00 UTC');
    }

    public function test_history_groups_upcoming_past_and_cancelled_registrations(): void
    {
        $student = User::factory()->create();
        $upcoming = Event::factory()->published()->create(['title' => 'Future Forum', 'start_at' => '2027-01-10 02:00:00', 'end_at' => '2027-01-10 05:00:00']);
        $past = Event::factory()->published()->create(['title' => 'Finished Fair', 'start_at' => '2026-11-01 02:00:00', 'end_at' => '2026-11-01 05:00:00', 'registration_deadline' => null]);
        $dropped = Event::factory()->published()->create(['title' => 'Dropped Talk', 'start_at' => '2027-02-01 02:00:00', 'end_at' => '2027-02-01 05:00:00']);

        Registration::factory()->forEvent($upcoming)->for($student)->create();
        Registration::factory()->forEvent($past)->for($student)->create();
        Registration::factory()->forEvent($dropped)->for($student)->cancelled()->create();

        $this->actingAs($student)->get(route('registrations.index'))
            ->assertOk()
            ->assertSeeInOrder(['Upcoming', 'Future Forum', 'Past', 'Finished Fair', 'Cancelled', 'Dropped Talk']);
    }

    public function test_history_sorts_each_section_as_a_calendar(): void
    {
        $student = User::factory()->create();
        $event = fn (string $title, string $start) => Event::factory()->published()->create([
            'title' => $title, 'start_at' => $start, 'end_at' => date('Y-m-d H:i:s', strtotime($start.' +3 hours')), 'registration_deadline' => null,
        ]);

        // Registered in the opposite order of the expected display order.
        foreach ([['Later Upcoming', '2027-03-01 02:00:00'], ['Sooner Upcoming', '2027-01-05 02:00:00'], ['Older Past', '2026-09-01 02:00:00'], ['Recent Past', '2026-11-20 02:00:00']] as $i => [$title, $start]) {
            Registration::factory()->forEvent($event($title, $start))->for($student)->create(['registered_at' => now()->subDays(10 - $i)]);
        }
        Registration::factory()->forEvent($event('Cancelled Early', '2027-02-01 02:00:00'))->for($student)->cancelled()->create(['cancelled_at' => now()->subDays(5)]);
        Registration::factory()->forEvent($event('Cancelled Late', '2027-02-02 02:00:00'))->for($student)->cancelled()->create(['cancelled_at' => now()->subDay()]);

        $this->actingAs($student)->get(route('registrations.index'))
            ->assertOk()
            ->assertSeeInOrder(['Sooner Upcoming', 'Later Upcoming', 'Recent Past', 'Older Past', 'Cancelled Late', 'Cancelled Early']);
    }

    public function test_profile_panel_lists_most_recent_registrations_first(): void
    {
        $student = User::factory()->create();
        $first = Event::factory()->published()->create(['title' => 'Registered First', 'start_at' => '2027-01-05 02:00:00', 'end_at' => '2027-01-05 05:00:00']);
        $second = Event::factory()->published()->create(['title' => 'Registered Second', 'start_at' => '2027-03-05 02:00:00', 'end_at' => '2027-03-05 05:00:00']);
        Registration::factory()->forEvent($first)->for($student)->create(['registered_at' => now()->subDays(2)]);
        Registration::factory()->forEvent($second)->for($student)->create(['registered_at' => now()->subDay()]);

        $this->withHeaders(['X-API-KEY' => config('services.campus_api.key'), 'X-Request-ID' => 'SORT-1'])
            ->getJson("/api/v1/users/{$student->id}/registrations")
            ->assertOk()
            ->assertJsonPath('data.registrations.0.event.title', 'Registered Second')
            ->assertJsonPath('data.registrations.1.event.title', 'Registered First');
    }

    public function test_history_only_lists_own_registrations(): void
    {
        $student = User::factory()->create();
        $other = User::factory()->create();
        Registration::factory()->for($other)->forEvent(Event::factory()->published()->create(['title' => 'Someone Else Event']))->create();

        $this->actingAs($student)->get(route('registrations.index'))
            ->assertOk()
            ->assertSee('No registrations yet.')
            ->assertDontSee('Someone Else Event');
    }

    public function test_history_times_are_shown_in_malaysia_time(): void
    {
        $student = User::factory()->create();
        $event = Event::factory()->published()->create(['start_at' => '2027-01-10 02:00:00', 'end_at' => '2027-01-10 05:00:00']);
        Registration::factory()->forEvent($event)->for($student)->create();

        $this->actingAs($student)->get(route('registrations.index'))
            ->assertOk()
            ->assertSee('10:00 AM');
    }

    public function test_guests_and_non_students_cannot_open_history(): void
    {
        $this->get(route('registrations.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->clubRepresentative()->create())
            ->get(route('registrations.index'))
            ->assertForbidden();
    }
}
