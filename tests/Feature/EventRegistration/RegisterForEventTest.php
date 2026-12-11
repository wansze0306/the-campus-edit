<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 */

namespace Tests\Feature\EventRegistration;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Feature\EventRegistration\Concerns\FakesCampusApis;
use Tests\TestCase;

class RegisterForEventTest extends TestCase
{
    use FakesCampusApis;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-11 10:00:00 UTC');
        $this->fakeCampusApis();
    }

    private function openEvent(array $attributes = []): Event
    {
        return Event::factory()->published()->create(array_merge([
            'title' => 'Cloud Computing Workshop',
            'start_at' => '2027-01-10 02:00:00',
            'end_at' => '2027-01-10 05:00:00',
            'registration_deadline' => '2027-01-09 02:00:00',
            'capacity' => 50,
        ], $attributes));
    }

    private function register(User $user, Event $event): TestResponse
    {
        return $this->actingAs($user)->post(route('events.registrations.store', $event), ['confirm_details' => '1']);
    }

    public function test_guest_cannot_register_and_is_sent_to_login(): void
    {
        $event = $this->openEvent();

        $this->post(route('events.registrations.store', $event))->assertRedirect(route('login'));
        $this->get(route('events.registration.start', $event))->assertRedirect(route('login'));

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_guest_sees_register_now_link_to_the_review_page(): void
    {
        $event = $this->openEvent();

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('REGISTER NOW')
            ->assertSee('href="'.route('events.registration.start', $event).'"', false)
            ->assertDontSee('action="'.route('events.registrations.store', $event).'"', false);
    }

    public function test_student_registers_successfully(): void
    {
        $student = User::factory()->create();
        $event = $this->openEvent();

        $response = $this->register($student, $event);

        $registration = Registration::sole();
        $response->assertRedirect(route('registrations.success', $registration));

        $this->assertSame($student->id, $registration->user_id);
        $this->assertSame($event->id, $registration->event_id);
        $this->assertSame(Registration::STATUS_REGISTERED, $registration->status);
        $this->assertTrue($registration->active_marker);
        $this->assertMatchesRegularExpression('/^'.Registration::CODE_PATTERN.'$/', $registration->registration_code);
        $this->assertSame('2026-12-11 10:00:00', $registration->getRawOriginal('registered_at'));
    }

    public function test_web_service_calls_happen_before_the_transaction(): void
    {
        $this->register(User::factory()->create(), $this->openEvent());

        $paths = array_column($this->campusApiCalls, 'path');
        $this->assertContains('/api/v1/users/'.User::first()->id, $paths);
        $this->assertContains('/api/v1/events/'.Event::first()->id, $paths);
        $this->assertNoApiCallInsideTransaction();
    }

    public function test_student_sees_registration_on_event_page_after_registering(): void
    {
        $student = User::factory()->create();
        $event = $this->openEvent();
        $this->register($student, $event);

        $this->actingAs($student)->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('You are registered')
            ->assertSee(Registration::sole()->registration_code)
            ->assertSee('VIEW MY REGISTRATION')
            ->assertDontSee('REGISTER NOW');
    }

    public function test_duplicate_registration_is_rejected(): void
    {
        $student = User::factory()->create();
        $event = $this->openEvent();

        $this->register($student, $event);
        $this->register($student, $event)
            ->assertRedirect(route('events.show', $event).'#registration')
            ->assertSessionHas('registration_error', 'You are already registered for this event.');

        $this->assertSame(1, Registration::count());
    }

    public function test_full_event_rejects_registration(): void
    {
        $event = $this->openEvent(['capacity' => 1]);
        Registration::factory()->forEvent($event)->create();

        $this->register(User::factory()->create(), $event)
            ->assertSessionHas('registration_error', 'This event is fully booked.');

        $this->assertSame(1, Registration::count());
    }

    public function test_cancelled_registrations_do_not_take_seats(): void
    {
        $event = $this->openEvent(['capacity' => 1]);
        Registration::factory()->forEvent($event)->cancelled()->create();

        $this->register(User::factory()->create(), $event)->assertSessionHasNoErrors()->assertSessionMissing('registration_error');

        $this->assertSame(1, $event->activeRegistrations()->count());
    }

    public function test_registration_after_deadline_is_rejected(): void
    {
        $event = $this->openEvent(['registration_deadline' => '2026-12-11 09:00:00']);

        $this->register(User::factory()->create(), $event)
            ->assertSessionHas('registration_error', 'Registration for this event closed on 11 Dec 2026, 5:00 PM (Malaysia Time).');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_registration_after_event_start_is_rejected(): void
    {
        $event = $this->openEvent([
            'start_at' => '2026-12-11 09:00:00',
            'end_at' => '2026-12-11 12:00:00',
            'registration_deadline' => null,
        ]);

        $this->register(User::factory()->create(), $event)
            ->assertSessionHas('registration_error', 'Registration is closed because this event has already started.');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_unpublished_event_cannot_be_registered(): void
    {
        $event = Event::factory()->pendingApproval()->create();

        $this->register(User::factory()->create(), $event)
            ->assertSessionHas('registration_error', 'This event is not open for registration.');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_cancelled_event_cannot_be_registered(): void
    {
        $event = $this->openEvent();
        $event->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();

        $this->register(User::factory()->create(), $event)
            ->assertSessionHas('registration_error', 'This event is not open for registration.');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_non_student_accounts_cannot_register(): void
    {
        $event = $this->openEvent();

        $this->register(User::factory()->clubRepresentative()->create(), $event)->assertForbidden();
        $this->register(User::factory()->administrator()->create(), $event)->assertForbidden();

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_user_api_role_is_checked_over_http(): void
    {
        $student = User::factory()->create();
        $event = $this->openEvent();
        $this->fakeCampusApis([
            'campus-api.test/api/v1/users/'.$student->id.'?*' => Http::response([
                'status' => 'S', 'timestamp' => now()->toIso8601String(), 'requestID' => 'T', 'message' => 'OK',
                'data' => ['userID' => $student->id, 'role' => 'club_representative'],
            ]),
        ]);

        $this->register($student, $event)
            ->assertSessionHas('registration_error', 'Only student accounts can register for events.');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_user_service_unavailable_blocks_registration(): void
    {
        $event = $this->openEvent();
        $this->fakeCampusApis(['campus-api.test/api/v1/users/*' => Http::failedConnection()]);

        $this->register(User::factory()->create(), $event)
            ->assertSessionHas('registration_error', 'The User Information service is currently unavailable, so your account could not be verified. Please try again later.');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_event_service_unavailable_blocks_registration(): void
    {
        $event = $this->openEvent();
        $this->fakeCampusApis(['campus-api.test/api/v1/events/*' => Http::failedConnection()]);

        $this->register(User::factory()->create(), $event)
            ->assertSessionHas('registration_error', 'The Event Information service is currently unavailable. Please try again later.');

        $this->assertDatabaseCount('registrations', 0);
    }

    /**
     * The Event API snapshot may be stale; the locked event row decides.
     */
    public function test_locked_row_wins_over_stale_event_api_capacity(): void
    {
        $event = $this->openEvent(['capacity' => 1]);
        Registration::factory()->forEvent($event)->create();
        $this->fakeStaleOpenSnapshot($event);

        $this->register(User::factory()->create(), $event)
            ->assertSessionHas('registration_error', 'This event is fully booked.');

        $this->assertSame(1, Registration::count());
    }

    public function test_locked_row_wins_over_stale_event_api_deadline(): void
    {
        $event = $this->openEvent(['registration_deadline' => '2026-12-11 09:00:00']);
        $this->fakeStaleOpenSnapshot($event);

        $this->register(User::factory()->create(), $event)
            ->assertSessionHas('registration_error', 'Registration for this event closed on 11 Dec 2026, 5:00 PM (Malaysia Time).');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_locked_row_wins_over_stale_event_api_status(): void
    {
        $event = $this->openEvent();
        $this->fakeStaleOpenSnapshot($event);
        $event->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();

        $this->register(User::factory()->create(), $event)
            ->assertSessionHas('registration_error', 'This event is not open for registration.');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_student_can_register_again_after_cancelling(): void
    {
        $student = User::factory()->create();
        $event = $this->openEvent();
        Registration::factory()->forEvent($event)->for($student)->cancelled()->create();

        $this->register($student, $event)->assertSessionMissing('registration_error');

        $this->assertSame(2, Registration::where('user_id', $student->id)->count());
        $this->assertSame(1, Registration::where('user_id', $student->id)->active()->count());
    }

    private function fakeStaleOpenSnapshot(Event $event): void
    {
        $this->fakeCampusApis([
            'campus-api.test/api/v1/events/'.$event->id.'?*' => Http::response([
                'status' => 'S', 'timestamp' => now()->toIso8601String(), 'requestID' => 'T', 'message' => 'OK',
                'data' => [
                    'eventID' => $event->id, 'title' => $event->title, 'status' => 'published',
                    'isOpenForRegistration' => true, 'capacity' => 500,
                    'startAt' => '2027-01-10T02:00:00Z', 'registrationDeadline' => '2027-01-09T02:00:00Z',
                ],
            ]),
        ]);
    }
}
