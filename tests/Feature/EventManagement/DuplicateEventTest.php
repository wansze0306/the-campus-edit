<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace Tests\Feature\EventManagement;

use App\Models\Attendance;
use App\Models\AttendanceQrToken;
use App\Models\Event;
use App\Models\EventApproval;
use App\Models\Organisation;
use App\Models\Registration;
use App\Models\User;
use App\Patterns\EventState\DraftState;
use App\Patterns\EventState\PublishedState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\EventManagement\Concerns\BuildsEvents;
use Tests\TestCase;

class DuplicateEventTest extends TestCase
{
    use BuildsEvents;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stubAttendanceInformationApi();
        $this->fakeUserInformationApi();
    }

    public function test_administrator_can_duplicate_an_event_as_draft(): void
    {
        $organisation = Organisation::factory()->create();
        $source = Event::factory()->published()->forOrganisation($organisation)->create([
            'title' => 'Original Career Fair',
            'description' => str_repeat('Useful description for students. ', 3),
            'banner_path' => 'events/shared-banner.jpg',
            'capacity' => 120,
        ]);
        EventApproval::factory()->create([
            'event_id' => $source->id,
            'action' => EventApproval::ACTION_PUBLISHED,
        ]);
        $registration = Registration::factory()->forEvent($source)->create();
        Attendance::factory()->forRegistration($registration)->create();
        AttendanceQrToken::factory()->create(['registration_id' => $registration->id]);

        $admin = User::factory()->administrator()->create();

        $response = $this->actingAs($admin)->post(route('manage.events.duplicate', $source));

        $copy = Event::query()->where('title', 'Copy of Original Career Fair')->first();
        $this->assertNotNull($copy);
        $response->assertRedirect(route('manage.events.edit', $copy));

        $this->assertSame(DraftState::NAME, $copy->status);
        $this->assertNotSame($source->id, $copy->id);
        $this->assertSame($source->description, $copy->description);
        $this->assertSame($source->event_category_id, $copy->event_category_id);
        $this->assertSame($source->venue_id, $copy->venue_id);
        $this->assertSame($source->organisation_id, $copy->organisation_id);
        $this->assertSame($source->capacity, $copy->capacity);
        $this->assertSame($source->banner_path, $copy->banner_path);
        $this->assertTrue($source->start_at->equalTo($copy->start_at));
        $this->assertNull($copy->submitted_at);
        $this->assertNull($copy->published_at);
        $this->assertNull($copy->cancelled_at);
        $this->assertSame(0, $copy->approvals()->count());
        $this->assertSame(0, $copy->registrations()->count());
        $this->assertSame(0, $copy->attendances()->count());
        $this->assertSame(1, $source->approvals()->count());
        $this->assertSame(1, $source->registrations()->count());
        $this->assertSame(PublishedState::NAME, $source->fresh()->status);
        $this->assertSame(1, AttendanceQrToken::query()->where('registration_id', $registration->id)->count());
    }

    public function test_organiser_can_duplicate_own_organisation_event(): void
    {
        $organisation = Organisation::factory()->create();
        $organiser = $this->organiserOf($organisation);
        $source = Event::factory()->published()->forOrganisation($organisation)->create(['title' => 'Club Night']);

        $this->actingAs($organiser)->post(route('manage.events.duplicate', $source))
            ->assertRedirect();

        $copy = Event::query()->where('title', 'Copy of Club Night')->first();
        $this->assertNotNull($copy);
        $this->assertSame(DraftState::NAME, $copy->status);
        $this->assertSame($organisation->id, $copy->organisation_id);
        $this->assertSame($organiser->id, $copy->created_by);
    }

    public function test_cross_organisation_duplication_is_rejected(): void
    {
        $source = Event::factory()->published()->forOrganisation(Organisation::factory()->create())->create();
        $other = $this->organiserOf(Organisation::factory()->create());

        $before = Event::count();

        $this->actingAs($other)->post(route('manage.events.duplicate', $source))->assertNotFound();
        $this->assertSame($before, Event::count());
    }

    public function test_students_and_guests_cannot_duplicate(): void
    {
        $source = Event::factory()->published()->create();

        $this->post(route('manage.events.duplicate', $source))->assertRedirect(route('login'));

        $response = $this->actingAs(User::factory()->create())->post(route('manage.events.duplicate', $source));
        $this->assertContains($response->status(), [403, 404]);
        $this->assertSame(1, Event::count());
    }

    public function test_manage_show_offers_duplicate_action(): void
    {
        $organisation = Organisation::factory()->create();
        $event = Event::factory()->forOrganisation($organisation)->create();

        $this->actingAs($this->organiserOf($organisation))
            ->get(route('manage.events.show', $event))
            ->assertOk()
            ->assertSee('DUPLICATE EVENT')
            ->assertSee(route('manage.events.duplicate', $event), false);
    }
}
