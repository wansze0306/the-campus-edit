<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Event creation and submission verify the organiser through the User
 * Information API (Module 4) over HTTP, with clear English messages when
 * the service cannot confirm the user.
 */

namespace Tests\Feature\EventManagement;

use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Feature\EventManagement\Concerns\BuildsEvents;
use Tests\TestCase;

class OrganiserVerificationTest extends TestCase
{
    use BuildsEvents, RefreshDatabase;

    private User $rep;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rep = $this->organiserOf(Organisation::factory()->create(['type' => Organisation::TYPE_CLUB, 'is_active' => true]));
    }

    private function pointAtFakeService(): void
    {
        config([
            'services.campus_api.base_url' => 'http://campus-api.test',
            'services.campus_api.key' => 'secret-test-key',
        ]);
        Http::preventStrayRequests();
    }

    public function test_event_creation_verifies_the_organiser_through_the_user_information_api(): void
    {
        $this->fakeUserInformationApi();

        $this->actingAs($this->rep)->post(route('manage.events.store'), $this->validEventPayload())
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('error');

        $this->assertSame(1, Event::count());
        Http::assertSent(function (Request $request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return str_ends_with((string) parse_url($request->url(), PHP_URL_PATH), "/api/v1/users/{$this->rep->id}")
                && $request->hasHeader('X-API-KEY', 'test-key')
                && $request->hasHeader('X-Request-ID')
                && $request->header('X-Request-ID')[0] === ($query['requestID'] ?? null)
                && isset($query['timestamp']);
        });
    }

    public function test_event_submission_still_works_after_creation(): void
    {
        $this->fakeUserInformationApi();

        $this->actingAs($this->rep)->post(route('manage.events.store'), $this->validEventPayload());
        $event = Event::firstOrFail();

        $this->actingAs($this->rep)->post(route('manage.events.submit', $event))
            ->assertSessionHas('status');

        $this->assertSame('pending_approval', $event->fresh()->status);
        Http::assertSentCount(2);
    }

    public function test_unavailable_service_blocks_creation_with_a_controlled_error(): void
    {
        $this->pointAtFakeService();
        Http::fake(['campus-api.test/*' => Http::failedConnection()]);

        $this->actingAs($this->rep)
            ->from(route('manage.events.create'))
            ->post(route('manage.events.store'), $this->validEventPayload(['title' => 'Offline Service Event']))
            ->assertRedirect(route('manage.events.create'))
            ->assertSessionHas('error', 'The User Information service is currently unavailable, so the user could not be verified. Please try again later.')
            ->assertSessionHasInput('title', 'Offline Service Event');

        $this->assertSame(0, Event::count());
    }

    public function test_rejected_api_credentials_give_a_clear_message_without_exposing_the_key(): void
    {
        $this->pointAtFakeService();
        Http::fake(['campus-api.test/*' => Http::response([
            'status' => 'F', 'timestamp' => now()->toIso8601String(), 'requestID' => 'T',
            'message' => 'A valid API key is required.', 'data' => null,
        ], 401)]);

        $response = $this->actingAs($this->rep)->post(route('manage.events.store'), $this->validEventPayload());

        $response->assertSessionHas('error', fn (string $message) => str_contains($message, 'rejected this application\'s credentials')
            && ! str_contains($message, 'secret-test-key'));
        $this->assertSame(0, Event::count());
    }

    public function test_a_role_not_confirmed_by_the_api_blocks_creation(): void
    {
        $this->fakeUserInformationApi(forceRole: 'student');

        $this->actingAs($this->rep)->post(route('manage.events.store'), $this->validEventPayload())
            ->assertSessionHas('error', 'The User Information service reports that this user does not have a permitted organiser role.');

        $this->assertSame(0, Event::count());
    }

    public function test_the_user_information_api_rejects_invalid_authentication(): void
    {
        config(['services.campus_api.key' => 'correct-key']);

        $this->withHeaders(['X-API-KEY' => 'wrong-key'])
            ->getJson("/api/v1/users/{$this->rep->id}?requestID=AUTH-1")
            ->assertUnauthorized()
            ->assertJson(['status' => 'F'])
            ->assertJsonMissing(['email' => $this->rep->email]);

        $this->getJson("/api/v1/users/{$this->rep->id}?requestID=AUTH-2")->assertUnauthorized();

        $this->withHeaders(['X-API-KEY' => 'correct-key'])
            ->getJson("/api/v1/users/{$this->rep->id}?requestID=AUTH-3")
            ->assertOk()
            ->assertJson(['status' => 'S', 'data' => ['userID' => $this->rep->id]]);
    }
}
