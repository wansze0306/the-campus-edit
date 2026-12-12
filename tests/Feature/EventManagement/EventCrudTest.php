<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace Tests\Feature\EventManagement;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\EventManagement\Concerns\BuildsEvents;
use Tests\TestCase;

class EventCrudTest extends TestCase
{
    use BuildsEvents, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stubAttendanceInformationApi();
        // Creating an event verifies the organiser through the User Information API.
        $this->fakeUserInformationApi();
    }

    public function test_organiser_creates_a_draft_for_their_own_organisation(): void
    {
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);

        $this->actingAs($rep)->get(route('manage.events.create'))->assertOk()->assertSee('Create an event');

        $response = $this->actingAs($rep)->post(route('manage.events.store'), $this->validEventPayload([
            'status' => 'published',
            'created_by' => 999,
        ]));

        $event = Event::firstWhere('title', 'Cloud Computing Workshop');
        $response->assertRedirect(route('manage.events.show', $event));

        $this->assertSame('draft', $event->status, 'Status must not be mass assignable.');
        $this->assertSame($club->id, $event->organisation_id);
        $this->assertSame($rep->id, $event->created_by);
        $this->assertSame(150, $event->capacity);
    }

    public function test_organiser_cannot_choose_another_organisation(): void
    {
        $club = Organisation::factory()->create();
        $other = Organisation::factory()->create();
        $rep = $this->organiserOf($club);

        $this->actingAs($rep)->post(route('manage.events.store'), $this->validEventPayload([
            'organisation_id' => $other->id,
        ]))->assertSessionHasErrors('organisation_id');

        $this->assertSame(0, Event::count());
    }

    public function test_administrator_can_create_internal_and_organisation_events(): void
    {
        $admin = User::factory()->administrator()->create();
        $club = Organisation::factory()->create();

        $this->actingAs($admin)->post(route('manage.events.store'), $this->validEventPayload(['title' => 'Convocation Rehearsal']))
            ->assertRedirect();
        $this->actingAs($admin)->post(route('manage.events.store'), $this->validEventPayload(['title' => 'Club Night', 'organisation_id' => $club->id]))
            ->assertRedirect();

        $this->assertNull(Event::firstWhere('title', 'Convocation Rehearsal')->organisation_id);
        $this->assertSame($club->id, Event::firstWhere('title', 'Club Night')->organisation_id);
    }

    public function test_organiser_can_view_edit_and_update_a_draft(): void
    {
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);
        $event = Event::factory()->forOrganisation($club)->create(['created_by' => $rep->id]);

        $this->actingAs($rep)->get(route('manage.events.index'))->assertOk()->assertSee($event->title);
        $this->actingAs($rep)->get(route('manage.events.show', $event))->assertOk()->assertSee($event->title);
        $this->actingAs($rep)->get(route('manage.events.edit', $event))->assertOk();

        $this->actingAs($rep)->put(route('manage.events.update', $event), $this->validEventPayload(['title' => 'Updated Title']))
            ->assertRedirect(route('manage.events.show', $event));

        $this->assertSame('Updated Title', $event->fresh()->title);
        $this->assertSame($club->id, $event->fresh()->organisation_id);
    }

    public function test_draft_and_rejected_events_can_be_deleted(): void
    {
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);
        $draft = Event::factory()->forOrganisation($club)->create();
        $rejected = Event::factory()->forOrganisation($club)->rejected()->create();

        $this->actingAs($rep)->delete(route('manage.events.destroy', $draft))->assertRedirect(route('manage.events.index'));
        $this->actingAs($rep)->delete(route('manage.events.destroy', $rejected))->assertRedirect(route('manage.events.index'));

        $this->assertModelMissing($draft);
        $this->assertModelMissing($rejected);
    }

    public function test_pending_published_and_cancelled_events_cannot_be_edited_or_deleted(): void
    {
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);
        $admin = User::factory()->administrator()->create();

        foreach (['pendingApproval', 'published', 'cancelled'] as $state) {
            $event = Event::factory()->forOrganisation($club)->{$state}()->create(['title' => 'Locked Event']);

            foreach ([$rep, $admin] as $user) {
                $this->actingAs($user)->get(route('manage.events.edit', $event))->assertForbidden();
                $this->actingAs($user)->put(route('manage.events.update', $event), $this->validEventPayload(['title' => 'Changed']))->assertForbidden();
                $this->actingAs($user)->delete(route('manage.events.destroy', $event))->assertForbidden();
            }

            $this->assertSame('Locked Event', $event->fresh()->title);
        }
    }

    public function test_invalid_event_input_is_rejected(): void
    {
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);

        $this->actingAs($rep)->post(route('manage.events.store'), [
            'title' => 'Hi',
            'description' => 'Too short',
            'event_category_id' => 999,
            'venue_id' => 999,
            'start_at' => now()->subDay()->format('Y-m-d\TH:i'),
            'end_at' => 'not-a-date',
            'capacity' => 0,
        ])->assertSessionHasErrors(['title', 'description', 'event_category_id', 'venue_id', 'start_at', 'end_at', 'capacity']);

        $start = now()->addDays(5);
        $this->actingAs($rep)->post(route('manage.events.store'), $this->validEventPayload([
            'start_at' => $start->format('Y-m-d\TH:i'),
            'end_at' => $start->copy()->subHour()->format('Y-m-d\TH:i'),
            'registration_deadline' => $start->copy()->addDay()->format('Y-m-d\TH:i'),
        ]))->assertSessionHasErrors(['end_at', 'registration_deadline']);

        $this->assertSame(0, Event::count());
    }

    public function test_capacity_cannot_exceed_the_venue_capacity(): void
    {
        $rep = $this->organiserOf(Organisation::factory()->create());
        $venue = Venue::factory()->create(['capacity' => 50]);

        $this->actingAs($rep)->post(route('manage.events.store'), $this->validEventPayload([
            'venue_id' => $venue->id,
            'capacity' => 51,
        ]))->assertSessionHasErrors('capacity');

        $this->assertSame(0, Event::count());
    }

    public function test_inactive_categories_and_venues_cannot_be_used(): void
    {
        $rep = $this->organiserOf(Organisation::factory()->create());

        $this->actingAs($rep)->post(route('manage.events.store'), $this->validEventPayload([
            'event_category_id' => EventCategory::factory()->inactive()->create()->id,
            'venue_id' => Venue::factory()->inactive()->create()->id,
        ]))->assertSessionHasErrors(['event_category_id', 'venue_id']);
    }

    public function test_a_venue_cannot_be_double_booked(): void
    {
        $rep = $this->organiserOf(Organisation::factory()->create());
        $venue = Venue::factory()->create(['capacity' => 500]);
        // Form input is Malaysia Time; the stored event is UTC.
        $start = now('Asia/Kuala_Lumpur')->addDays(10)->setTime(9, 0);
        Event::factory()->published()->create(['venue_id' => $venue->id, 'start_at' => $start->copy()->utc(), 'end_at' => $start->copy()->addHours(4)->utc()]);

        $this->actingAs($rep)->post(route('manage.events.store'), $this->validEventPayload([
            'venue_id' => $venue->id,
            'start_at' => $start->copy()->addHours(2)->format('Y-m-d\TH:i'),
            'end_at' => $start->copy()->addHours(6)->format('Y-m-d\TH:i'),
            'registration_deadline' => null,
        ]))->assertSessionHasErrors('venue_id');

        $this->actingAs($rep)->post(route('manage.events.store'), $this->validEventPayload([
            'venue_id' => $venue->id,
            'start_at' => $start->copy()->addHours(4)->format('Y-m-d\TH:i'),
            'end_at' => $start->copy()->addHours(6)->format('Y-m-d\TH:i'),
            'registration_deadline' => null,
        ]))->assertSessionHasNoErrors();
    }

    public function test_dashboard_shows_counts_for_the_organisers_events_only(): void
    {
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);
        Event::factory()->forOrganisation($club)->published()->create(['title' => 'Our Published Event']);
        Event::factory()->published()->create(['title' => 'Someone Else Event']);

        $this->actingAs($rep)->get(route('manage.dashboard'))
            ->assertOk()
            ->assertSee('Our Published Event')
            ->assertDontSee('Someone Else Event');
    }

    public function test_empty_states_are_shown(): void
    {
        $rep = $this->organiserOf(Organisation::factory()->create());

        $this->actingAs($rep)->get(route('manage.dashboard'))->assertOk()->assertSee('Your first issue starts here.');
        $this->actingAs($rep)->get(route('manage.events.index'))->assertOk()->assertSee('No events yet.');
        $this->actingAs(User::factory()->administrator()->create())->get(route('admin.approvals.index'))
            ->assertOk()->assertSee('No events are waiting for review.');
    }
}
