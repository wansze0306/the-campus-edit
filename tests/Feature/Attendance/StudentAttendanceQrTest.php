<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Student attendance QR page: ownership, issuance, countdown refresh,
 * previous-token revocation, MYT display and IDOR prevention.
 */

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\AttendanceQrToken;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\Attendance\AttendanceQrTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAttendanceQrTest extends TestCase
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

    private function qrUrl(?Registration $registration = null): string
    {
        return route('registrations.attendance-qr.show', $registration ?? $this->registration);
    }

    private function refreshUrl(?Registration $registration = null): string
    {
        return route('registrations.attendance-qr.refresh', $registration ?? $this->registration);
    }

    public function test_owner_sees_a_signed_attendance_qr_with_countdown_and_malaysia_time(): void
    {
        $html = $this->actingAs($this->student)->get($this->qrUrl())
            ->assertOk()
            ->assertSee('Design Night')
            ->assertSee('Show this to the organiser')
            ->assertSee('Expires in')
            ->assertSee('MYT')
            ->assertSee('REFRESH CODE')
            ->assertSee('js/attendance-qr.js')
            ->assertSee('TCEA1.', false)
            ->assertDontSee($this->student->email)
            ->getContent();

        // Authenticated nav may show the account name; the QR main content must not.
        $this->assertSame(1, preg_match('/<main\b[^>]*>(.*)<\/main>/s', $html, $main));
        $this->assertStringNotContainsString($this->student->name, $main[1]);
        $this->assertStringNotContainsString($this->student->email, $main[1]);

        $token = AttendanceQrToken::sole();
        $this->assertSame(64, strlen($token->nonce_hash));
        $this->assertSame('2026-12-18 01:32:00', $token->expires_at->format('Y-m-d H:i:s'));
    }

    public function test_payload_contains_no_personal_information(): void
    {
        $html = $this->actingAs($this->student)->get($this->qrUrl())->assertOk()->getContent();
        $this->assertSame(1, preg_match('/TCEA1\.[A-Za-z0-9_-]{43}\.\d{10}\.[A-Za-z0-9_-]{43}/', $html, $parts));
        $payload = $parts[0];

        $this->assertStringNotContainsString($this->student->email, $payload);
        $this->assertStringNotContainsString($this->student->name, $payload);
        $this->assertStringNotContainsString($this->registration->registration_code, $payload);
        $this->assertDoesNotMatchRegularExpression('/(?:^|\.)(?:user|reg|id)=/i', $payload);
    }

    public function test_refresh_issues_a_new_token_and_revokes_the_previous_one(): void
    {
        $this->actingAs($this->student)->get($this->qrUrl())->assertOk();
        $first = AttendanceQrToken::sole();

        $response = $this->actingAs($this->student)
            ->postJson($this->refreshUrl(), [])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['payload', 'expiresAtUnix', 'serverNowUnix', 'svg', 'expiresLabel']);

        $this->assertNotNull($first->fresh()->revoked_at);
        $this->assertNull(AttendanceQrToken::query()->whereNull('revoked_at')->sole()->revoked_at);
        $this->assertNotSame($first->nonce_hash, AttendanceQrToken::query()->whereNull('revoked_at')->value('nonce_hash'));
        $this->assertMatchesRegularExpression(AttendanceQrTokenService::PATTERN, $response->json('payload'));
        $this->assertStringContainsString('MYT', $response->json('expiresLabel'));
    }

    public function test_another_student_cannot_open_or_refresh_the_qr_page(): void
    {
        $outsider = User::factory()->create();

        $this->actingAs($outsider)->get($this->qrUrl())->assertNotFound();
        $this->actingAs($outsider)->postJson($this->refreshUrl(), [])->assertNotFound();
        $this->assertSame(0, AttendanceQrToken::count());
    }

    public function test_guest_is_sent_to_sign_in(): void
    {
        $this->get($this->qrUrl())->assertRedirect(route('login'));
    }

    public function test_cancelled_registration_has_no_attendance_qr(): void
    {
        $this->registration->forceFill([
            'status' => Registration::STATUS_CANCELLED,
            'active_marker' => null,
            'cancelled_at' => now(),
        ])->save();

        $this->actingAs($this->student)->get($this->qrUrl())
            ->assertOk()
            ->assertSee('A cancelled registration has no attendance QR code.')
            ->assertDontSee('REFRESH CODE');

        $this->assertSame(0, AttendanceQrToken::count());
    }

    public function test_qr_is_not_issued_outside_the_check_in_window(): void
    {
        $this->travelTo('2026-12-18 00:50:00 UTC');

        $this->actingAs($this->student)->get($this->qrUrl())
            ->assertOk()
            ->assertSee('Check-in opens at 18 Dec 2026, 9:00 AM')
            ->assertDontSee('id="attendance-qr-svg"', false);

        $this->assertSame(0, AttendanceQrToken::count());
    }

    public function test_already_checked_in_student_sees_a_clear_message(): void
    {
        Attendance::factory()->forRegistration($this->registration)->create();

        $this->actingAs($this->student)->get($this->qrUrl())
            ->assertOk()
            ->assertSee('You have already checked in to this event.')
            ->assertSee('Checked in');

        $this->assertSame(0, AttendanceQrToken::count());
    }

    public function test_registration_page_links_to_the_attendance_qr(): void
    {
        $this->actingAs($this->student)->get(route('registrations.show', $this->registration))
            ->assertOk()
            ->assertSee(route('registrations.attendance-qr.show', $this->registration))
            ->assertSee('ATTENDANCE QR');
    }

    public function test_unpublished_event_has_no_attendance_qr(): void
    {
        $draft = Event::factory()->create([
            'start_at' => '2026-12-18 02:00:00',
            'end_at' => '2026-12-18 05:00:00',
        ]);
        $registration = Registration::factory()->for($this->student)->forEvent($draft)->create();

        $this->actingAs($this->student)->get($this->qrUrl($registration))
            ->assertOk()
            ->assertSee('Attendance QR codes are only available for published events.');

        $this->assertSame(0, AttendanceQrToken::count());
    }
}
