<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Provider tests for the Event Information API (IFA envelope, filters,
 * visibility rules, authentication and request identifier).
 */

namespace Tests\Feature\WebServices;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Organisation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class EventInformationApiTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-service-key';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.campus_api.key' => self::KEY]);
    }

    private function api(string $uri): TestResponse
    {
        return $this->withHeaders(['X-API-KEY' => self::KEY])->getJson($uri);
    }

    public function test_show_returns_a_published_event_in_the_ifa_envelope(): void
    {
        $club = Organisation::factory()->create(['name' => 'Computing Club']);
        $event = Event::factory()->forOrganisation($club)->published()->create(['title' => 'AI Seminar', 'capacity' => 120]);

        $this->api("/api/v1/events/{$event->id}?requestID=EVT-001")
            ->assertOk()
            ->assertJsonStructure([
                'status', 'timestamp', 'requestID', 'message',
                'data' => [
                    'eventID', 'title', 'description', 'status', 'statusLabel', 'isOpenForRegistration',
                    'category' => ['categoryID', 'name', 'slug'],
                    'venue' => ['venueID', 'name', 'location', 'capacity'],
                    'organisation' => ['organisationID', 'name', 'type'],
                    'organiserName', 'createdByUserID', 'capacity', 'startAt', 'endAt',
                    'registrationDeadline', 'bannerUrl', 'publishedAt', 'cancelledAt', 'updatedAt',
                ],
            ])
            ->assertJson([
                'status' => 'S',
                'requestID' => 'EVT-001',
                'message' => 'Event information retrieved successfully.',
                'data' => [
                    'eventID' => $event->id,
                    'title' => 'AI Seminar',
                    'status' => 'published',
                    'isOpenForRegistration' => true,
                    'capacity' => 120,
                    'organisation' => ['name' => 'Computing Club', 'type' => 'club'],
                    'organiserName' => 'Computing Club',
                ],
            ]);
    }

    public function test_internal_events_have_no_organisation(): void
    {
        $event = Event::factory()->internal()->published()->create();

        $this->api("/api/v1/events/{$event->id}?requestID=EVT-002")
            ->assertOk()
            ->assertJsonPath('data.organisation', null)
            ->assertJsonPath('data.organiserName', 'TAR UMT');
    }

    public function test_cancelled_events_are_visible_but_closed_for_registration(): void
    {
        $event = Event::factory()->cancelled()->create();

        $this->api("/api/v1/events/{$event->id}?requestID=EVT-003")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.isOpenForRegistration', false);
    }

    public function test_unpublished_events_are_never_exposed(): void
    {
        foreach (['draft', 'pending_approval', 'rejected'] as $status) {
            $event = Event::factory()->create(['status' => $status]);

            $this->api("/api/v1/events/{$event->id}?requestID=EVT-004")
                ->assertNotFound()
                ->assertJson(['status' => 'F', 'message' => "Event {$event->id} was not found.", 'data' => null]);
        }

        $this->api('/api/v1/events/99999?requestID=EVT-005')->assertNotFound()->assertJsonPath('status', 'F');
    }

    public function test_index_lists_published_events_with_pagination(): void
    {
        Event::factory()->count(3)->published()->create();
        Event::factory()->create(['title' => 'Hidden Draft']);
        Event::factory()->cancelled()->create(['title' => 'Cancelled One']);

        $response = $this->api('/api/v1/events?requestID=EVT-010&perPage=2')
            ->assertOk()
            ->assertJsonPath('status', 'S')
            ->assertJsonPath('data.pagination.total', 3)
            ->assertJsonPath('data.pagination.perPage', 2)
            ->assertJsonPath('data.pagination.lastPage', 2)
            ->assertJsonCount(2, 'data.events');

        $this->assertNotContains('Hidden Draft', array_column($response->json('data.events'), 'title'));

        $this->api('/api/v1/events?requestID=EVT-011&status=cancelled')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.events.0.title', 'Cancelled One');
    }

    public function test_index_filters_by_category_organisation_and_date(): void
    {
        $workshop = EventCategory::factory()->create(['name' => 'Workshop']);
        $club = Organisation::factory()->create();
        $start = now()->addDays(20);
        Event::factory()->published()->forOrganisation($club)->create([
            'event_category_id' => $workshop->id, 'title' => 'Match', 'start_at' => $start, 'end_at' => $start->copy()->addHour(),
        ]);
        // Fixed date outside the from/to window below (added by Module 3: the random factory date made this test flaky).
        $otherStart = now()->addDays(35);
        Event::factory()->published()->create(['title' => 'Other Category', 'start_at' => $otherStart, 'end_at' => $otherStart->copy()->addHour()]);

        $this->api('/api/v1/events?requestID=EVT-020&category=workshop')
            ->assertOk()->assertJsonPath('data.pagination.total', 1)->assertJsonPath('data.events.0.title', 'Match');

        $this->api("/api/v1/events?requestID=EVT-021&organisationID={$club->id}")
            ->assertOk()->assertJsonPath('data.pagination.total', 1);

        $from = $start->copy()->subDay()->toDateString();
        $to = $start->copy()->addDay()->toDateString();
        $this->api("/api/v1/events?requestID=EVT-022&from={$from}&to={$to}&upcoming=1")
            ->assertOk()->assertJsonPath('data.events.0.title', 'Match');
    }

    public function test_empty_result_is_still_a_success(): void
    {
        $this->api('/api/v1/events?requestID=EVT-030')
            ->assertOk()
            ->assertJson(['status' => 'S', 'message' => 'No events match the request.', 'data' => ['events' => [], 'pagination' => ['total' => 0]]]);
    }

    public function test_invalid_parameters_return_fail_422(): void
    {
        $this->api('/api/v1/events?requestID=EVT-040&status=draft&perPage=500&to=2026-01-01&from=2027-01-01')
            ->assertStatus(422)
            ->assertJsonPath('status', 'F')
            ->assertJsonPath('message', 'The request parameters are invalid.')
            ->assertJsonValidationErrors(['status', 'perPage', 'to'], 'data.errors');

        $this->api('/api/v1/events/abc?requestID=EVT-041')->assertNotFound()->assertJsonPath('status', 'F');
    }

    public function test_api_key_and_request_identifier_are_required(): void
    {
        $event = Event::factory()->published()->create();

        $this->getJson("/api/v1/events/{$event->id}?requestID=EVT-050")
            ->assertUnauthorized()->assertJsonPath('status', 'F');

        $this->withHeaders(['X-API-KEY' => 'wrong'])->getJson('/api/v1/events?requestID=EVT-051')
            ->assertUnauthorized()->assertJsonPath('status', 'F');

        $this->api("/api/v1/events/{$event->id}")
            ->assertStatus(400)->assertJsonPath('status', 'F')->assertJsonPath('requestID', null);

        $this->api("/api/v1/events/{$event->id}?timestamp=".urlencode(now()->toIso8601String()))
            ->assertOk()->assertJsonPath('status', 'S')->assertJsonPath('requestID', null);
    }

    public function test_request_id_header_is_echoed(): void
    {
        $event = Event::factory()->published()->create();

        $this->withHeaders(['X-API-KEY' => self::KEY, 'X-Request-ID' => 'HEADER-123'])
            ->getJson("/api/v1/events/{$event->id}")
            ->assertOk()
            ->assertJsonPath('requestID', 'HEADER-123');
    }
}
