<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * OPEN / FULL / CLOSED / PAST badges on the All Events directory are
 * calculated from the event row and its active registrations.
 */

namespace Tests\Feature\EventRegistration;

use App\Models\Event;
use App\Models\Registration;
use App\Support\RegistrationAvailability;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-11 10:00:00 UTC');
    }

    private function event(array $attributes = []): Event
    {
        return Event::factory()->published()->create(array_merge([
            'start_at' => '2027-01-10 02:00:00',
            'end_at' => '2027-01-10 05:00:00',
            'registration_deadline' => '2027-01-09 02:00:00',
            'capacity' => 2,
        ], $attributes));
    }

    public function test_open_when_published_before_deadline_with_seats(): void
    {
        $availability = RegistrationAvailability::for($this->event());

        $this->assertSame(RegistrationAvailability::OPEN, $availability->status);
        $this->assertSame(2, $availability->remaining());
        $this->assertTrue($availability->isOpen());
    }

    public function test_full_when_active_registrations_reach_capacity(): void
    {
        $event = $this->event();
        Registration::factory()->count(2)->forEvent($event)->create();

        $this->assertSame(RegistrationAvailability::FULL, RegistrationAvailability::for($event)->status);
    }

    public function test_cancelled_registrations_keep_the_event_open(): void
    {
        $event = $this->event();
        Registration::factory()->forEvent($event)->create();
        Registration::factory()->forEvent($event)->cancelled()->create();

        $this->assertSame(RegistrationAvailability::OPEN, RegistrationAvailability::for($event)->status);
    }

    public function test_closed_after_deadline_or_once_started(): void
    {
        $this->assertSame(RegistrationAvailability::CLOSED, RegistrationAvailability::for($this->event(['registration_deadline' => '2026-12-11 09:00:00']))->status);
        $this->assertSame(RegistrationAvailability::CLOSED, RegistrationAvailability::for($this->event([
            'start_at' => '2026-12-11 09:00:00', 'end_at' => '2026-12-11 12:00:00', 'registration_deadline' => null,
        ]))->status);
    }

    public function test_past_after_the_event_ended(): void
    {
        $event = $this->event(['start_at' => '2026-11-01 02:00:00', 'end_at' => '2026-11-01 05:00:00', 'registration_deadline' => null]);

        $this->assertSame(RegistrationAvailability::PAST, RegistrationAvailability::for($event)->status);
    }

    public function test_unpublished_events_have_no_availability(): void
    {
        $this->assertNull(RegistrationAvailability::for(Event::factory()->pendingApproval()->create()));
    }

    public function test_directory_cards_show_live_badges(): void
    {
        $this->event(['title' => 'Open Forum']);
        $full = $this->event(['title' => 'Full Forum', 'capacity' => 1]);
        Registration::factory()->forEvent($full)->create();
        $this->event(['title' => 'Closed Forum', 'registration_deadline' => '2026-12-11 09:00:00']);
        $this->event(['title' => 'Past Forum', 'start_at' => '2026-11-01 02:00:00', 'end_at' => '2026-11-01 05:00:00', 'registration_deadline' => null]);

        $this->get(route('events.index', ['when' => 'all']))
            ->assertOk()
            ->assertSee('<span class="directory-card-flag is-open">OPEN</span>', false)
            ->assertSee('<span class="directory-card-flag is-full">FULL</span>', false)
            ->assertSee('<span class="directory-card-flag is-closed">CLOSED</span>', false)
            ->assertSee('<span class="directory-card-flag is-past">PAST</span>', false);
    }

    public function test_directory_badge_changes_when_a_seat_is_released(): void
    {
        $event = $this->event(['title' => 'Tight Forum', 'capacity' => 1]);
        $registration = Registration::factory()->forEvent($event)->create();

        $this->get(route('events.index'))->assertSee('<span class="directory-card-flag is-full">FULL</span>', false);

        $registration->forceFill(['status' => Registration::STATUS_CANCELLED, 'active_marker' => null, 'cancelled_at' => now()])->save();

        $this->get(route('events.index'))
            ->assertSee('<span class="directory-card-flag is-open">OPEN</span>', false)
            ->assertDontSee('is-full', false);
    }

    public function test_event_page_shows_remaining_seats(): void
    {
        $event = $this->event(['capacity' => 5]);
        Registration::factory()->count(2)->forEvent($event)->create();

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSeeInOrder(['<strong>3</strong>', 'of 5 seats left'], false);
    }
}
