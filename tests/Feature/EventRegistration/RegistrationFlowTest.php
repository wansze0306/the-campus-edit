<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Phase 3.1 registration experience: review step, explicit confirmation,
 * success page, confirmation download and the server-calculated actions.
 */

namespace Tests\Feature\EventRegistration;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\EventRegistration\Concerns\FakesCampusApis;
use Tests\TestCase;

class RegistrationFlowTest extends TestCase
{
    use FakesCampusApis;
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-11 10:00:00 UTC');
        $this->fakeCampusApis();
        $this->student = User::factory()->create(['name' => 'Aisha Tan', 'email' => 'aisha@student.test']);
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

    // 1. Opening the review page never creates a registration.
    public function test_review_page_get_does_not_create_a_registration(): void
    {
        $event = $this->openEvent();

        $this->actingAs($this->student)->get(route('events.registration.start', $event))->assertOk();
        $this->actingAs($this->student)->get(route('events.registration.start', $event))->assertOk();

        $this->assertDatabaseCount('registrations', 0);
        $this->assertSame([], $this->campusApiCalls, 'The review page must not call any web service.');
    }

    // 2. Guests are sent to the login page.
    public function test_guest_cannot_open_the_review_page(): void
    {
        $this->get(route('events.registration.start', $this->openEvent()))->assertRedirect(route('login'));
    }

    // 3. Student details come from the signed-in account.
    public function test_review_page_shows_event_details_account_details_and_policy(): void
    {
        $event = $this->openEvent();
        $event->load(['category', 'venue']);

        $this->actingAs($this->student)->get(route('events.registration.start', $event))
            ->assertOk()
            ->assertSee('REVIEW YOUR REGISTRATION')
            ->assertSee('Cloud Computing Workshop')
            ->assertSee($event->category->name)
            ->assertSee($event->venue->name)
            ->assertSee($event->organiserName())
            ->assertSee('Sunday, 10 Jan 2027')
            ->assertSee('10:00 AM')
            ->assertSee('09 Jan 2027, 10:00 AM')
            ->assertSee('Aisha Tan')
            ->assertSee('aisha@student.test')
            ->assertSee('REGISTRATION POLICY')
            ->assertSee('I confirm that the information above is correct.')
            ->assertSee('CONFIRM REGISTRATION')
            ->assertSee('BACK TO EVENT')
            ->assertSee('class="registration-review"', false)
            ->assertSee('name="confirm_details"', false)
            ->assertDontSee('name="name"', false)
            ->assertDontSee('name="email"', false);
    }

    // 4. The confirmation checkbox is required.
    public function test_registration_requires_explicit_confirmation(): void
    {
        $event = $this->openEvent();

        $this->actingAs($this->student)
            ->post(route('events.registrations.store', $event))
            ->assertRedirect(route('events.registration.start', $event))
            ->assertSessionHasErrors(['confirm_details' => 'Please confirm that the information above is correct.']);

        $this->assertDatabaseCount('registrations', 0);
    }

    // 5. Success redirects to the dedicated confirmation page.
    public function test_successful_registration_shows_the_success_page(): void
    {
        $event = $this->openEvent();

        $response = $this->actingAs($this->student)
            ->post(route('events.registrations.store', $event), ['confirm_details' => '1']);

        $registration = Registration::sole();
        $response->assertRedirect(route('registrations.success', $registration));

        $this->actingAs($this->student)->get(route('registrations.success', $registration))
            ->assertOk()
            ->assertSee('REGISTRATION SUCCESSFUL')
            ->assertSee("You're in", false)
            ->assertSee('Cloud Computing Workshop')
            ->assertSee($registration->registration_code)
            ->assertSee('Friday, 11 Dec 2026, 6:00 PM')
            ->assertSee('Sunday, 10 Jan 2027')
            ->assertSee('10:00 AM – 1:00 PM')
            ->assertSee($event->venue->name)
            ->assertSee('CONFIRMED')
            ->assertSee('class="registration-ticket registration-success"', false)
            ->assertSee('<svg', false)
            ->assertSee('VIEW MY REGISTRATIONS')
            ->assertSee('BACK TO EVENT')
            ->assertSee('DOWNLOAD CONFIRMATION');
    }

