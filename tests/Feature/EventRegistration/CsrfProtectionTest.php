<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Laravel skips CSRF verification while running unit tests, so a normal
 * feature test would pass even without a token. These tests bind a
 * subclass of the real middleware that turns that bypass off, so the
 * genuine token check runs and a missing or wrong token returns 419.
 */

namespace Tests\Feature\EventRegistration;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\EventRegistration\Concerns\FakesCampusApis;
use Tests\TestCase;

class CsrfProtectionTest extends TestCase
{
    use FakesCampusApis;
    use RefreshDatabase;

    private const TOKEN = 'valid-csrf-token-0123456789abcdefghijklmn';

    private User $student;

    private Event $event;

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

        $this->travelTo('2026-12-11 10:00:00 UTC');
        $this->fakeCampusApis();

        $this->student = User::factory()->create();
        $this->event = Event::factory()->published()->create([
            'start_at' => '2027-01-10 02:00:00',
            'end_at' => '2027-01-10 05:00:00',
            'registration_deadline' => '2027-01-09 02:00:00',
        ]);
    }

    public function test_registration_without_token_is_rejected_with_419(): void
    {
        $this->actingAs($this->student)
            ->withSession(['_token' => self::TOKEN])
            ->post(route('events.registrations.store', $this->event), ['confirm_details' => '1'])
            ->assertStatus(419);

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_registration_with_wrong_token_is_rejected_with_419(): void
    {
        $this->actingAs($this->student)
            ->withSession(['_token' => self::TOKEN])
            ->post(route('events.registrations.store', $this->event), ['_token' => 'forged-token', 'confirm_details' => '1'])
            ->assertStatus(419);

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_cross_site_request_without_token_is_rejected_with_419(): void
    {
        $this->actingAs($this->student)
            ->withSession(['_token' => self::TOKEN])
            ->withHeader('Sec-Fetch-Site', 'cross-site')
            ->post(route('events.registrations.store', $this->event), ['confirm_details' => '1'])
            ->assertStatus(419);

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_registration_with_valid_token_succeeds(): void
    {
        $this->actingAs($this->student)
            ->withSession(['_token' => self::TOKEN])
            ->post(route('events.registrations.store', $this->event), ['_token' => self::TOKEN, 'confirm_details' => '1'])
            ->assertRedirect(route('registrations.success', Registration::sole()));
    }

    public function test_cancellation_without_token_is_rejected_with_419(): void
    {
        $registration = Registration::factory()->forEvent($this->event)->for($this->student)->create();

        $this->actingAs($this->student)
            ->withSession(['_token' => self::TOKEN])
            ->post(route('registrations.cancel', $registration), ['confirm_cancellation' => '1'])
            ->assertStatus(419);

        $this->assertTrue($registration->fresh()->isActive());
    }

    public function test_cancellation_with_valid_token_succeeds(): void
    {
        $registration = Registration::factory()->forEvent($this->event)->for($this->student)->create();

        $this->actingAs($this->student)
            ->withSession(['_token' => self::TOKEN])
            ->post(route('registrations.cancel', $registration), ['_token' => self::TOKEN, 'confirm_cancellation' => '1'])
            ->assertRedirect(route('registrations.show', $registration));

        $this->assertFalse($registration->fresh()->isActive());
    }

    public function test_review_page_form_carries_the_session_token(): void
    {
        $this->actingAs($this->student)
            ->withSession(['_token' => self::TOKEN])
            ->get(route('events.registration.start', $this->event))
            ->assertOk()
            ->assertSee('name="_token" value="'.self::TOKEN.'"', false);
    }
}
