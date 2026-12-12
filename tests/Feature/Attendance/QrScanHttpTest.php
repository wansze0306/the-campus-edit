<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Organiser QR scanner over HTTP: preview never consumes, confirm consumes
 * once, security rejections, wrong-event and IDOR, simultaneous reuse.
 */

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\AttendanceQrToken;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Registration;
use App\Models\User;
use App\Patterns\AttendanceStrategy\AttendanceResult;
use App\Services\Attendance\AttendanceQrTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Attendance\Concerns\FakesRegistrationApi;
use Tests\TestCase;

class QrScanHttpTest extends TestCase
{
    use FakesRegistrationApi;
    use RefreshDatabase;

    private Organisation $organisation;

    private Event $event;

    private User $organiser;

    private User $student;

    private Registration $registration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-18 01:30:00 UTC');
        config(['attendance.qr_secret' => 'base64:'.base64_encode(str_repeat('k', 32))]);
        $this->organisation = Organisation::factory()->create();
        $this->event = Event::factory()->published()->forOrganisation($this->organisation)->create([
            'start_at' => '2026-12-18 02:00:00',
            'end_at' => '2026-12-18 05:00:00',
        ]);
        $this->organiser = User::factory()->clubRepresentative()->create(['organisation_id' => $this->organisation->id]);
        $this->student = User::factory()->create(['name' => 'Nur Aisyah Rahman', 'email' => 'aisyah.private@example.test']);
        $this->registration = Registration::factory()->for($this->student)->forEvent($this->event)->create();
        $this->fakeRegistrationApi();
    }

    private function issue(): string
    {
        return app(AttendanceQrTokenService::class)->issue($this->registration, $this->student)->payload;
    }

    private function preview(string $token, ?User $as = null, ?Event $event = null)
    {
        return $this->actingAs($as ?? $this->organiser)->postJson(
            route('manage.events.attendance.scan.preview', $event ?? $this->event),
            ['token' => $token]
        );
    }

    private function confirm(string $token, ?User $as = null, ?Event $event = null)
    {
        return $this->actingAs($as ?? $this->organiser)->postJson(
            route('manage.events.attendance.scan.confirm', $event ?? $this->event),
            ['token' => $token, 'confirm' => '1']
        );
    }

    public function test_scanner_page_explains_https_and_manual_fallback(): void
    {
        $this->actingAs($this->organiser)->get(route('manage.events.attendance.scan', $this->event))
            ->assertOk()
            ->assertSee('QR scanner')
            ->assertSee('HTTPS')
            ->assertSee('localhost')
            ->assertSee('START SCANNING')
            ->assertSee('STOP CAMERA')
            ->assertSee('Paste the token below', false)
            ->assertSee('PREVIEW PARTICIPANT')
            ->assertSee('js/vendor/jsQR-1.4.0.js', false)
            ->assertSee('js/attendance-scan.js')
            ->assertSee('name="_token"', false)
            ->assertDontSee('cdn.jsdelivr')
            ->assertDontSee('COMING SOON');
    }

    public function test_valid_preview_shows_the_participant_without_consuming_the_token(): void
    {
        $payload = $this->issue();

        $this->preview($payload)
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('participant.name', 'Nur Aisyah Rahman')
            ->assertJsonPath('participant.registrationCode', $this->registration->registration_code)
            ->assertJsonMissingPath('participant.email');

        $this->assertNull(AttendanceQrToken::sole()->consumed_at);
        $this->assertSame(0, Attendance::count());
        $this->assertNoApiCallInsideTransaction();
    }

    public function test_confirmation_consumes_the_token_once_and_records_qr_attendance(): void
    {
        $payload = $this->issue();
        $this->preview($payload)->assertOk();

        $this->confirm($payload)
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('attendance.method', 'QR code')
            ->assertSee('checked in at 9:30 AM MYT', false);

        $attendance = Attendance::sole();
        $this->assertSame(Attendance::METHOD_QR, $attendance->method);
        $this->assertSame($this->organiser->id, $attendance->checked_in_by);
        $this->assertNotNull(AttendanceQrToken::sole()->consumed_at);
        $this->assertSame('2026-12-18 01:30:00', DB::table('attendances')->value('checked_in_at'));

        $this->confirm($payload)
            ->assertStatus(422)
            ->assertJsonPath('reason', AttendanceResult::TOKEN_ALREADY_USED);
        $this->assertSame(1, Attendance::count());
    }

    public function test_forged_and_modified_payloads_are_rejected_on_preview_and_confirm(): void
    {
        [$version, $nonce, $expires, $signature] = explode('.', $this->issue());
        $forged = "{$version}.{$nonce}.{$expires}.".strrev($signature);
        $modified = $version.'.'.(($nonce[0] === 'A' ? 'B' : 'A').substr($nonce, 1)).".{$expires}.{$signature}";

        $this->preview($forged)->assertStatus(422)->assertJsonPath('reason', AttendanceResult::FORGED_TOKEN);
        $this->confirm($modified)->assertStatus(422)->assertJsonPath('reason', AttendanceResult::FORGED_TOKEN);
        $this->assertSame(0, Attendance::count());
        $this->assertNull(AttendanceQrToken::sole()->consumed_at);
    }

    public function test_expired_unknown_revoked_and_registration_qr_are_rejected(): void
    {
        $payload = $this->issue();
        $this->travel(121)->seconds();
        $this->preview($payload)->assertStatus(422)->assertJsonPath('reason', AttendanceResult::EXPIRED_TOKEN);

        $this->travelTo('2026-12-18 01:30:00 UTC');
        $fresh = $this->issue();
        AttendanceQrToken::query()->delete();
        $this->preview($fresh)->assertStatus(422)->assertJsonPath('reason', AttendanceResult::UNKNOWN_TOKEN);

        $first = $this->issue();
        $this->issue();
        $this->preview($first)->assertStatus(422)->assertJsonPath('reason', AttendanceResult::TOKEN_REVOKED);

        $this->preview($this->registration->confirmationUrl())
            ->assertStatus(422)
            ->assertJsonPath('reason', AttendanceResult::INVALID_TOKEN);
        $this->confirm($this->registration->registration_code)
            ->assertStatus(422)
            ->assertJsonPath('reason', AttendanceResult::INVALID_TOKEN);
    }

    public function test_token_for_another_event_is_rejected(): void
    {
        $payload = $this->issue();
        $other = Event::factory()->published()->forOrganisation($this->organisation)->create([
            'start_at' => '2026-12-18 02:00:00',
            'end_at' => '2026-12-18 05:00:00',
        ]);

        $this->preview($payload, event: $other)
            ->assertStatus(422)
            ->assertJsonPath('reason', AttendanceResult::WRONG_EVENT);
        $this->assertNull(AttendanceQrToken::sole()->consumed_at);
    }

    public function test_cancelled_registration_is_rejected_without_consuming(): void
    {
        $payload = $this->issue();
        $this->registration->forceFill([
            'status' => Registration::STATUS_CANCELLED,
            'active_marker' => null,
            'cancelled_at' => now(),
        ])->save();

        $this->preview($payload)->assertStatus(422)->assertJsonPath('reason', AttendanceResult::REGISTRATION_CANCELLED);
        $this->confirm($payload)->assertStatus(422)->assertJsonPath('reason', AttendanceResult::REGISTRATION_CANCELLED);
        $this->assertNull(AttendanceQrToken::sole()->consumed_at);
        $this->assertSame(0, Attendance::count());
    }

    public function test_confirmation_requires_explicit_confirm_flag(): void
    {
        $payload = $this->issue();

        $this->actingAs($this->organiser)
            ->postJson(route('manage.events.attendance.scan.confirm', $this->event), ['token' => $payload])
            ->assertStatus(422)
            ->assertJsonValidationErrors('confirm');

        $this->assertSame(0, Attendance::count());
    }

    public function test_simultaneous_reuse_records_only_one_attendance(): void
    {
        $payload = $this->issue();
        $first = $this->confirm($payload);
        $second = $this->confirm($payload);

        $first->assertOk()->assertJsonPath('ok', true);
        $second->assertStatus(422)->assertJsonPath('reason', AttendanceResult::TOKEN_ALREADY_USED);
        $this->assertSame(1, Attendance::count());
        $this->assertSame(1, AttendanceQrToken::whereNotNull('consumed_at')->count());
    }

    public function test_students_and_other_organisations_cannot_use_the_scanner(): void
    {
        $payload = $this->issue();
        $outsider = User::factory()->clubRepresentative()->create([
            'organisation_id' => Organisation::factory()->create()->id,
        ]);

        $this->actingAs($this->student)->get(route('manage.events.attendance.scan', $this->event))->assertForbidden();
        $this->preview($payload, as: $this->student)->assertForbidden();
        $this->confirm($payload, as: $this->student)->assertForbidden();

        $this->actingAs($outsider)->get(route('manage.events.attendance.scan', $this->event))->assertNotFound();
        $this->preview($payload, as: $outsider)->assertNotFound();
        $this->confirm($payload, as: $outsider)->assertNotFound();
        $this->assertSame(0, Attendance::count());
    }

    public function test_administrator_can_scan_for_any_event(): void
    {
        $payload = $this->issue();
        $admin = User::factory()->administrator()->create();

        $this->confirm($payload, as: $admin)->assertOk()->assertJsonPath('ok', true);
        $this->assertSame($admin->id, Attendance::sole()->checked_in_by);
    }

    public function test_html_confirmation_shows_malaysia_time_flash(): void
    {
        $payload = $this->issue();

        $this->actingAs($this->organiser)
            ->post(route('manage.events.attendance.scan.confirm', $this->event), [
                'token' => $payload,
                'confirm' => '1',
            ])
            ->assertRedirect(route('manage.events.attendance.scan', $this->event))
            ->assertSessionHas('status', 'Nur Aisyah Rahman ('.$this->registration->registration_code.') checked in at 9:30 AM MYT.');
    }
}
