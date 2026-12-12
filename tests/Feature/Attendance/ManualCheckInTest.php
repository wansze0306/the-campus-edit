<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Manual check-in workflow over HTTP: review page, confirmation through
 * the Strategy pattern, server-side rejection rules and access control.
 */

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Attendance\Concerns\FakesRegistrationApi;
use Tests\TestCase;

class ManualCheckInTest extends TestCase
{
    use FakesRegistrationApi;
    use RefreshDatabase;

    private Organisation $organisation;

    private Event $event;

    private Registration $registration;

    private User $organiser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-18 01:30:00 UTC');
        $this->organisation = Organisation::factory()->create();
        $this->event = Event::factory()->published()->forOrganisation($this->organisation)->create([
            'start_at' => '2026-12-18 02:00:00',
            'end_at' => '2026-12-18 05:00:00',
        ]);
        $student = User::factory()->create(['name' => 'Nur Aisyah Rahman']);
        $this->registration = Registration::factory()->forEvent($this->event)->create(['user_id' => $student->id]);
        $this->organiser = User::factory()->clubRepresentative()->create(['organisation_id' => $this->organisation->id]);
        $this->fakeRegistrationApi();
    }

    private function reviewUrl(?int $registrationId = null): string
    {
        return route('manage.events.attendance.check-in.create', [$this->event, $registrationId ?? $this->registration->id]);
    }

    private function checkIn(?User $as = null, ?int $registrationId = null, ?Event $event = null)
    {
        return $this->actingAs($as ?? $this->organiser)->post(
            route('manage.events.attendance.check-in.store', $event ?? $this->event),
            ['registration_id' => $registrationId ?? $this->registration->id]
        );
    }

    public function test_review_page_shows_participant_event_and_eligibility(): void
    {
        $this->actingAs($this->organiser)->get($this->reviewUrl())
            ->assertOk()
            ->assertSee('Nur Aisyah Rahman')
            ->assertSee($this->registration->registration_code)
            ->assertSee($this->event->title)
            ->assertSee('Ready to check in')
            ->assertSee('MANUAL CHECK-IN')
            ->assertSee('name="_token"', false);
    }

    public function test_review_page_for_a_registration_of_another_event_is_not_found(): void
    {
        $other = Registration::factory()->forEvent(Event::factory()->published()->create())->create();

        $this->actingAs($this->organiser)->get($this->reviewUrl($other->id))->assertNotFound();
    }

    public function test_review_page_explains_why_a_cancelled_registration_cannot_check_in(): void
    {
        $this->registration->forceFill(['status' => Registration::STATUS_CANCELLED, 'active_marker' => null, 'cancelled_at' => now()])->save();

        $this->actingAs($this->organiser)->get($this->reviewUrl())
            ->assertOk()
            ->assertSee('Cannot check in')
            ->assertSee('This registration has been cancelled')
            ->assertDontSee('MANUAL CHECK-IN');
    }

    public function test_manual_check_in_succeeds_through_the_strategy(): void
    {
        $this->checkIn()
            ->assertRedirect(route('manage.events.attendance.index', $this->event))
            ->assertSessionHas('status', 'Nur Aisyah Rahman ('.$this->registration->registration_code.') checked in at 9:30 AM MYT.');

        $attendance = Attendance::sole();
        $this->assertSame(Attendance::METHOD_MANUAL, $attendance->method);
        $this->assertSame($this->registration->id, $attendance->registration_id);
        $this->assertSame($this->organiser->id, $attendance->checked_in_by);
        $this->assertSame('2026-12-18 01:30:00', DB::table('attendances')->value('checked_in_at'));
        $this->assertNoApiCallInsideTransaction();
    }

    public function test_success_result_is_shown_on_the_dashboard(): void
    {
        $this->followingRedirects()->actingAs($this->organiser)
            ->post(route('manage.events.attendance.check-in.store', $this->event), ['registration_id' => $this->registration->id])
            ->assertOk()
            ->assertSee('checked in at 9:30 AM MYT.')
            ->assertSee('Checked in');
    }

    public function test_duplicate_check_in_is_rejected(): void
    {
        $this->checkIn()->assertSessionHas('status');

        $this->checkIn()->assertSessionHas('error', 'This participant has already checked in.');
        $this->assertSame(1, Attendance::count());
    }

    public function test_unregistered_participant_is_rejected(): void
    {
        $other = Registration::factory()->forEvent(Event::factory()->published()->create())->create();

        $this->checkIn(registrationId: $other->id)->assertSessionHas('error', 'This person is not registered for this event.');
        $this->assertSame(0, Attendance::count());
    }

    public function test_cancelled_registration_is_rejected(): void
    {
        $this->registration->forceFill(['status' => Registration::STATUS_CANCELLED, 'active_marker' => null, 'cancelled_at' => now()])->save();

        $this->checkIn()->assertSessionHas('error');
        $this->assertSame(0, Attendance::count());
    }

    public function test_unpublished_event_is_rejected(): void
    {
        $draft = Event::factory()->forOrganisation($this->organisation)->create([
            'start_at' => '2026-12-18 02:00:00',
            'end_at' => '2026-12-18 05:00:00',
        ]);
        $registration = Registration::factory()->forEvent($draft)->create();

        $this->checkIn(registrationId: $registration->id, event: $draft)
            ->assertSessionHas('error', 'Check-in is only available for published events.');
        $this->assertSame(0, Attendance::count());
    }

    public function test_check_in_before_the_window_opens_is_rejected(): void
    {
        $this->travelTo('2026-12-18 00:59:00 UTC');

        $this->checkIn()->assertSessionHas('error', 'Check-in opens at 18 Dec 2026, 9:00 AM (Malaysia Time (MYT, UTC+8)).');
        $this->assertSame(0, Attendance::count());
    }

    public function test_check_in_after_the_event_ends_is_rejected(): void
    {
        $this->travelTo('2026-12-18 05:00:00 UTC');

        $this->checkIn()->assertSessionHas('error', 'Check-in has closed because the event has ended.');
        $this->assertSame(0, Attendance::count());
    }

    public function test_registration_id_is_required(): void
    {
        $this->actingAs($this->organiser)
            ->post(route('manage.events.attendance.check-in.store', $this->event), [])
            ->assertSessionHasErrors(['registration_id' => 'Please choose a participant to check in.']);
    }

    public function test_registration_api_failure_is_reported_without_recording(): void
    {
        $this->registrationApiDown = true;

        $this->checkIn()->assertSessionHas('error');
        $this->assertSame(0, Attendance::count());

        $this->actingAs($this->organiser)->get($this->reviewUrl())
            ->assertOk()
            ->assertSee('The registration service is temporarily unavailable')
            ->assertDontSee('MANUAL CHECK-IN');
    }

    public function test_students_cannot_check_anyone_in_including_themselves(): void
    {
        $student = $this->registration->user;

        $this->actingAs($student)->get($this->reviewUrl())->assertForbidden();
        $this->checkIn(as: $student)->assertForbidden();
        $this->assertSame(0, Attendance::count());
    }

    public function test_other_organisation_cannot_check_in(): void
    {
        $outsider = User::factory()->clubRepresentative()->create(['organisation_id' => Organisation::factory()->create()->id]);

        $this->actingAs($outsider)->get($this->reviewUrl())->assertNotFound();
        $this->checkIn(as: $outsider)->assertNotFound();
        $this->assertSame(0, Attendance::count());
        $this->assertSame([], $this->registrationApiCalls);
    }

    public function test_administrator_can_check_in_for_any_event(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->checkIn(as: $admin)->assertSessionHas('status');
        $this->assertSame($admin->id, Attendance::sole()->checked_in_by);
    }
}