    // 6. The QR code still encodes only the public confirmation URL.
    public function test_qr_and_download_remain_safe(): void
    {
        $registration = Registration::factory()->for($this->student)->forEvent($this->openEvent())->create();

        $this->get('/registrations/verify/'.$registration->registration_code)
            ->assertOk()
            ->assertSee('A. T.')
            ->assertDontSee('Aisha Tan')
            ->assertDontSee('aisha@student.test');

        $download = $this->actingAs($this->student)->get(route('registrations.download', $registration));
        $download->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="campus-edit-'.strtolower($registration->registration_code).'.html"')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringContainsString($registration->registration_code, $download->getContent());
        $this->assertStringContainsString('<svg', $download->getContent());
        $this->assertStringNotContainsString('<script', $download->getContent());
        $this->assertStringNotContainsString('aisha@student.test', $download->getContent());

        $this->actingAs(User::factory()->create())->get(route('registrations.download', $registration))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('registrations.success', $registration))->assertNotFound();
    }

    public function test_success_page_of_a_cancelled_registration_redirects_to_its_record(): void
    {
        $registration = Registration::factory()->for($this->student)->forEvent($this->openEvent())->cancelled()->create();

        $this->actingAs($this->student)->get(route('registrations.success', $registration))
            ->assertRedirect(route('registrations.show', $registration));
        $this->actingAs($this->student)->get(route('registrations.download', $registration))->assertNotFound();
    }

    // 7. My Registrations groups real records into cards.
    public function test_my_registrations_shows_cards_in_the_right_sections(): void
    {
        $upcoming = $this->openEvent(['title' => 'Future Forum']);
        $past = $this->openEvent(['title' => 'Finished Fair', 'start_at' => '2026-11-01 02:00:00', 'end_at' => '2026-11-01 05:00:00', 'registration_deadline' => null]);
        $dropped = $this->openEvent(['title' => 'Dropped Talk']);
        $active = Registration::factory()->for($this->student)->forEvent($upcoming)->create();
        Registration::factory()->for($this->student)->forEvent($past)->create();
        $cancelled = Registration::factory()->for($this->student)->forEvent($dropped)->cancelled()->create();
        $upcoming->load('category');

        $response = $this->actingAs($this->student)->get(route('registrations.index'))->assertOk();

        $response->assertSeeInOrder(['Upcoming', 'Future Forum', 'Past', 'Finished Fair', 'Cancelled', 'Dropped Talk'])
            ->assertSee($upcoming->category->name)
            ->assertSee($active->registration_code)
            ->assertSee($cancelled->registration_code)
            ->assertSeeInOrder(['CONFIRMED', 'EVENT ENDED', 'CANCELLED'])
            ->assertSee('href="'.route('registrations.show', $active).'#qr"', false)
            ->assertSee('href="'.route('registrations.cancel.confirm', $active).'"', false)
            ->assertDontSee('href="'.route('registrations.cancel.confirm', $cancelled).'"', false)
            ->assertSee('registration-card-media', false);
    }

    // 8. A registered student sees VIEW MY REGISTRATION on the event page and the card.
    public function test_registered_student_sees_view_my_registration(): void
    {
        $event = $this->openEvent();
        $registration = Registration::factory()->for($this->student)->forEvent($event)->create();

        $this->actingAs($this->student)->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('VIEW MY REGISTRATION')
            ->assertSee('href="'.route('registrations.show', $registration).'"', false)
            ->assertDontSee('REGISTER NOW');

        $this->actingAs($this->student)->get(route('events.index'))
            ->assertOk()
            ->assertSee('directory-card-action is-registered">VIEW MY REGISTRATION', false);

        $this->actingAs($this->student)->get(route('events.registration.start', $event))
            ->assertRedirect(route('registrations.show', $registration));
    }

    // 9. Full events cannot be registered for.
    public function test_full_event_cannot_be_reviewed_or_registered(): void
    {
        $event = $this->openEvent(['capacity' => 1]);
        Registration::factory()->forEvent($event)->create();

        $this->actingAs($this->student)->get(route('events.show', $event))->assertSee('FULLY BOOKED')->assertDontSee('REGISTER NOW');
        $this->actingAs($this->student)->get(route('events.index'))->assertSee('directory-card-action is-full">FULLY BOOKED', false);
        $this->actingAs($this->student)->get(route('events.registration.start', $event))
            ->assertRedirect(route('events.show', $event).'#registration')
            ->assertSessionHas('registration_error', 'This event is fully booked.');
        $this->actingAs($this->student)->post(route('events.registrations.store', $event), ['confirm_details' => '1'])
            ->assertSessionHas('registration_error', 'This event is fully booked.');

        $this->assertSame(1, Registration::count());
    }

    public function test_every_action_state_is_calculated_from_the_database(): void
    {
        $this->openEvent(['title' => 'Open Event']);
        $this->openEvent(['title' => 'Closed Event', 'registration_deadline' => '2026-12-11 09:00:00']);
        $this->openEvent(['title' => 'Started Event', 'start_at' => '2026-12-11 09:00:00', 'end_at' => '2026-12-11 12:00:00', 'registration_deadline' => null]);
        $this->openEvent(['title' => 'Past Event', 'start_at' => '2026-11-01 02:00:00', 'end_at' => '2026-11-01 05:00:00', 'registration_deadline' => null]);
        $cancelledEvent = $this->openEvent(['title' => 'Cancelled Event']);
        Registration::factory()->for($this->student)->forEvent($cancelledEvent)->cancelled()->create();

        $this->actingAs($this->student)->get(route('events.index', ['when' => 'all']))
            ->assertOk()
            ->assertSee('directory-card-action is-register">REGISTER NOW', false)
            ->assertSee('directory-card-action is-closed">REGISTRATION CLOSED', false)
            ->assertSee('directory-card-action is-started">EVENT STARTED', false)
            ->assertSee('directory-card-action is-past">PAST EVENT', false)
            ->assertSee('directory-card-action is-cancelled">REGISTRATION CANCELLED', false);

        $this->actingAs($this->student)->get(route('events.show', $cancelledEvent))
            ->assertSee('REGISTRATION CANCELLED')
            ->assertSee('REGISTER AGAIN');
    }

    public function test_query_string_cannot_change_the_displayed_action(): void
    {
        $event = $this->openEvent(['capacity' => 1]);
        Registration::factory()->forEvent($event)->create();

        $this->actingAs($this->student)->get(route('events.show', ['event' => $event, 'status' => 'open', 'state' => 'register']))
            ->assertSee('FULLY BOOKED')
            ->assertDontSee('REGISTER NOW');
    }

    public function test_non_students_cannot_open_the_review_page(): void
    {
        $event = $this->openEvent();

        $this->actingAs(User::factory()->clubRepresentative()->create())
            ->get(route('events.registration.start', $event))
            ->assertRedirect(route('events.show', $event).'#registration')
            ->assertSessionMissing('registration_error');

        $page = $this->get(route('events.show', $event))->assertOk()->getContent();
        $this->assertSame(1, substr_count($page, 'Only student accounts can register for events.'));
    }

    // 10. Cancellation needs the explicit confirmation.
    public function test_cancellation_requires_confirmation(): void
    {
        $registration = Registration::factory()->for($this->student)->forEvent($this->openEvent())->create();

        $this->actingAs($this->student)->get(route('registrations.cancel.confirm', $registration))
            ->assertOk()
            ->assertSee('Cloud Computing Workshop')
            ->assertSee('Sunday, 10 Jan 2027, 10:00 AM')
            ->assertSee('Your reserved seat will be released immediately to other students.')
            ->assertSee('only if seats are still available')
            ->assertSee('KEEP MY REGISTRATION')
            ->assertSee('CONFIRM CANCELLATION');

        $this->actingAs($this->student)->post(route('registrations.cancel', $registration))
            ->assertRedirect(route('registrations.cancel.confirm', $registration))
            ->assertSessionHasErrors('confirm_cancellation');

        $this->assertTrue($registration->fresh()->isActive());
    }

    // 11. Keeping the registration changes nothing.
    public function test_keeping_the_registration_preserves_it(): void
    {
        $registration = Registration::factory()->for($this->student)->forEvent($this->openEvent())->create();

        $this->actingAs($this->student)->get(route('registrations.cancel.confirm', $registration))
            ->assertSee('KEEP MY REGISTRATION', false)
            ->assertSee('href="'.route('registrations.show', $registration).'"', false);
        $this->actingAs($this->student)->get(route('registrations.show', $registration))->assertOk()->assertSee('<svg', false);

        $fresh = $registration->fresh();
        $this->assertTrue($fresh->isActive());
        $this->assertNull($fresh->cancelled_at);
    }

    public function test_cancellation_page_is_refused_for_others_and_after_the_event_starts(): void
    {
        $registration = Registration::factory()->for($this->student)->forEvent($this->openEvent())->create();

        $this->actingAs(User::factory()->create())->get(route('registrations.cancel.confirm', $registration))->assertNotFound();

        $this->travelTo('2027-01-10 03:00:00 UTC');
        $this->actingAs($this->student)->get(route('registrations.cancel.confirm', $registration))
            ->assertRedirect(route('registrations.show', $registration))
            ->assertSessionHas('registration_error');
    }

    // 12 and 13. Confirmed cancellation releases the seat and keeps the history.
    public function test_confirmed_cancellation_releases_capacity_and_keeps_history(): void
    {
        $event = $this->openEvent(['title' => 'Tight Workshop', 'capacity' => 1]);
        $registration = Registration::factory()->for($this->student)->forEvent($event)->create();
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('events.index'))->assertSee('directory-card-action is-full">FULLY BOOKED', false);

        $this->actingAs($this->student)
            ->post(route('registrations.cancel', $registration), ['confirm_cancellation' => '1', 'cancellation_reason' => 'Timetable clash'])
            ->assertRedirect(route('registrations.show', $registration));

        $this->actingAs($other)->get(route('events.index'))->assertSee('directory-card-action is-register">REGISTER NOW', false);
        $this->actingAs($other)->post(route('events.registrations.store', $event), ['confirm_details' => '1'])->assertSessionMissing('registration_error');

        $history = $registration->fresh();
        $this->assertSame(Registration::STATUS_CANCELLED, $history->status);
        $this->assertSame('Timetable clash', $history->cancellation_reason);
        $this->assertSame(2, Registration::where('event_id', $event->id)->count());

        $this->actingAs($this->student)->get(route('registrations.index'))
            ->assertSeeInOrder(['Cancelled', 'Tight Workshop', $registration->registration_code]);
        $this->actingAs($this->student)->get(route('events.show', $event))
            ->assertSee('FULLY BOOKED');
    }
}
