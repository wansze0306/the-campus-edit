<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 */

namespace Tests\Feature\EventRegistration;

use App\Models\Event;
use App\Models\Organisation;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\EventManagement\Concerns\BuildsEvents;
use Tests\TestCase;

class ParticipantListTest extends TestCase
{
    use BuildsEvents;
    use RefreshDatabase;

    private Organisation $organisation;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-11 10:00:00 UTC');
        $this->organisation = Organisation::factory()->create();
        $this->event = Event::factory()->published()->forOrganisation($this->organisation)->create(['capacity' => 40]);

        Registration::factory()->forEvent($this->event)->for(User::factory()->create(['name' => 'Active Alice']))->create();
        Registration::factory()->forEvent($this->event)->for(User::factory()->create(['name' => 'Cancelled Carl']))->cancelled()->create();
    }

    public function test_owning_organiser_sees_participants(): void
    {
        $this->actingAs($this->organiserOf($this->organisation))
            ->get(route('manage.events.participants', $this->event))
            ->assertOk()
            ->assertSee('Active Alice')
            ->assertSee('Cancelled Carl');
    }

    public function test_status_filter_limits_the_list(): void
    {
        $this->actingAs($this->organiserOf($this->organisation))
            ->get(route('manage.events.participants', ['event' => $this->event, 'status' => 'registered']))
            ->assertOk()
            ->assertSee('Active Alice')
            ->assertDontSee('Cancelled Carl');
    }

    public function test_administrator_sees_participants(): void
    {
        $this->actingAs(User::factory()->administrator()->create())
            ->get(route('manage.events.participants', $this->event))
            ->assertOk()
            ->assertSee('Active Alice');
    }

    public function test_organiser_of_another_organisation_gets_404(): void
    {
        $this->actingAs($this->organiserOf(Organisation::factory()->create()))
            ->get(route('manage.events.participants', $this->event))
            ->assertNotFound();
    }

    public function test_students_and_guests_cannot_see_participants(): void
    {
        $this->get(route('manage.events.participants', $this->event))->assertRedirect(route('login'));

        $response = $this->actingAs(User::factory()->create())->get(route('manage.events.participants', $this->event));
        $this->assertContains($response->status(), [403, 404]);
    }
}
