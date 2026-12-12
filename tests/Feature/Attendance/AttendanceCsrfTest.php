<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * CSRF enforcement for attendance POSTs. Laravel skips VerifyCsrfToken while
 * runningUnitTests() is true, so these tests bind a subclass that turns the
 * bypass off (same approach as Module 2 CsrfProtectionTest).
 */

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Registration;
use App\Models\User;
use App\Services\Attendance\AttendanceQrTokenService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Attendance\Concerns\FakesRegistrationApi;
use Tests\TestCase;

class AttendanceCsrfTest extends TestCase
{
    use FakesRegistrationApi;
    use RefreshDatabase;

    private const TOKEN = 'attendance-csrf-token-0123456789abcdefghi';

    private Organisation $organisation;

    private Event $event;

    private User $organiser;

    private User $student;

    private Registration $registration;

    protected function setUp(): void
    {
        parent::setUp();

        $enforcing = new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };

        $this->app->instance(PreventRequestForgery::class, $enforcing);
        $this->app->instance(VerifyCsrfToken::class, $enforcing);

        $this->travelTo('2026-12-18 01:30:00 UTC');
        config(['attendance.qr_secret' => 'base64:'.base64_encode(str_repeat('k', 32))]);
        $this->organisation = Organisation::factory()->create();
        $this->event = Event::factory()->published()->forOrganisation($this->organisation)->create([
            'start_at' => '2026-12-18 02:00:00',
            'end_at' => '2026-12-18 05:00:00',
        ]);
        $this->organiser = User::factory()->clubRepresentative()->create(['organisation_id' => $this->organisation->id]);
        $this->student = User::factory()->create();
        $this->registration = Registration::factory()->for($this->student)->forEvent($this->event)->create();
        $this->fakeRegistrationApi();
    }

    public function test_manual_check_in_without_token_is_rejected_with_419(): void
    {
        $this->actingAs($this->organiser)
            ->withSession(['_token' => self::TOKEN])
            ->post(route('manage.events.attendance.check-in.store', $this->event), [
                'registration_id' => $this->registration->id,
            ])
            ->assertStatus(419);

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_manual_check_in_with_wrong_token_is_rejected_with_419(): void
    {
        $this->actingAs($this->organiser)
            ->withSession(['_token' => self::TOKEN])
            ->post(route('manage.events.attendance.check-in.store', $this->event), [
                '_token' => 'forged-attendance-token',
                'registration_id' => $this->registration->id,
            ])
            ->assertStatus(419);

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_manual_check_in_with_valid_token_succeeds(): void
    {
        $this->actingAs($this->organiser)
            ->withSession(['_token' => self::TOKEN])
            ->post(route('manage.events.attendance.check-in.store', $this->event), [
                '_token' => self::TOKEN,
                'registration_id' => $this->registration->id,
            ])
            ->assertRedirect(route('manage.events.attendance.index', $this->event));

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_qr_confirmation_without_token_is_rejected_with_419(): void
    {
        $payload = app(AttendanceQrTokenService::class)->issue($this->registration, $this->student)->payload;

        $this->actingAs($this->organiser)
            ->withSession(['_token' => self::TOKEN])
            ->post(route('manage.events.attendance.scan.confirm', $this->event), [
                'token' => $payload,
                'confirm' => '1',
            ])
            ->assertStatus(419);

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_qr_confirmation_with_valid_token_succeeds(): void
    {
        $payload = app(AttendanceQrTokenService::class)->issue($this->registration, $this->student)->payload;

        $this->actingAs($this->organiser)
            ->withSession(['_token' => self::TOKEN])
            ->postJson(route('manage.events.attendance.scan.confirm', $this->event), [
                '_token' => self::TOKEN,
                'token' => $payload,
                'confirm' => true,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_attendance_correction_without_token_is_rejected_with_419(): void
    {
        $attendance = Attendance::factory()->forRegistration($this->registration)->create([
            'checked_in_by' => $this->organiser->id,
        ]);

        $this->actingAs($this->organiser)
            ->withSession(['_token' => self::TOKEN])
            ->post(route('manage.events.attendance.correct.update', [$this->event, $attendance]), [
                'void_reason' => 'Wrong participant scanned by mistake.',
            ])
            ->assertStatus(419);

        $this->assertTrue($attendance->fresh()->isCurrent());
    }

    public function test_attendance_correction_with_valid_token_succeeds(): void
    {
        $attendance = Attendance::factory()->forRegistration($this->registration)->create([
            'checked_in_by' => $this->organiser->id,
        ]);

        $this->actingAs($this->organiser)
            ->withSession(['_token' => self::TOKEN])
            ->post(route('manage.events.attendance.correct.update', [$this->event, $attendance]), [
                '_token' => self::TOKEN,
                'void_reason' => 'Wrong participant scanned by mistake.',
            ])
            ->assertRedirect(route('manage.events.attendance.records', $this->event));

        $this->assertFalse($attendance->fresh()->isCurrent());
    }

    public function test_attendance_qr_refresh_without_token_is_rejected_with_419(): void
    {
        $this->actingAs($this->student)
            ->withSession(['_token' => self::TOKEN])
            ->post(route('registrations.attendance-qr.refresh', $this->registration))
            ->assertStatus(419);
    }

    public function test_attendance_qr_refresh_with_valid_token_succeeds(): void
    {
        $this->actingAs($this->student)
            ->withSession(['_token' => self::TOKEN])
            ->postJson(route('registrations.attendance-qr.refresh', $this->registration), [
                '_token' => self::TOKEN,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['payload', 'expiresAt', 'expiresAtUnix', 'svg']);
    }

    public function test_registration_cancellation_without_token_is_rejected_with_419(): void
    {
        $this->actingAs($this->student)
            ->withSession(['_token' => self::TOKEN])
            ->post(route('registrations.cancel', $this->registration), [
                'confirm_cancellation' => '1',
            ])
            ->assertStatus(419);

        $this->assertTrue($this->registration->fresh()->isActive());
    }
}
