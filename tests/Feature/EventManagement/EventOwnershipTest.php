<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Broken Access Control and IDOR: organisers can only reach events of
 * their own organisation, whatever ID they put in the URL.
 */

namespace Tests\Feature\EventManagement;

use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\EventManagement\Concerns\BuildsEvents;
use Tests\TestCase;

class EventOwnershipTest extends TestCase
{
    use BuildsEvents, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stubAttendanceInformationApi();
    }

    public function test_organiser_cannot_access_another_organisations_event_by_id(): void
    {
        $this->fakeUserInformationApi();
        $ours = Organisation::factory()->create();
        $theirs = Organisation::factory()->create();
        $rep = $this->organiserOf($ours);
        $draft = Event::factory()->forOrganisation($theirs)->create(['title' => 'Their Secret Draft']);
        $published = Event::factory()->forOrganisation($theirs)->published()->create();

        $this->actingAs($rep)->get(route('manage.events.show', $draft))->assertNotFound();
        $this->actingAs($rep)->get(route('manage.events.edit', $draft))->assertNotFound();
        $this->actingAs($rep)->put(route('manage.events.update', $draft), $this->validEventPayload(['title' => 'Hijacked']))->assertNotFound();
        $this->actingAs($rep)->delete(route('manage.events.destroy', $draft))->assertNotFound();
        $this->actingAs($rep)->post(route('manage.events.submit', $draft))->assertNotFound();
        $this->actingAs($rep)->post(route('manage.events.cancel', $published), ['remarks' => 'Sabotage'])->assertNotFound();

        $this->assertSame('Their Secret Draft', $draft->fresh()->title);
        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertSame('published', $published->fresh()->status);
    }

    public function test_event_listing_only_contains_the_organisers_own_events(): void
    {
        $ours = Organisation::factory()->create();
        $rep = $this->organiserOf($ours);
        Event::factory()->forOrganisation($ours)->create(['title' => 'Our Event']);
        Event::factory()->create(['title' => 'Foreign Event']);
        Event::factory()->internal()->create(['title' => 'Internal Event']);

        $this->actingAs($rep)->get(route('manage.events.index'))
            ->assertOk()
            ->assertSee('Our Event')
            ->assertDontSee('Foreign Event')
            ->assertDontSee('Internal Event');
    }

    public function test_administrator_can_access_every_event(): void
    {
        $admin = User::factory()->administrator()->create();
        $event = Event::factory()->create(['title' => 'Any Club Event']);

        $this->actingAs($admin)->get(route('manage.events.show', $event))->assertOk()->assertSee('Any Club Event');
        $this->actingAs($admin)->get(route('manage.events.index'))->assertSee('Any Club Event');
    }

    public function test_students_cannot_reach_event_management(): void
    {
        $student = User::factory()->create();
        $event = Event::factory()->create();

        $this->actingAs($student)->get(route('manage.dashboard'))->assertForbidden();
        $this->actingAs($student)->get(route('manage.events.index'))->assertForbidden();
        $this->actingAs($student)->get(route('manage.events.show', $event))->assertForbidden();
        $this->actingAs($student)->post(route('manage.events.store'), $this->validEventPayload())->assertForbidden();

        $this->assertSame(1, Event::count());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $event = Event::factory()->create();

        $this->get(route('manage.dashboard'))->assertRedirect(route('login'));
        $this->get(route('manage.events.show', $event))->assertRedirect(route('login'));
        $this->post(route('manage.events.store'), $this->validEventPayload())->assertRedirect(route('login'));
    }

    public function test_organiser_without_an_organisation_cannot_create_events(): void
    {
        $unlinked = User::factory()->clubRepresentative()->create();

        $this->actingAs($unlinked)->get(route('manage.dashboard'))->assertOk()->assertSee('Account not linked');
        $this->actingAs($unlinked)->get(route('manage.events.create'))->assertForbidden();
        $this->actingAs($unlinked)->post(route('manage.events.store'), $this->validEventPayload())->assertForbidden();

        $this->assertSame(0, Event::count());
    }

    public function test_members_of_an_inactive_organisation_lose_access(): void
    {
        $inactive = Organisation::factory()->inactive()->create();
        $rep = $this->organiserOf($inactive);
        $event = Event::factory()->forOrganisation($inactive)->create();

        $this->actingAs($rep)->get(route('manage.events.create'))->assertForbidden();
        $this->actingAs($rep)->get(route('manage.events.show', $event))->assertNotFound();
    }

    public function test_external_organisation_user_manages_only_their_partner_events(): void
    {
        $partner = Organisation::factory()->external()->create();
        $user = $this->organiserOf($partner);
        $own = Event::factory()->forOrganisation($partner)->create();
        $clubEvent = Event::factory()->create();

        $this->actingAs($user)->get(route('manage.events.show', $own))->assertOk();
        $this->actingAs($user)->get(route('manage.events.show', $clubEvent))->assertNotFound();
    }
}
