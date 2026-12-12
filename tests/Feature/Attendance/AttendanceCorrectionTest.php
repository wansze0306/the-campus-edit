<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Attendance correction: authorised void with a reason, history kept,
 * re-check-in afterwards, window rule and access control.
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

class AttendanceCorrectionTest extends TestCase
{
    use FakesRegistrationApi;
    use RefreshDatabase;

    private Organisation $organisation;

    private Event $event;

    private Registration $registration;

    private Attendance $attendance;

    private User $organiser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-18 02:30:00 UTC');
        $this->organisation = Organisation::factory()->create();
        $this->event = Event::factory()->published()->forOrganisation($this->organisation)->create([
            'start_at' => '2026-12-18 02:00:00',
            'end_at' => '2026-12-18 05:00:00',
        ]);
        $this->registration = Registration::factory()->forEvent($this->event)->create();
        $this->attendance = Attendance::factory()->forRegistration($this->registration)->create(['checked_in_at' => '2026-12-18 02:10:00']);
        $this->organiser = User::factory()->clubRepresentative()->create(['organisation_id' => $this->organisation->id]);
        $this->fakeRegistrationApi();
    }

    private function correctUrl(?Attendance $attendance = null, ?Event $event = null): string
    {
        return route('manage.events.attendance.correct.update', [$event ?? $this->event, $attendance ?? $this->attendance]);
    }

    private function correct(string $reason = 'Wrong participant selected.', ?User $as = null)
    {
        return $this->actingAs($as ?? $this->organiser)->post($this->correctUrl(), ['void_reason' => $reason]);
    }

    public function test_records_page_lists_check_ins_with_a_correct_action(): void
    {
        $this->actingAs($this->organiser)->get(route('manage.events.attendance.records', $this->event))
            ->assertOk()
            ->assertSee($this->registration->registration_code)
            ->assertSee('18 Dec 2026, 10:10 AM')
            ->assertSee(route('manage.events.attendance.correct.edit', [$this->event, $this->attendance]));
    }

    public function test_correction_form_requires_a_reason(): void
    {
        $this->actingAs($this->organiser)->get(route('manage.events.attendance.correct.edit', [$this->event, $this->attendance]))
            ->assertOk()
            ->assertSee('Undo this check-in')
            ->assertSee('name="void_reason"', false);
    }

    public function test_authorised_correction_voids_the_record_and_keeps_history(): void
    {
        $this->correct()
            ->assertRedirect(route('manage.events.attendance.records', $this->event))
            ->assertSessionHas('status', 'The check-in was corrected. The participant can now be checked in again.');

        $this->assertSame(1, Attendance::count());
        $row = DB::table('attendances')->find($this->attendance->id);
        $this->assertNull($row->active_marker);
        $this->assertSame('2026-12-18 02:30:00', $row->voided_at);
        $this->assertSame($this->organiser->id, (int) $row->voided_by);
        $this->assertSame('Wrong participant selected.', $row->void_reason);
        $this->assertSame('2026-12-18 02:10:00', $row->checked_in_at);

        $this->actingAs($this->organiser)->get(route('manage.events.attendance.records', $this->event))
            ->assertSee('Corrected')
            ->assertSee('Reason: Wrong participant selected.');
    }

    public function test_reason_is_validated(): void
    {
        $this->correct('')->assertSessionHasErrors(['void_reason' => 'Please give a reason for the correction.']);
        $this->correct('oops')->assertSessionHasErrors(['void_reason' => 'The reason must be at least 5 characters.']);
        $this->correct(str_repeat('x', 256))->assertSessionHasErrors('void_reason');

        $this->assertTrue($this->attendance->fresh()->isCurrent());
    }

    public function test_participant_can_check_in_again_after_correction(): void
    {
        $this->correct()->assertSessionHas('status');

        $this->actingAs($this->organiser)
            ->post(route('manage.events.attendance.check-in.store', $this->event), ['registration_id' => $this->registration->id])
            ->assertSessionHas('status');

        $this->assertSame(2, Attendance::where('registration_id', $this->registration->id)->count());
        $this->assertSame(1, Attendance::current()->where('registration_id', $this->registration->id)->count());
        $this->assertFalse($this->attendance->fresh()->isCurrent());
    }

    public function test_already_corrected_check_in_cannot_be_corrected_again(): void
    {
        $this->correct()->assertSessionHas('status');

        $this->correct('Second attempt here.')->assertSessionHas('error', 'This check-in has already been corrected.');
        $this->assertSame('Wrong participant selected.', $this->attendance->fresh()->void_reason);
    }

    public function test_correction_outside_the_check_in_window_is_refused(): void
    {
        $this->travelTo('2026-12-18 05:00:00 UTC');

        $this->correct()->assertSessionHas('error');
        $this->assertTrue($this->attendance->fresh()->isCurrent());
    }

    public function test_administrator_can_correct(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->correct(as: $admin)->assertSessionHas('status');
        $this->assertSame($admin->id, $this->attendance->fresh()->voided_by);
    }

    public function test_students_cannot_correct(): void
    {
        $this->correct(as: $this->registration->user)->assertForbidden();
        $this->assertTrue($this->attendance->fresh()->isCurrent());
    }

    public function test_other_organisation_cannot_correct(): void
    {
        $outsider = User::factory()->clubRepresentative()->create(['organisation_id' => Organisation::factory()->create()->id]);

        $this->actingAs($outsider)->get(route('manage.events.attendance.correct.edit', [$this->event, $this->attendance]))->assertNotFound();
        $this->correct(as: $outsider)->assertNotFound();
        $this->assertTrue($this->attendance->fresh()->isCurrent());
    }

    public function test_attendance_of_another_event_cannot_be_reached_through_this_event(): void
    {
        $ownSecondEvent = Event::factory()->published()->forOrganisation($this->organisation)->create();
        $foreign = Attendance::factory()->forRegistration(
            Registration::factory()->forEvent(Event::factory()->published()->create())->create()
        )->create();

        $this->actingAs($this->organiser)
            ->post($this->correctUrl($foreign), ['void_reason' => 'Trying another event.'])
            ->assertNotFound();
        $this->actingAs($this->organiser)
            ->post($this->correctUrl(event: $ownSecondEvent), ['void_reason' => 'Mismatched event id.'])
            ->assertNotFound();

        $this->assertTrue($foreign->fresh()->isCurrent());
        $this->assertTrue($this->attendance->fresh()->isCurrent());
    }
}
