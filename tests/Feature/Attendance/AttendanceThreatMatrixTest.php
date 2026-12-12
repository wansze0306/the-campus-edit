<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Phase 4.7 threat matrix: QR forgery and replay outcomes through the
 * organiser confirm endpoint, plus proof that secrets and nonce hashes
 * never appear in HTTP responses. Signature comparison uses hash_equals()
 * inside AttendanceQrTokenService (covered by these rejection paths).
 */

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\AttendanceQrToken;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\Registration;
use App\Models\User;
use App\Patterns\AttendanceStrategy\AttendanceResult;
use App\Services\Attendance\AttendanceCorrectionService;
use App\Services\Attendance\AttendanceQrTokenService;
use App\Services\EventRegistration\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Attendance\Concerns\FakesRegistrationApi;
use Tests\TestCase;

class AttendanceThreatMatrixTest extends TestCase
{
    use FakesRegistrationApi;
    use RefreshDatabase;

    private Organisation $organisation;

    private Event $event;

    private User $organiser;

    private User $student;

    private Registration $registration;

    private string $secret;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-18 01:30:00 UTC');
        $this->secret = 'base64:'.base64_encode(str_repeat('k', 32));
        config(['attendance.qr_secret' => $this->secret]);
        $this->organisation = Organisation::factory()->create();
        $this->event = Event::factory()->published()->forOrganisation($this->organisation)->create([
            'start_at' => '2026-12-18 02:00:00',
            'end_at' => '2026-12-18 05:00:00',
        ]);
        $this->organiser = User::factory()->clubRepresentative()->create(['organisation_id' => $this->organisation->id]);
        $this->student = User::factory()->create(['email' => 'threat.matrix@example.test']);
        $this->registration = Registration::factory()->for($this->student)->forEvent($this->event)->create();
        $this->fakeRegistrationApi();
    }

    private function issue(): string
    {
        return app(AttendanceQrTokenService::class)->issue($this->registration, $this->student)->payload;
    }

    private function confirm(string $token)
    {
        return $this->actingAs($this->organiser)->postJson(
            route('manage.events.attendance.scan.confirm', $this->event),
            ['token' => $token, 'confirm' => true]
        );
    }

    private function assertSafeResponse($response): void
    {
        $body = $response->getContent();
        $this->assertStringNotContainsString(str_repeat('k', 32), $body);
        $this->assertStringNotContainsString(base64_encode(str_repeat('k', 32)), $body);
        $this->assertStringNotContainsString('ATTENDANCE_QR_SECRET', $body);
        $this->assertDoesNotMatchRegularExpression('/"nonce_hash"\s*:/', $body);
        $this->assertStringNotContainsString('threat.matrix@example.test', $body);
    }

    public function test_forged_hmac_signature_is_rejected(): void
    {
        [$version, $nonce, $expires, $signature] = explode('.', $this->issue());
        $response = $this->confirm("{$version}.{$nonce}.{$expires}.".strrev($signature));
        $response->assertStatus(422)->assertJsonPath('ok', false)->assertJsonPath('reason', AttendanceResult::FORGED_TOKEN);
        $this->assertSafeResponse($response);
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_modified_nonce_and_expiration_are_rejected(): void
    {
        [$version, $nonce, $expires, $signature] = explode('.', $this->issue());
        $flipped = $version.'.'.(($nonce[0] === 'A' ? 'B' : 'A').substr($nonce, 1)).".{$expires}.{$signature}";
        $this->confirm($flipped)->assertStatus(422)->assertJsonPath('reason', AttendanceResult::FORGED_TOKEN);

        [$version, $nonce, $expires, $signature] = explode('.', $this->issue());
        $expFlip = "{$version}.{$nonce}.".((string) ((int) $expires + 60)).".{$signature}";
        $this->confirm($expFlip)->assertStatus(422)->assertJsonPath('reason', AttendanceResult::FORGED_TOKEN);
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_incorrect_signing_secret_is_rejected(): void
    {
        $payload = $this->issue();
        config(['attendance.qr_secret' => 'base64:'.base64_encode(str_repeat('z', 32))]);
        $this->confirm($payload)->assertStatus(422)->assertJsonPath('reason', AttendanceResult::FORGED_TOKEN);
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_invalid_format_registration_qr_unknown_and_revoked_tokens_are_rejected(): void
    {
        $this->confirm('not-a-token')->assertStatus(422)->assertJsonPath('reason', AttendanceResult::INVALID_TOKEN);
        $this->confirm($this->registration->confirmationUrl())->assertStatus(422)->assertJsonPath('reason', AttendanceResult::INVALID_TOKEN);

        $parts = explode('.', $this->issue());
        AttendanceQrToken::query()->delete();
        $this->confirm(implode('.', $parts))->assertStatus(422)->assertJsonPath('reason', AttendanceResult::UNKNOWN_TOKEN);

        $payload = $this->issue();
        AttendanceQrToken::query()->update(['revoked_at' => now('UTC')]);
        $this->confirm($payload)->assertStatus(422)->assertJsonPath('reason', AttendanceResult::TOKEN_REVOKED);
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_token_for_another_event_is_rejected(): void
    {
        $other = Event::factory()->published()->forOrganisation($this->organisation)->create([
            'start_at' => '2026-12-18 02:00:00',
            'end_at' => '2026-12-18 05:00:00',
        ]);
        $payload = $this->issue();

        $this->actingAs($this->organiser)->postJson(
            route('manage.events.attendance.scan.confirm', $other),
            ['token' => $payload, 'confirm' => true]
        )->assertStatus(422)->assertJsonPath('reason', AttendanceResult::WRONG_EVENT);

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_replay_expired_and_post_correction_reuse_are_rejected(): void
    {
        $payload = $this->issue();
        $first = $this->confirm($payload);
        $first->assertOk()->assertJsonPath('ok', true);
        $this->assertSafeResponse($first);

        $this->confirm($payload)->assertStatus(422)->assertJsonPath('reason', AttendanceResult::TOKEN_ALREADY_USED);

        app(AttendanceCorrectionService::class)->void(
            Attendance::query()->where('registration_id', $this->registration->id)->firstOrFail(),
            $this->organiser,
            'Correction after QR check-in for replay test.'
        );

        $this->confirm($payload)->assertStatus(422)->assertJsonPath('reason', AttendanceResult::TOKEN_ALREADY_USED);

        $this->travelTo('2026-12-18 01:35:00 UTC');
        $expired = $this->issue();
        $this->travel(121)->seconds();
        $this->confirm($expired)->assertStatus(422)->assertJsonPath('reason', AttendanceResult::EXPIRED_TOKEN);

        $this->assertSame(0, Attendance::query()->where('registration_id', $this->registration->id)->where('active_marker', true)->count());
    }

    public function test_token_reuse_after_registration_cancellation_is_rejected(): void
    {
        $payload = $this->issue();
        $outcome = app(RegistrationService::class)->cancel($this->registration, $this->student, 'Leaving before check-in');
        $this->assertTrue($outcome->successful);

        $response = $this->confirm($payload);
        $response->assertStatus(422)->assertJsonPath('ok', false);
        $this->assertContains($response->json('reason'), [
            AttendanceResult::TOKEN_REVOKED,
            AttendanceResult::REGISTRATION_CANCELLED,
        ]);
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_idor_and_guest_access_are_blocked_on_manage_and_student_routes(): void
    {
        $this->get(route('manage.events.attendance.index', $this->event))->assertRedirect(route('login'));
        $this->get(route('attendance.mine'))->assertRedirect(route('login'));

        $outsiderOrg = Organisation::factory()->create();
        $outsider = User::factory()->clubRepresentative()->create(['organisation_id' => $outsiderOrg->id]);
        $otherStudent = User::factory()->create();

        $this->actingAs($this->student)->get(route('manage.events.attendance.index', $this->event))->assertForbidden();
        $this->actingAs($outsider)->get(route('manage.events.attendance.index', $this->event))->assertNotFound();
        $this->actingAs($outsider)->postJson(route('manage.events.attendance.scan.confirm', $this->event), [
            'token' => $this->issue(),
            'confirm' => true,
        ])->assertNotFound();

        $this->actingAs($otherStudent)->get(route('registrations.attendance-qr.show', $this->registration))->assertNotFound();
        $this->actingAs($otherStudent)->get(route('registrations.show', $this->registration))->assertNotFound();
    }
}
