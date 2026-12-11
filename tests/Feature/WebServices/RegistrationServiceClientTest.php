<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Consumer tests: RegistrationServiceClient sends real HTTP requests with
 * the X-API-KEY header, and the Profile page (Module 4) shows the history
 * it receives from the Registration History API.
 */

namespace Tests\Feature\WebServices;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\Api\RegistrationServiceClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Feature\EventRegistration\Concerns\FakesCampusApis;
use Tests\TestCase;

class RegistrationServiceClientTest extends TestCase
{
    use FakesCampusApis;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-11 10:00:00 UTC');
    }

    public function test_client_calls_both_endpoints_over_http_with_the_api_key(): void
    {
        $this->fakeCampusApis();
        $event = Event::factory()->published()->create();
        $registration = Registration::factory()->forEvent($event)->create();

        $client = app(RegistrationServiceClient::class);

        $info = $client->getEventRegistrations($event->id, ['status' => 'registered']);
        $history = $client->getUserRegistrations($registration->user_id);

        $this->assertTrue($info->isSuccess());
        $this->assertSame($registration->registration_code, $info->data['registrations'][0]['registrationCode']);
        $this->assertTrue($history->isSuccess());
        $this->assertSame($event->id, $history->data['registrations'][0]['eventID']);

        Http::assertSent(fn (Request $request) => $request->hasHeader('X-API-KEY', 'test-key')
            && str_contains($request->url(), "/api/v1/events/{$event->id}/registrations")
            && $request['status'] === 'registered');
        Http::assertSent(fn (Request $request) => str_contains($request->url(), "/api/v1/users/{$registration->user_id}/registrations"));
    }

    public function test_client_reports_unavailable_service_as_error(): void
    {
        $this->fakeCampusApis(['campus-api.test/*' => Http::failedConnection()]);

        $this->assertTrue(app(RegistrationServiceClient::class)->getUserRegistrations(1)->isError());
    }

    public function test_profile_page_shows_history_from_the_api(): void
    {
        $this->fakeCampusApis();
        $student = User::factory()->create();
        $event = Event::factory()->published()->create(['title' => 'Career Workshop']);
        $registration = Registration::factory()->forEvent($event)->for($student)->create();

        $this->actingAs($student)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Career Workshop')
            ->assertSee($registration->registration_code)
            ->assertSee('VIEW ALL MY REGISTRATIONS');

        $this->assertContains("/api/v1/users/{$student->id}/registrations", array_column($this->campusApiCalls, 'path'));
    }

    public function test_profile_page_degrades_gracefully_when_history_api_is_down(): void
    {
        $this->fakeCampusApis(['campus-api.test/*' => Http::failedConnection()]);

        $this->actingAs(User::factory()->create())->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Your registration history is temporarily unavailable.');
    }

    public function test_profile_page_does_not_call_the_api_for_organisers(): void
    {
        $this->fakeCampusApis();

        $this->actingAs(User::factory()->clubRepresentative()->create())->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Event registration is available to student accounts.');

        $this->assertSame([], $this->campusApiCalls);
    }
}
