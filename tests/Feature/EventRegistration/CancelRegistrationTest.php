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
use Tests\Feature\EventRegistration\Concerns\FakesCampusApis;
use Tests\TestCase;

class CancelRegistrationTest extends TestCase
{
    use FakesCampusApis;
    use RefreshDatabase;

    private User $student;

    private Event $event;

    private Registration $registration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-11 10:00:00 UTC');
        $this->fakeCampusApis();

        $this->student = User::factory()->create();
        $this->event = Event::factory()->published()->create([
            'start_at' => '2027-01-10 02:00:00',
            'end_at' => '2027-01-10 05:00:00',
            'registration_deadline' => '2027-01-09 02:00:00',
            'capacity' => 1,
        ]);
        $this->registration = Registration::factory()->forEvent($this->event)->for($this->student)->create();
    }

    public function test_student_cancels_own_registration_with_reason(): void
    {
        $this->actingAs($this->student)
            ->post(route('registrations.cancel', $this->registration), ['confirm_cancellation' => '1', 'cancellation_reason' => '  Clashes with a test.  '])
            ->assertRedirect(route('registrations.show', $this->registration))
            ->assertSessionHas('status', 'Your registration has been cancelled and your seat has been released.');

        $fresh = $this->registration->fresh();
        $this->assertSame(Registration::STATUS_CANCELLED, $fresh->status);
        $this->assertNull($fresh->active_marker);
        $this->assertSame('2026-12-11 10:00:00', $fresh->getRawOriginal('cancelled_at'));
        $this->assertSame('Clashes with a test.', $fresh->cancellation_reason);
        $this->assertSame($this->student->id, $fresh->cancelled_by);
    }

    public function test_cancellation_releases_the_seat_for_another_student(): void
    {
        $other = User::factory()->create();

        $this->actingAs($other)->post(route('events.registrations.store', $this->event), ['confirm_details' => '1'])
            ->assertSessionHas('registration_error', 'This event is fully booked.');

        $this->actingAs($this->student)->post(route('registrations.cancel', $this->registration), ['confirm_cancellation' => '1']);

        $this->actingAs($other)->post(route('events.registrations.store', $this->event), ['confirm_details' => '1'])
            ->assertSessionMissing('registration_error');

        $this->assertSame($other->id, $this->event->activeRegistrations()->sole()->user_id);
    }

    public function test_cancelling_twice_is_refused(): void
    {
        $this->actingAs($this->student)->post(route('registrations.cancel', $this->registration), ['confirm_cancellation' => '1']);

        $this->actingAs($this->student)
            ->post(route('registrations.cancel', $this->registration), ['confirm_cancellation' => '1'])
            ->assertSessionHas('registration_error', 'This registration has already been cancelled.');
    }

    public function test_cannot_cancel_after_event_has_started(): void
    {
        $this->travelTo('2027-01-10 03:00:00 UTC');

        $this->actingAs($this->student)
            ->post(route('registrations.cancel', $this->registration), ['confirm_cancellation' => '1'])
            ->assertSessionHas('registration_error', 'This registration can no longer be cancelled because the event has already started.');

        $this->assertTrue($this->registration->fresh()->isActive());
    }

    public function test_another_student_cannot_cancel_someone_elses_registration(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('registrations.cancel', $this->registration), ['confirm_cancellation' => '1'])
            ->assertNotFound();

        $this->assertTrue($this->registration->fresh()->isActive());
    }

    public function test_guest_cannot_cancel(): void
    {
        $this->post(route('registrations.cancel', $this->registration), ['confirm_cancellation' => '1'])->assertRedirect(route('login'));

        $this->assertTrue($this->registration->fresh()->isActive());
    }

    public function test_cancellation_reason_is_limited_to_255_characters(): void
    {
        $this->actingAs($this->student)
            ->post(route('registrations.cancel', $this->registration), ['confirm_cancellation' => '1', 'cancellation_reason' => str_repeat('a', 256)])
            ->assertSessionHasErrors('cancellation_reason');

        $this->assertTrue($this->registration->fresh()->isActive());
    }

    public function test_get_on_the_cancel_url_only_shows_the_confirmation_page(): void
    {
        $this->actingAs($this->student)
            ->get(route('registrations.cancel', $this->registration))
            ->assertOk()
            ->assertSee('CONFIRM CANCELLATION');

        $this->assertTrue($this->registration->fresh()->isActive());
    }
}
