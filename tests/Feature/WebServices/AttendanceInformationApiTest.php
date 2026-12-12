<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Provider tests for the Attendance Information API (IFA envelope, auth,
 * pagination, summary, voided exclusion, privacy). registeredCount is read
 * from the Registration Information API over real HTTP (forwarded in tests).
 */

namespace Tests\Feature\WebServices;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Attendance\Concerns\FakesRegistrationApi;
use Tests\TestCase;

class AttendanceInformationApiTest extends TestCase
{
    use FakesRegistrationApi;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-18 02:00:00 UTC');
        $this->fakeRegistrationApi();
    }

    private function api(string $uri): TestResponse
    {
        $headers = ['X-API-KEY' => self::SERVICE_KEY];

        if (! str_contains($uri, 'requestID=') && ! str_contains($uri, 'timestamp=')) {
            $headers['X-Request-ID'] = 'ATT-TEST';
        }

        return $this->withHeaders($headers)->getJson($uri);
    }

    public function test_successful_attendance_response_uses_the_ifa_envelope_and_registration_api_count(): void
    {
        $event = Event::factory()->published()->create(['title' => 'Campus Design Talk', 'capacity' => 40]);
        $active = Registration::factory()->count(3)->forEvent($event)->create();
        Registration::factory()->forEvent($event)->cancelled()->create();
        $checkedIn = Attendance::factory()->forRegistration($active[0])->create(['checked_in_at' => '2026-12-18 01:45:00']);
        Attendance::factory()->forRegistration($active[1])->create(['method' => Attendance::METHOD_QR, 'checked_in_at' => '2026-12-18 01:50:00']);
        Attendance::factory()->forRegistration($active[2])->voided()->create();

        $response = $this->api("/api/v1/events/{$event->id}/attendance?requestID=ATT-001")
            ->assertOk()
            ->assertJsonStructure([
                'status', 'timestamp', 'requestID', 'message',
                'data' => [
                    'event' => ['eventID', 'title', 'status', 'capacity'],
                    'summary' => ['registeredCount', 'checkedInCount', 'remainingCount', 'attendanceRate'],
                    'attendances' => [['attendanceID', 'registrationID', 'registrationCode', 'userID', 'attendanceMethod', 'checkedInAt', 'checkedInBy']],
                    'pagination' => ['currentPage', 'perPage', 'total', 'lastPage'],
                ],
            ])
            ->assertJson([
                'status' => 'S',
                'requestID' => 'ATT-001',
                'data' => [
                    'event' => ['eventID' => $event->id, 'title' => 'Campus Design Talk', 'capacity' => 40],
                    'summary' => [
                        'registeredCount' => 3,
                        'checkedInCount' => 2,
                        'remainingCount' => 1,
                        'attendanceRate' => 66.7,
                    ],
                    'pagination' => ['total' => 2, 'currentPage' => 1],
                ],
            ]);

        $this->assertSame('2026-12-18T01:50:00Z', $response->json('data.attendances.0.checkedInAt'));
        $this->assertSame(Attendance::METHOD_QR, $response->json('data.attendances.0.attendanceMethod'));
        $this->assertSame($checkedIn->id, $response->json('data.attendances.1.attendanceID'));
        $this->assertStringContainsString('/api/v1/events/'.$event->id.'/registrations', $this->registrationApiCalls[0]['url']);
        $this->assertNoApiCallInsideTransaction();
    }

    public function test_voided_records_are_excluded_from_the_active_list_and_count(): void
    {
        $event = Event::factory()->published()->create();
        $registration = Registration::factory()->forEvent($event)->create();
        Attendance::factory()->forRegistration($registration)->voided()->create();

        $this->api("/api/v1/events/{$event->id}/attendance")
            ->assertOk()
            ->assertJsonPath('data.summary.checkedInCount', 0)
            ->assertJsonPath('data.attendances', [])
            ->assertJsonPath('message', 'No attendance records match the request.');
    }

    public function test_pagination_is_validated_and_applied(): void
    {
        $event = Event::factory()->published()->create();
        $registrations = Registration::factory()->count(3)->forEvent($event)->create();
        foreach ($registrations as $registration) {
            Attendance::factory()->forRegistration($registration)->create();
        }

        $this->api("/api/v1/events/{$event->id}/attendance?perPage=2&page=2")
            ->assertOk()
            ->assertJsonCount(1, 'data.attendances')
            ->assertJsonPath('data.pagination', [
                'currentPage' => 2,
                'perPage' => 2,
                'total' => 3,
                'lastPage' => 2,
            ]);

        $this->api("/api/v1/events/{$event->id}/attendance?perPage=500")
            ->assertStatus(422)
            ->assertJsonPath('status', 'F');

        $this->api("/api/v1/events/{$event->id}/attendance?page=0")
            ->assertStatus(422)
            ->assertJsonPath('status', 'F');
    }

    public function test_unknown_and_unpublished_events_return_fail(): void
    {
        $draft = Event::factory()->create();

        $this->api("/api/v1/events/{$draft->id}/attendance")->assertNotFound()->assertJsonPath('status', 'F');
        $this->api('/api/v1/events/999999/attendance')->assertNotFound()->assertJsonPath('status', 'F');
    }

    public function test_api_key_and_request_identifier_are_required(): void
    {
        $event = Event::factory()->published()->create();

        $this->getJson("/api/v1/events/{$event->id}/attendance")
            ->assertUnauthorized()
            ->assertJsonPath('status', 'F');

        $this->withHeaders(['X-API-KEY' => 'wrong'])->getJson("/api/v1/events/{$event->id}/attendance?requestID=ATT-BAD")
            ->assertUnauthorized()
            ->assertJsonPath('status', 'F');

        $this->withHeaders(['X-API-KEY' => self::SERVICE_KEY])
            ->getJson("/api/v1/events/{$event->id}/attendance")
            ->assertStatus(400)
            ->assertJsonPath('status', 'F');
    }

    public function test_response_never_exposes_emails_passwords_or_qr_secrets(): void
    {
        $student = User::factory()->create([
            'name' => 'Private Student',
            'email' => 'private.student@example.test',
            'password' => 'SecretPass123',
        ]);
        $event = Event::factory()->published()->create();
        $registration = Registration::factory()->forEvent($event)->for($student)->create();
        Attendance::factory()->forRegistration($registration)->create();

        $content = $this->api("/api/v1/events/{$event->id}/attendance")->assertOk()->getContent();

        $this->assertStringNotContainsString('private.student@example.test', $content);
        $this->assertStringNotContainsString('Private Student', $content);
        $this->assertStringNotContainsString('SecretPass123', $content);
        $this->assertStringNotContainsString('nonce', strtolower($content));
        $this->assertStringNotContainsString('ATTENDANCE_QR_SECRET', $content);
        $this->assertStringNotContainsString('password', strtolower($content));
    }

    public function test_registration_service_failure_returns_an_error_envelope(): void
    {
        $event = Event::factory()->published()->create();
        $this->registrationApiDown = true;

        $this->api("/api/v1/events/{$event->id}/attendance")
            ->assertStatus(503)
            ->assertJsonPath('status', 'E')
            ->assertJsonPath('message', 'The Registration Information service is currently unavailable.');
    }
}
