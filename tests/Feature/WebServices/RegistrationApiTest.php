<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Provider tests for the Registration Information API and the
 * Registration History API (IFA envelope, filters, privacy, authentication).
 */

namespace Tests\Feature\WebServices;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RegistrationApiTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-service-key';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-11 10:00:00 UTC');
        config(['services.campus_api.key' => self::KEY]);
    }

    private function api(string $uri): TestResponse
    {
        $headers = ['X-API-KEY' => self::KEY];

        if (! str_contains($uri, 'requestID=')) {
            $headers['X-Request-ID'] = 'REG-TEST';
        }

        return $this->withHeaders($headers)->getJson($uri);
    }

    public function test_registration_information_lists_an_events_registrations(): void
    {
        $event = Event::factory()->published()->create(['title' => 'AI Seminar', 'capacity' => 3]);
        $active = Registration::factory()->forEvent($event)->for(User::factory()->create(['email' => 'hidden@student.test']))->create();
        Registration::factory()->forEvent($event)->cancelled()->create();

        $response = $this->api("/api/v1/events/{$event->id}/registrations?requestID=REG-001")
            ->assertOk()
            ->assertJsonStructure([
                'status', 'timestamp', 'requestID', 'message',
                'data' => [
                    'event' => ['eventID', 'title', 'status', 'capacity', 'registeredCount', 'remainingSeats'],
                    'registrations' => [['registrationID', 'registrationCode', 'eventID', 'userID', 'status', 'registeredAt', 'cancelledAt']],
                    'pagination' => ['currentPage', 'perPage', 'total', 'lastPage'],
                ],
            ])
            ->assertJson([
                'status' => 'S',
                'requestID' => 'REG-001',
                'data' => [
                    'event' => ['eventID' => $event->id, 'capacity' => 3, 'registeredCount' => 1, 'remainingSeats' => 2],
                    'registrations' => [[
                        'registrationID' => $active->id,
                        'registrationCode' => $active->registration_code,
                        'userID' => $active->user_id,
                        'status' => 'registered',
                        'registeredAt' => '2026-12-11T10:00:00Z',
                        'cancelledAt' => null,
                    ]],
                    'pagination' => ['total' => 2],
                ],
            ]);

        $this->assertStringNotContainsString('hidden@student.test', $response->getContent());
    }

    public function test_registration_information_status_filter(): void
    {
        $event = Event::factory()->published()->create();
        Registration::factory()->forEvent($event)->create();
        Registration::factory()->forEvent($event)->cancelled()->create();

        $this->api("/api/v1/events/{$event->id}/registrations?status=cancelled")
            ->assertOk()
            ->assertJsonCount(1, 'data.registrations')
            ->assertJsonPath('data.registrations.0.status', 'cancelled');

        $this->api("/api/v1/events/{$event->id}/registrations?status=bogus")
            ->assertStatus(422)
            ->assertJsonPath('status', 'F');
    }

    public function test_registration_information_hides_unpublished_and_missing_events(): void
    {
        $draft = Event::factory()->pendingApproval()->create();

        $this->api("/api/v1/events/{$draft->id}/registrations")->assertNotFound()->assertJsonPath('status', 'F');
        $this->api('/api/v1/events/999999/registrations')->assertNotFound()->assertJsonPath('status', 'F');
    }

    public function test_registration_history_returns_a_users_registrations_with_event_summary(): void
    {
        $student = User::factory()->create();
        $event = Event::factory()->published()->create(['title' => 'Career Workshop', 'start_at' => '2027-01-10 02:00:00', 'end_at' => '2027-01-10 05:00:00']);
        Registration::factory()->forEvent($event)->for($student)->create();
        Registration::factory()->create();

        $this->api("/api/v1/users/{$student->id}/registrations")
            ->assertOk()
            ->assertJson([
                'status' => 'S',
                'message' => 'Registration history retrieved successfully.',
                'data' => [
                    'userID' => $student->id,
                    'registrations' => [[
                        'eventID' => $event->id,
                        'status' => 'registered',
                        'event' => ['title' => 'Career Workshop', 'startAt' => '2027-01-10T02:00:00Z'],
                    ]],
                ],
            ])
            ->assertJsonCount(1, 'data.registrations');
    }

    public function test_registration_history_for_user_without_registrations_and_unknown_user(): void
    {
        $student = User::factory()->create();

        $this->api("/api/v1/users/{$student->id}/registrations")
            ->assertOk()
            ->assertJsonPath('message', 'This user has no registrations.')
            ->assertJsonPath('data.registrations', []);

        $this->api('/api/v1/users/999999/registrations')->assertNotFound()->assertJsonPath('status', 'F');
    }

    public function test_registration_apis_require_the_service_key(): void
    {
        $event = Event::factory()->published()->create();
        $student = User::factory()->create();

        $this->getJson("/api/v1/events/{$event->id}/registrations")->assertUnauthorized()->assertJsonPath('status', 'F');
        $this->withHeaders(['X-API-KEY' => 'wrong'])->getJson("/api/v1/users/{$student->id}/registrations")->assertUnauthorized();
    }
}
