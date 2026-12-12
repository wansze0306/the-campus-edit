<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Student attendance experience: My Attendance page, registration
 * confirmation status, ownership, and MYT check-in times.
 */

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAttendanceExperienceTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    private User $student;

    private Registration $registration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-18 01:30:00 UTC');
        config(['attendance.qr_secret' => 'base64:'.base64_encode(str_repeat('k', 32))]);
        $this->event = Event::factory()->published()->create([
            'title' => 'Design Night',
            'start_at' => '2026-12-18 02:00:00',
            'end_at' => '2026-12-18 05:00:00',
        ]);
        $this->student = User::factory()->create();
        $this->registration = Registration::factory()->for($this->student)->forEvent($this->event)->create();
    }

    public function test_my_attendance_lists_only_the_students_own_records_with_status(): void
    {
        Attendance::factory()->forRegistration($this->registration)->create([
            'method' => Attendance::METHOD_QR,
            'checked_in_at' => '2026-12-18 01:20:00',
        ]);
        $other = Registration::factory()->forEvent($this->event)->create();
        Attendance::factory()->forRegistration($other)->create();

        $this->actingAs($this->student)->get(route('attendance.mine'))
            ->assertOk()
            ->assertSee('My Attendance')
            ->assertSee('Design Night')
            ->assertSee($this->registration->registration_code)
            ->assertSee('Checked in')
            ->assertSee('QR code')
            ->assertSee('18 Dec 2026, 9:20 AM')
            ->assertDontSee($other->registration_code);
    }

    public function test_not_checked_in_registration_shows_attendance_qr_link(): void
    {
        $this->actingAs($this->student)->get(route('attendance.mine'))
            ->assertOk()
            ->assertSee('Not checked in')
            ->assertSee(route('registrations.attendance-qr.show', $this->registration));

        $this->actingAs($this->student)->get(route('registrations.show', $this->registration))
            ->assertOk()
            ->assertSee('NOT CHECKED IN')
            ->assertSee('ATTENDANCE QR');
    }

    public function test_registration_confirmation_shows_check_in_details_in_malaysia_time(): void
    {
        Attendance::factory()->forRegistration($this->registration)->create([
            'method' => Attendance::METHOD_MANUAL,
            'checked_in_at' => '2026-12-18 01:45:00',
        ]);

        $this->actingAs($this->student)->get(route('registrations.show', $this->registration))
            ->assertOk()
            ->assertSee('CHECKED IN')
            ->assertSee('Manual')
            ->assertSee('18 Dec 2026, 9:45 AM')
            ->assertDontSee('ATTENDANCE QR');
    }

    public function test_another_student_cannot_open_my_attendance_of_someone_else_via_qr_route(): void
    {
        $outsider = User::factory()->create();

        $this->actingAs($outsider)->get(route('registrations.attendance-qr.show', $this->registration))->assertNotFound();
        $this->actingAs($outsider)->get(route('attendance.mine'))
            ->assertOk()
            ->assertDontSee($this->registration->registration_code);
    }

    public function test_guest_is_sent_to_sign_in_for_my_attendance(): void
    {
        $this->get(route('attendance.mine'))->assertRedirect(route('login'));
    }

    public function test_attendance_qr_page_shows_event_details_countdown_and_banner_slot(): void
    {
        $this->actingAs($this->student)->get(route('registrations.attendance-qr.show', $this->registration))
            ->assertOk()
            ->assertSee('Design Night')
            ->assertSee($this->event->venue->name)
            ->assertSee('(MYT)')
            ->assertSee('Expires in')
            ->assertSee('REFRESH CODE')
            ->assertSee('js/attendance-qr.js')
            ->assertSee('Not checked in');
    }
}
