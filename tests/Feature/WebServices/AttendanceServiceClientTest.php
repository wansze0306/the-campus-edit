<?php

/**
 * Module: Attendance Management (Module 3) / Event Management (Module 1)
 * Author: Lee Wen Bin
 *
 * Consumer tests: AttendanceServiceClient sends real HTTP (Laravel Http)
 * with the shared API key and request identifier, and Module 1's organiser
 * event detail page displays the Attendance Information API summary without
 * querying Module 3 models directly.
 */

namespace Tests\Feature\WebServices;

use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use App\Services\Api\AttendanceServiceClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AttendanceServiceClientTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.campus_api.base_url' => 'http://campus-api.test',
            'services.campus_api.key' => 'consumer-key',
        ]);
    }

    private function envelope(string $status, mixed $data, string $message = 'OK'): array
    {
        return [
            'status' => $status,
            'timestamp' => now()->toIso8601String(),
            'requestID' => 'R-ATT',
            'message' => $message,
            'data' => $data,
        ];
    }

    public function test_client_sends_an_authenticated_http_request_and_parses_success(): void
    {
        Http::fake(function (Request $request) {
            if (! str_contains($request->url(), '/api/v1/events/17/attendance')) {
                return;
            }

            return Http::response($this->envelope('S', [
                'summary' => [
                    'registeredCount' => 17,
                    'checkedInCount' => 5,
                    'remainingCount' => 12,
                    'attendanceRate' => 29.4,
                ],
            ]));
        });

        $result = app(AttendanceServiceClient::class)->getEventAttendance(17, ['perPage' => 1]);

        $this->assertTrue($result->isSuccess());
        $this->assertSame(17, $result->data['summary']['registeredCount']);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && str_contains($request->url(), '/api/v1/events/17/attendance')
            && $request->hasHeader('X-API-KEY', 'consumer-key')
            && $request->hasHeader('X-Request-ID')
            && $request['perPage'] == 1
            && $request['requestID'] !== null);
    }

    public function test_organiser_event_detail_displays_api_summary_without_hardcoded_or_local_counts(): void
    {
        $organisation = Organisation::factory()->create();
        $event = Event::factory()->published()->forOrganisation($organisation)->create(['title' => 'API Summary Event']);
        $organiser = User::factory()->clubRepresentative()->create(['organisation_id' => $organisation->id]);

        $this->stubAttendanceInformationApi([
            'registeredCount' => 41,
            'checkedInCount' => 13,
            'remainingCount' => 28,
            'attendanceRate' => 31.7,
        ]);

        $queries = 0;
        DB::listen(function ($query) use (&$queries) {
            if (str_contains(strtolower($query->sql), 'attendances')) {
                $queries++;
            }
        });

        $this->actingAs($organiser)->get(route('manage.events.show', $event))
            ->assertOk()
            ->assertSee('Attendance summary')
            ->assertSee('Registered participants')
            ->assertSee('41')
            ->assertSee('13')
            ->assertSee('28')
            ->assertSee('31.7%')
            ->assertSee('MANAGE ATTENDANCE')
            ->assertDontSee('OPEN ATTENDANCE')
            ->assertDontSee(config('services.campus_api.key'));

        $this->assertSame(0, $queries, 'Module 1 must not query the attendances table.');
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/api/v1/events/'.$event->id.'/attendance'));
    }

    public function test_api_unavailable_state_is_shown_gracefully(): void
    {
        $organisation = Organisation::factory()->create();
        $event = Event::factory()->published()->forOrganisation($organisation)->create();
        $organiser = User::factory()->clubRepresentative()->create(['organisation_id' => $organisation->id]);

        $this->stubAttendanceInformationApi(status: 'E', httpStatus: 503);

        $this->actingAs($organiser)->get(route('manage.events.show', $event))
            ->assertOk()
            ->assertSee('Unavailable.')
            ->assertSee('MANAGE ATTENDANCE')
            ->assertDontSee('>Registered participants</span>', false);
    }

    public function test_guests_and_students_do_not_see_the_attendance_summary(): void
    {
        $event = Event::factory()->published()->create();

        $this->stubAttendanceInformationApi([
            'registeredCount' => 99,
            'checkedInCount' => 99,
            'remainingCount' => 0,
            'attendanceRate' => 100.0,
        ]);

        $this->get(route('manage.events.show', $event))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('manage.events.show', $event))->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_other_organisation_does_not_trigger_the_attendance_api(): void
    {
        $event = Event::factory()->published()->forOrganisation(Organisation::factory()->create())->create();
        $outsider = User::factory()->clubRepresentative()->create([
            'organisation_id' => Organisation::factory()->create()->id,
        ]);

        $this->stubAttendanceInformationApi([
            'registeredCount' => 7,
            'checkedInCount' => 1,
            'remainingCount' => 6,
            'attendanceRate' => 14.3,
        ]);

        $this->actingAs($outsider)->get(route('manage.events.show', $event))->assertNotFound();
        Http::assertNothingSent();
    }
}
