<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Organiser attendance dashboard: real summary figures, participant list
 * from the Registration Information API, names from the User Information
 * API (cached), pagination, search, MYT display, API failures and access.
 */

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Registration;
use App\Models\User;
use App\Services\Attendance\AttendanceSummary;
use App\Services\Attendance\ParticipantNames;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Attendance\Concerns\FakesRegistrationApi;
use Tests\TestCase;

class AttendanceDashboardTest extends TestCase
{
    use FakesRegistrationApi;
    use RefreshDatabase;

    private Organisation $organisation;

    private Event $event;

    private User $organiser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-18 01:30:00 UTC');
        $this->organisation = Organisation::factory()->create();
        $this->event = Event::factory()->published()->forOrganisation($this->organisation)->create([
            'title' => 'Campus Design Talk',
            'start_at' => '2026-12-18 02:00:00',
            'end_at' => '2026-12-18 05:00:00',
        ]);
        $this->organiser = User::factory()->clubRepresentative()->create(['organisation_id' => $this->organisation->id]);
        $this->fakeRegistrationApi();
    }

    private function dashboardUrl(array $query = []): string
    {
        return route('manage.events.attendance.index', [$this->event, ...$query]);
    }

    public function test_dashboard_shows_event_details_and_real_figures(): void
    {
        [$first, $second] = Registration::factory()->count(3)->forEvent($this->event)->create();
        Registration::factory()->forEvent($this->event)->cancelled()->create();
        Attendance::factory()->forRegistration($first)->create(['checked_in_at' => '2026-12-18 01:15:00']);
        Attendance::factory()->forRegistration($second)->voided()->create();

        $response = $this->actingAs($this->organiser)->get($this->dashboardUrl());

        $response->assertOk()
            ->assertSee('Campus Design Talk')
            ->assertSee($this->event->venue->name)
            ->assertSee('Friday, 18 Dec 2026 · 10:00 AM')
            ->assertSee('(MYT)')
            ->assertSee('Open now')
            ->assertSee('33.3%')
            ->assertSee('Manual check-ins')
            ->assertSee('QR check-ins')
            ->assertSee('QR scanner')
            ->assertSee('Records')
            ->assertSee('id="participant-list"', false)
            ->assertSee('>Participants</h2>', false)
            ->assertSee(route('manage.events.attendance.index', $this->event).'#participant-list', false)
            ->assertSee('js/attendance-nav.js', false)
            ->assertViewHas('summary', fn (AttendanceSummary $summary) => $summary->registered === 3
                && $summary->checkedIn === 1
                && $summary->remaining === 2
                && $summary->rate === 33.3
                && $summary->manualCount === 1
                && $summary->qrCount === 0);
        $this->assertStringContainsString('/api/v1/events/'.$this->event->id.'/registrations', $this->registrationApiCalls[0]['url']);
    }

    public function test_manual_check_in_tab_and_quick_link_target_the_participants_section(): void
    {
        Registration::factory()->forEvent($this->event)->create();

        $html = $this->actingAs($this->organiser)->get($this->dashboardUrl())
            ->assertOk()
            ->assertSee('data-attendance-tab="manual"', false)
            ->assertSee('REVIEW &amp; CHECK IN', false)
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/href="[^"]*\/manage\/events\/'.$this->event->id.'\/attendance#participant-list"/',
            $html
        );
        $this->assertStringContainsString('id="participant-list"', $html);
        $this->assertStringNotContainsString('<div id="participant-list"></div>', $html);
        $this->assertStringContainsString('class="attendance-table-scroll"', $html);
        $this->assertStringContainsString('aria-label="Participant list"', $html);
        $this->assertStringContainsString('REVIEW &amp; CHECK IN', $html);
    }

    public function test_check_in_time_is_shown_in_malaysia_time(): void
    {
        $registration = Registration::factory()->forEvent($this->event)->create();
        Attendance::factory()->forRegistration($registration)->create(['checked_in_at' => '2026-12-18 01:15:00']);

        $this->actingAs($this->organiser)->get($this->dashboardUrl())
            ->assertOk()
            ->assertSee('Checked in (MYT)')
            ->assertSee('18 Dec 2026, 9:15 AM')
            ->assertSee('Manual');
    }

    public function test_participant_names_come_from_the_user_api_without_other_personal_data(): void
    {
        $student = User::factory()->create(['name' => 'Nur Aisyah Rahman', 'email' => 'aisyah.private@example.test']);
        $registration = Registration::factory()->forEvent($this->event)->create(['user_id' => $student->id]);

        $this->actingAs($this->organiser)->get($this->dashboardUrl())
            ->assertOk()
            ->assertSee('Nur Aisyah Rahman')
            ->assertSee($registration->registration_code)
            ->assertSee('REVIEW &amp; CHECK IN', false)
            ->assertDontSee('aisyah.private@example.test');

        $this->assertNotEmpty(array_filter(
            array_column($this->registrationApiCalls, 'url'),
            fn (string $url) => parse_url($url, PHP_URL_PATH) === '/api/v1/users/'.$student->id
        ));
    }

    public function test_participant_names_are_cached_between_page_views(): void
    {
        $registration = Registration::factory()->forEvent($this->event)->create();

        $this->actingAs($this->organiser)->get($this->dashboardUrl())->assertOk();
        $userCalls = fn () => count(array_filter($this->registrationApiCalls, fn ($call) => str_contains($call['url'], '/api/v1/users/')));
        $this->assertSame(1, $userCalls());
        $this->assertTrue(Cache::has(ParticipantNames::cacheKey($registration->user_id)));

        $this->actingAs($this->organiser)->get($this->dashboardUrl())->assertOk();
        $this->assertSame(1, $userCalls());
    }

    public function test_participant_list_is_paginated_at_25(): void
    {
        Registration::factory()->count(27)->forEvent($this->event)->create();

        $this->actingAs($this->organiser)->get($this->dashboardUrl())
            ->assertOk()
            ->assertSee('Showing 1–25 of 27 participants')
            ->assertViewHas('participants', fn ($page) => $page->count() === 25 && $page->perPage() === 25);

        $this->actingAs($this->organiser)->get($this->dashboardUrl(['page' => 2]))
            ->assertOk()
            ->assertSee('Showing 26–27 of 27 participants')
            ->assertViewHas('participants', fn ($page) => $page->count() === 2);
    }

    public function test_search_by_participant_name_or_registration_reference(): void
    {
        $aisyah = User::factory()->create(['name' => 'Nur Aisyah Rahman']);
        $ben = User::factory()->create(['name' => 'Benjamin Lim']);
        $aisyahRegistration = Registration::factory()->forEvent($this->event)->create(['user_id' => $aisyah->id]);
        $benRegistration = Registration::factory()->forEvent($this->event)->create(['user_id' => $ben->id]);

        $this->actingAs($this->organiser)->get($this->dashboardUrl(['q' => 'aisyah']))
            ->assertOk()
            ->assertSee('Nur Aisyah Rahman')
            ->assertDontSee('Benjamin Lim')
            ->assertSee('Showing 1–1 of 1 participants');

        $this->actingAs($this->organiser)->get($this->dashboardUrl(['q' => substr($benRegistration->registration_code, -6)]))
            ->assertOk()
            ->assertSee('Benjamin Lim')
            ->assertDontSee($aisyahRegistration->registration_code);
    }

    public function test_attendance_and_status_filters(): void
    {
        $checkedIn = Registration::factory()->forEvent($this->event)->create();
        $waiting = Registration::factory()->forEvent($this->event)->create();
        $cancelled = Registration::factory()->forEvent($this->event)->cancelled()->create();
        Attendance::factory()->forRegistration($checkedIn)->create();

        $this->actingAs($this->organiser)->get($this->dashboardUrl(['attendance' => 'checked_in']))
            ->assertSee($checkedIn->registration_code)
            ->assertDontSee($waiting->registration_code);

        $this->actingAs($this->organiser)->get($this->dashboardUrl(['attendance' => 'not_checked_in']))
            ->assertSee($waiting->registration_code)
            ->assertDontSee($checkedIn->registration_code)
            ->assertDontSee($cancelled->registration_code);

        $this->actingAs($this->organiser)->get($this->dashboardUrl(['status' => 'cancelled']))
            ->assertSee($cancelled->registration_code)
            ->assertDontSee($waiting->registration_code);
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->actingAs($this->organiser)->get($this->dashboardUrl(['status' => 'deleted']))
            ->assertSessionHasErrors('status');
    }

    public function test_registration_api_failure_is_handled_gracefully(): void
    {
        $registration = Registration::factory()->forEvent($this->event)->create();
        Attendance::factory()->forRegistration($registration)->create();
        $this->registrationApiDown = true;

        $this->actingAs($this->organiser)->get($this->dashboardUrl())
            ->assertOk()
            ->assertSee('The registration service is temporarily unavailable')
            ->assertDontSee($registration->registration_code)
            ->assertViewHas('summary', fn (AttendanceSummary $summary) => $summary->registered === null && $summary->checkedIn === 1);
    }

    public function test_user_api_failure_shows_a_placeholder_and_is_not_cached(): void
    {
        $registration = Registration::factory()->forEvent($this->event)->create();
        $this->userApiDown = true;

        $this->actingAs($this->organiser)->get($this->dashboardUrl())
            ->assertOk()
            ->assertSee('Name unavailable')
            ->assertSee($registration->registration_code);

        $this->assertFalse(Cache::has(ParticipantNames::cacheKey($registration->user_id)));
    }

    public function test_unpublished_event_shows_a_notice_instead_of_participants(): void
    {
        $draft = Event::factory()->forOrganisation($this->organisation)->create();

        $this->actingAs($this->organiser)->get(route('manage.events.attendance.index', $draft))
            ->assertOk()
            ->assertSee('Not published')
            ->assertSee('Participants appear here once the event is published');
    }

    public function test_administrator_can_open_any_event(): void
    {
        $this->actingAs(User::factory()->administrator()->create())
            ->get($this->dashboardUrl())
            ->assertOk();
    }

    public function test_students_cannot_open_organiser_pages(): void
    {
        $this->actingAs(User::factory()->create())->get($this->dashboardUrl())->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('manage.events.attendance.records', $this->event))->assertForbidden();
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get($this->dashboardUrl())->assertRedirect(route('login'));
    }

    public function test_other_organisation_receives_not_found(): void
    {
        $outsider = User::factory()->clubRepresentative()->create(['organisation_id' => Organisation::factory()->create()->id]);

        $this->actingAs($outsider)->get($this->dashboardUrl())->assertNotFound();
        $this->actingAs($outsider)->get(route('manage.events.attendance.records', $this->event))->assertNotFound();
        $this->assertSame([], $this->registrationApiCalls);
    }

    public function test_inactive_organisation_receives_not_found(): void
    {
        $this->organisation->forceFill(['is_active' => false])->save();

        $this->actingAs($this->organiser)->get($this->dashboardUrl())->assertNotFound();
    }

    public function test_event_page_links_to_attendance_for_the_owner(): void
    {
        $this->actingAs($this->organiser)->get(route('manage.events.show', $this->event))
            ->assertOk()
            ->assertSee(route('manage.events.attendance.index', $this->event));
    }
}
