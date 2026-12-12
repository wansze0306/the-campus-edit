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
use App\Services\Api\ApiResult;
use App\Services\Api\UserServiceClient;
use App\Services\EventRegistration\ParticipantCsvExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\EventManagement\Concerns\BuildsEvents;
use Tests\TestCase;

class ParticipantExportTest extends TestCase
{
    use BuildsEvents;
    use RefreshDatabase;

    private Organisation $organisation;

    private Event $event;

    private Registration $active;

    private Registration $cancelled;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-11 10:00:00 UTC');
        $this->organisation = Organisation::factory()->create();
        $this->event = Event::factory()->published()->forOrganisation($this->organisation)->create([
            'title' => 'Export Demo Event',
            'capacity' => 80,
        ]);

        $this->active = Registration::factory()
            ->forEvent($this->event)
            ->for(User::factory()->create(['name' => 'Active Alice']))
            ->create(['registration_code' => 'TCE-ACTIVE-0001']);

        $this->cancelled = Registration::factory()
            ->forEvent($this->event)
            ->for(User::factory()->create(['name' => 'Cancelled Carl']))
            ->cancelled()
            ->create(['registration_code' => 'TCE-CANCEL-0002']);

        // Extra rows so pagination would truncate a page-sized list (PER_PAGE = 25).
        Registration::factory()->count(30)->forEvent($this->event)->create();

        $this->fakeUserInformationApi();
    }

    public function test_authorised_export_succeeds_with_expected_columns(): void
    {
        $csv = $this->actingAs($this->organiserOf($this->organisation))
            ->get(route('manage.events.participants.export', $this->event))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        foreach (['Event Name', 'Registration Reference', 'Participant Name', 'Registration Status', 'Registration Date (MYT)'] as $column) {
            $this->assertStringContainsString($column, $csv);
        }
        $this->assertStringContainsString('Export Demo Event', $csv);
        $this->assertStringContainsString('TCE-ACTIVE-0001', $csv);
        $this->assertStringContainsString('Active Alice', $csv);
        $this->assertStringContainsString('registered', $csv);
        $this->assertStringContainsString('TCE-CANCEL-0002', $csv);
        $this->assertStringContainsString('cancelled', $csv);

        $rows = array_values(array_filter(explode("\n", trim(preg_replace("/^\xEF\xBB\xBF/", '', $csv)))));
        // Header + 32 registrations (1 active + 1 cancelled + 30 extras).
        $this->assertSame(33, count($rows));
    }

    public function test_export_respects_status_filter_and_is_not_paginated(): void
    {
        Registration::factory()->count(5)->forEvent($this->event)->cancelled()->create();

        $csv = $this->actingAs($this->organiserOf($this->organisation))
            ->get(route('manage.events.participants.export', [
                'event' => $this->event,
                'status' => 'cancelled',
            ]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('TCE-CANCEL-0002', $csv);
        $this->assertStringNotContainsString('TCE-ACTIVE-0001', $csv);
        $this->assertSame(6, substr_count($csv, ',cancelled,'));
    }

    public function test_guest_student_and_cross_organisation_exports_are_rejected(): void
    {
        $this->get(route('manage.events.participants.export', $this->event))->assertRedirect(route('login'));

        $student = $this->actingAs(User::factory()->create())
            ->get(route('manage.events.participants.export', $this->event));
        $this->assertContains($student->status(), [403, 404]);

        $this->actingAs($this->organiserOf(Organisation::factory()->create()))
            ->get(route('manage.events.participants.export', $this->event))
            ->assertNotFound();
    }

    public function test_csv_formula_injection_is_prevented(): void
    {
        $dangerous = User::factory()->create(['name' => '=CMD|"/c calc"!A0']);
        Registration::factory()->forEvent($this->event)->for($dangerous)->create([
            'registration_code' => '+INJECT-CODE',
        ]);

        $csv = $this->actingAs(User::factory()->administrator()->create())
            ->get(route('manage.events.participants.export', $this->event))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString("'+INJECT-CODE", $csv);
        $this->assertMatchesRegularExpression("/'=CMD\\|/", $csv);
    }

    public function test_invalid_event_id_is_rejected(): void
    {
        $this->actingAs(User::factory()->administrator()->create())
            ->get('/manage/events/999999/participants/export')
            ->assertNotFound();
    }

    public function test_api_name_lookup_failure_is_handled_safely(): void
    {
        $this->mock(UserServiceClient::class, function ($mock): void {
            $mock->shouldReceive('getUser')->andReturn(
                ApiResult::error('req-fail', 'The requested service is currently unavailable.')
            );
        });

        $csv = $this->actingAs($this->organiserOf($this->organisation))
            ->get(route('manage.events.participants.export', [
                'event' => $this->event,
                'status' => 'registered',
                'q' => 'TCE-ACTIVE-0001',
            ]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString(ParticipantCsvExporter::UNAVAILABLE_NAME, $csv);
        $this->assertStringNotContainsString('Active Alice', $csv);
    }

    public function test_participants_page_shows_export_and_statistics(): void
    {
        $this->actingAs($this->organiserOf($this->organisation))
            ->get(route('manage.events.participants', $this->event))
            ->assertOk()
            ->assertSee('EXPORT PARTICIPANTS')
            ->assertSee('Total registrations')
            ->assertSee('Active registrations')
            ->assertSee('Registration rate')
            ->assertSee('Available seats');
    }
}
