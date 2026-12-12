<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Module 2 cancellation guard added for attendance: refuse cancel after
 * check-in, and revoke unused attendance QR tokens when cancellation
 * succeeds. Original Module 2 attribution on RegistrationService is kept.
 */

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\AttendanceQrToken;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\Attendance\AttendanceQrTokenService;
use App\Services\EventRegistration\RegistrationOutcome;
use App\Services\EventRegistration\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CancellationAttendanceGuardTest extends TestCase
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
            // Starts at 02:00 UTC so the 60-minute early window is already open at 01:30,
            // while cancellation is still allowed (event has not started yet).
            'start_at' => '2026-12-18 02:00:00',
            'end_at' => '2026-12-18 05:00:00',
        ]);
        $this->student = User::factory()->create();
        $this->registration = Registration::factory()->for($this->student)->forEvent($this->event)->create();
    }

    public function test_cancellation_is_refused_after_check_in(): void
    {
        Attendance::factory()->forRegistration($this->registration)->create();

        $outcome = app(RegistrationService::class)->cancel($this->registration, $this->student);

        $this->assertFalse($outcome->successful);
        $this->assertSame(RegistrationOutcome::ALREADY_CHECKED_IN, $outcome->reason);
        $this->assertTrue($this->registration->fresh()->isActive());
    }

    public function test_cancel_confirmation_page_is_blocked_after_check_in(): void
    {
        Attendance::factory()->forRegistration($this->registration)->create();

        $this->actingAs($this->student)
            ->get(route('registrations.cancel.confirm', $this->registration))
            ->assertRedirect(route('registrations.show', $this->registration))
            ->assertSessionHas('registration_error', 'This registration cannot be cancelled because you have already checked in.');

        $this->actingAs($this->student)
            ->post(route('registrations.cancel', $this->registration), ['confirm_cancellation' => '1'])
            ->assertRedirect(route('registrations.show', $this->registration))
            ->assertSessionHas('registration_error', 'This registration cannot be cancelled because you have already checked in.');

        $this->assertTrue($this->registration->fresh()->isActive());
    }

    public function test_successful_cancellation_revokes_unused_attendance_tokens(): void
    {
        $issued = app(AttendanceQrTokenService::class)->issue($this->registration, $this->student);
        $this->assertNull($issued->token->fresh()->revoked_at);

        $this->actingAs($this->student)
            ->post(route('registrations.cancel', $this->registration), ['confirm_cancellation' => '1'])
            ->assertRedirect(route('registrations.show', $this->registration))
            ->assertSessionHas('status');

        $this->assertFalse($this->registration->fresh()->isActive());
        $this->assertNotNull($issued->token->fresh()->revoked_at);
        $this->assertSame(0, AttendanceQrToken::query()->whereNull('revoked_at')->whereNull('consumed_at')->count());
    }

    public function test_registration_page_hides_cancel_after_check_in(): void
    {
        Attendance::factory()->forRegistration($this->registration)->create();

        $this->actingAs($this->student)->get(route('registrations.show', $this->registration))
            ->assertOk()
            ->assertDontSee('CANCEL THIS REGISTRATION')
            ->assertDontSee(route('registrations.attendance-qr.show', $this->registration), false);
    }
}
