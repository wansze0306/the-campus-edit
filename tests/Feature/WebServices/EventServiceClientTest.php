<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Consumer tests for EventServiceClient and for Module 1's consumption of
 * the User Information API (OrganiserVerifier). Http::fake() stands in for
 * the API server, and stray requests are blocked.
 */

namespace Tests\Feature\WebServices;

use App\Models\Organisation;
use App\Services\Api\EventServiceClient;
use App\Services\EventManagement\OrganiserVerifier;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EventServiceClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.campus_api.base_url' => 'http://campus-api.test',
            'services.campus_api.key' => 'consumer-key',
        ]);
        Http::preventStrayRequests();
    }

    private function envelope(string $status, mixed $data, string $message = 'OK'): array
    {
        return ['status' => $status, 'timestamp' => now()->toIso8601String(), 'requestID' => 'R-1', 'message' => $message, 'data' => $data];
    }

    public function test_get_event_sends_an_authenticated_request_and_parses_success(): void
    {
        Http::fake(['campus-api.test/api/v1/events/7*' => Http::response($this->envelope('S', ['eventID' => 7, 'isOpenForRegistration' => true]))]);

        $result = app(EventServiceClient::class)->getEvent(7);

        $this->assertTrue($result->isSuccess());
        $this->assertSame(7, $result->data['eventID']);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && str_starts_with($request->url(), 'http://campus-api.test/api/v1/events/7')
            && $request->hasHeader('X-API-KEY', 'consumer-key')
            && $request->hasHeader('X-Request-ID')
            && filled($request['requestID'])
            && filled($request['timestamp']));
    }

    public function test_list_events_passes_filters(): void
    {
        Http::fake(['campus-api.test/api/v1/events*' => Http::response($this->envelope('S', ['events' => [], 'pagination' => ['total' => 0]]))]);

        app(EventServiceClient::class)->listEvents(['category' => 'workshop', 'upcoming' => true, 'perPage' => 5]);

        Http::assertSent(fn (Request $request) => $request['category'] === 'workshop'
            && (string) $request['upcoming'] === '1'
            && (string) $request['perPage'] === '5');
    }

    public function test_fail_and_error_results_are_reported(): void
    {
        Http::fake([
            'campus-api.test/api/v1/events/404*' => Http::response($this->envelope('F', null, 'Event 404 was not found.'), 404),
            'campus-api.test/api/v1/events/500*' => Http::response('<html>Server Error</html>', 500),
        ]);

        $client = app(EventServiceClient::class);

        $notFound = $client->getEvent(404);
        $this->assertTrue($notFound->isFail());
        $this->assertSame('Event 404 was not found.', $notFound->message);

        $broken = $client->getEvent(500);
        $this->assertTrue($broken->isError());
        $this->assertFalse($client->isOpenForRegistration(404));
    }

    public function test_connection_failure_becomes_an_error_result(): void
    {
        Http::fake(['campus-api.test/*' => Http::failedConnection()]);

        $result = app(EventServiceClient::class)->getEvent(1);

        $this->assertTrue($result->isError());
        $this->assertSame('The requested service is currently unavailable.', $result->message);
    }

    public function test_is_open_for_registration_uses_the_api_flag(): void
    {
        Http::fake([
            'campus-api.test/api/v1/events/1*' => Http::response($this->envelope('S', ['eventID' => 1, 'isOpenForRegistration' => true])),
            'campus-api.test/api/v1/events/2*' => Http::response($this->envelope('S', ['eventID' => 2, 'isOpenForRegistration' => false])),
        ]);

        $client = app(EventServiceClient::class);

        $this->assertTrue($client->isOpenForRegistration(1));
        $this->assertFalse($client->isOpenForRegistration(2));
    }

    public function test_organiser_verifier_consumes_the_user_information_api(): void
    {
        Http::fake([
            'campus-api.test/api/v1/users/1*' => Http::response($this->envelope('S', ['userID' => 1, 'role' => 'club_representative'])),
            'campus-api.test/api/v1/users/2*' => Http::response($this->envelope('S', ['userID' => 2, 'role' => 'student'])),
            'campus-api.test/api/v1/users/3*' => Http::response($this->envelope('F', null, 'User 3 was not found.'), 404),
            'campus-api.test/api/v1/users/4*' => Http::response($this->envelope('S', ['userID' => 4, 'role' => 'external_organisation'])),
        ]);

        $verifier = app(OrganiserVerifier::class);
        $club = new Organisation(['type' => Organisation::TYPE_CLUB]);

        $this->assertNull($verifier->verifySubmitter(1));
        $this->assertNotNull($verifier->verifySubmitter(2));
        $this->assertSame('The User Information service could not find this user account.', $verifier->verifySubmitter(3));

        $this->assertNull($verifier->verifyMember(1, $club));
        $this->assertNotNull($verifier->verifyMember(4, $club), 'An external organisation user cannot join a club.');

        Http::assertSentCount(5);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/api/v1/users/1') && $request->hasHeader('X-API-KEY', 'consumer-key'));
    }
}
