<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 */

namespace Tests\Feature\EventRegistration;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\EventRegistration\RegistrationQrCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationQrTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Registration $registration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-11 10:00:00 UTC');
        $this->student = User::factory()->create(['name' => 'Lee Wan Sze', 'email' => 'wansze@student.test']);
        $this->registration = Registration::factory()
            ->for($this->student)
            ->forEvent(Event::factory()->published()->create(['title' => 'Cloud Computing Workshop']))
            ->create();
    }

    public function test_generated_codes_use_the_documented_format(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $this->assertMatchesRegularExpression('/^'.Registration::CODE_PATTERN.'$/', Registration::generateCode());
        }
    }

    public function test_owner_sees_confirmation_with_inline_svg_qr(): void
    {
        $this->actingAs($this->student)
            ->get(route('registrations.show', $this->registration))
            ->assertOk()
            ->assertSee('REGISTRATION CONFIRMATION')
            ->assertSee($this->registration->registration_code)
            ->assertSee('<svg', false)
            ->assertSee('aria-label="QR code for registration '.$this->registration->registration_code.'"', false)
            ->assertDontSee('<?xml', false);
    }

    public function test_qr_encodes_only_the_public_verification_url(): void
    {
        $svg = app(RegistrationQrCode::class)->svg($this->registration);

        $this->assertStringStartsWith('<svg', ltrim($svg));
        $this->assertSame(
            route('registrations.verify', $this->registration->registration_code),
            $this->registration->confirmationUrl()
        );
    }

    public function test_cancelled_registration_has_no_qr(): void
    {
        $this->registration->forceFill(['status' => Registration::STATUS_CANCELLED, 'active_marker' => null, 'cancelled_at' => now()])->save();

        $this->actingAs($this->student)
            ->get(route('registrations.show', $this->registration))
            ->assertOk()
            ->assertSee('This registration has been cancelled, so no QR code is shown.')
            ->assertDontSee('registration-qr', false);
    }

    public function test_other_students_get_404_for_someone_elses_confirmation(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('registrations.show', $this->registration))
            ->assertNotFound();
    }

    public function test_public_verify_page_shows_no_personal_data(): void
    {
        $response = $this->get('/registrations/verify/'.$this->registration->registration_code);

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Registration confirmed.')
            ->assertSee('Cloud Computing Workshop')
            ->assertSee('L. W. S.')
            ->assertSee('noindex, nofollow', false)
            ->assertDontSee('Lee Wan Sze')
            ->assertDontSee('wansze@student.test')
            ->assertDontSee('Student')
            ->assertDontSee('password');
    }

    public function test_verify_route_accepts_hyphenated_codes_and_rejects_malformed_ones(): void
    {
        $this->get('/registrations/verify/'.$this->registration->registration_code)->assertOk();
        $this->get('/registrations/verify/TCE-AAAA-BBBB-CCCC')->assertNotFound();
        $this->get('/registrations/verify/TCE-AAAA-BBBB')->assertNotFound();
        $this->get('/registrations/verify/tce-aaaa-bbbb-cccc')->assertNotFound();
        $this->get('/registrations/verify/'.$this->registration->id)->assertNotFound();
    }

    public function test_verify_page_reports_cancelled_registrations(): void
    {
        $this->registration->forceFill(['status' => Registration::STATUS_CANCELLED, 'active_marker' => null, 'cancelled_at' => now()])->save();

        $this->get('/registrations/verify/'.$this->registration->registration_code)
            ->assertOk()
            ->assertSee('Registration cancelled.');
    }

    public function test_verify_page_is_rate_limited(): void
    {
        $url = '/registrations/verify/'.$this->registration->registration_code;

        for ($i = 0; $i < 30; $i++) {
            $this->get($url)->assertOk();
        }

        $this->get($url)->assertTooManyRequests();
    }

    public function test_download_is_refused_to_guests_and_for_cancelled_registrations(): void
    {
        $download = route('registrations.download', $this->registration);

        $this->get($download)->assertRedirect(route('login'));

        $this->registration->forceFill(['status' => Registration::STATUS_CANCELLED, 'active_marker' => null, 'cancelled_at' => now()])->save();

        $this->actingAs($this->student)->get($download)->assertNotFound();
    }
}
