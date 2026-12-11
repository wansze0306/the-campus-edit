<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Chain of Responsibility: each handler checks one rule, forwards valid
 * requests and stops the chain on failure.
 * The clock is frozen at 11 Dec 2026 10:00 UTC (6:00 PM in Malaysia).
 */

namespace Tests\Feature\EventRegistration;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Patterns\RegistrationChain\AbstractRegistrationHandler;
use App\Patterns\RegistrationChain\CapacityHandler;
use App\Patterns\RegistrationChain\DeadlineHandler;
use App\Patterns\RegistrationChain\DuplicateHandler;
use App\Patterns\RegistrationChain\PublishedEventHandler;
use App\Patterns\RegistrationChain\RegistrationChainBuilder;
use App\Patterns\RegistrationChain\RegistrationDecision;
use App\Patterns\RegistrationChain\RegistrationHandler;
use App\Patterns\RegistrationChain\RegistrationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RegistrationChainTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-11 10:00:00', 'UTC'));
    }

    private function openEvent(array $attributes = []): Event
    {
        return Event::factory()->published()->create(array_merge([
            'start_at' => Carbon::parse('2027-01-10 02:00', 'UTC'),
            'end_at' => Carbon::parse('2027-01-10 05:00', 'UTC'),
            'registration_deadline' => Carbon::parse('2027-01-08 02:00', 'UTC'),
            'capacity' => 2,
        ], $attributes));
    }

    private function request(Event $event, ?User $user = null): RegistrationRequest
    {
        return new RegistrationRequest($user ?? User::factory()->create(), $event, now());
    }

    /** A handler that records that it was reached and always passes. */
    private function recordingHandler(): AbstractRegistrationHandler
    {
        return new class extends AbstractRegistrationHandler
        {
            public bool $reached = false;

            protected function check(RegistrationRequest $request): RegistrationDecision
            {
                $this->reached = true;

                return RegistrationDecision::pass();
            }
        };
    }

    public function test_published_handler_passes_published_events_to_the_next_handler(): void
    {
        $handler = new PublishedEventHandler;
        $handler->setNext($spy = $this->recordingHandler());

        $this->assertTrue($handler->handle($this->request($this->openEvent()))->passed);
        $this->assertTrue($spy->reached);
    }

    public function test_published_handler_stops_for_every_unpublished_state(): void
    {
        foreach (['create', 'pendingApproval', 'rejected', 'cancelled'] as $state) {
            $factory = Event::factory();
            $event = $state === 'create' ? $factory->create() : $factory->{$state}()->create();

            $handler = new PublishedEventHandler;
            $handler->setNext($spy = $this->recordingHandler());
            $decision = $handler->handle($this->request($event));

            $this->assertFalse($decision->passed, $state);
            $this->assertSame(RegistrationDecision::NOT_PUBLISHED, $decision->reason);
            $this->assertSame('This event is not open for registration.', $decision->message);
            $this->assertFalse($spy->reached, "The chain must stop for {$state} events.");
        }
    }

    public function test_deadline_handler_passes_before_the_deadline(): void
    {
        $handler = new DeadlineHandler;
        $handler->setNext($spy = $this->recordingHandler());

        $this->assertTrue($handler->handle($this->request($this->openEvent()))->passed);
        $this->assertTrue($spy->reached);
    }

    public function test_deadline_handler_stops_after_the_deadline_with_malaysia_time(): void
    {
        $event = $this->openEvent(['registration_deadline' => Carbon::parse('2026-12-11 09:00', 'UTC')]);
        $handler = new DeadlineHandler;
        $handler->setNext($spy = $this->recordingHandler());

        $decision = $handler->handle($this->request($event));

        $this->assertSame(RegistrationDecision::DEADLINE_PASSED, $decision->reason);
        $this->assertSame('Registration for this event closed on 11 Dec 2026, 5:00 PM (Malaysia Time).', $decision->message);
        $this->assertFalse($spy->reached);
    }

    public function test_deadline_handler_stops_once_the_event_has_started(): void
    {
        $event = $this->openEvent([
            'start_at' => Carbon::parse('2026-12-11 09:30', 'UTC'),
            'end_at' => Carbon::parse('2026-12-11 12:00', 'UTC'),
            'registration_deadline' => null,
        ]);

        $decision = (new DeadlineHandler)->handle($this->request($event));

        $this->assertSame(RegistrationDecision::EVENT_STARTED, $decision->reason);
        $this->assertSame('Registration is closed because this event has already started.', $decision->message);
    }

    public function test_deadline_handler_allows_events_without_a_deadline_until_they_start(): void
    {
        $event = $this->openEvent(['registration_deadline' => null]);

        $this->assertTrue((new DeadlineHandler)->handle($this->request($event))->passed);
    }

    public function test_duplicate_handler_stops_an_active_duplicate_but_allows_after_cancellation(): void
    {
        $event = $this->openEvent();
        $student = User::factory()->create();
        $registration = Registration::factory()->forEvent($event)->create(['user_id' => $student->id]);

        $handler = new DuplicateHandler;
        $handler->setNext($spy = $this->recordingHandler());
        $decision = $handler->handle($this->request($event, $student));

        $this->assertSame(RegistrationDecision::DUPLICATE, $decision->reason);
        $this->assertSame('You are already registered for this event.', $decision->message);
        $this->assertFalse($spy->reached);

        $registration->forceFill(['status' => Registration::STATUS_CANCELLED, 'active_marker' => null])->save();

        $this->assertTrue($handler->handle($this->request($event, $student))->passed);
        $this->assertTrue($spy->reached);
    }

    public function test_capacity_handler_counts_only_active_registrations(): void
    {
        $event = $this->openEvent(['capacity' => 2]);
        Registration::factory()->forEvent($event)->create();
        Registration::factory()->forEvent($event)->cancelled()->create();

        $handler = new CapacityHandler;
        $handler->setNext($spy = $this->recordingHandler());
        $this->assertTrue($handler->handle($this->request($event))->passed);
        $this->assertTrue($spy->reached);

        Registration::factory()->forEvent($event)->create();
        $decision = (new CapacityHandler)->handle($this->request($event));

        $this->assertSame(RegistrationDecision::CAPACITY_FULL, $decision->reason);
        $this->assertSame('This event is fully booked.', $decision->message);
    }

    public function test_builder_links_the_four_handlers_in_order(): void
    {
        $chain = (new RegistrationChainBuilder)->build();
        $order = [];

        for ($handler = $chain; $handler !== null; $handler = $this->nextOf($handler)) {
            $order[] = $handler::class;
        }

        $this->assertSame([PublishedEventHandler::class, DeadlineHandler::class, DuplicateHandler::class, CapacityHandler::class], $order);
    }

    public function test_complete_chain_passes_a_valid_request(): void
    {
        $decision = (new RegistrationChainBuilder)->build()->handle($this->request($this->openEvent()));

        $this->assertTrue($decision->passed);
        $this->assertNull($decision->reason);
    }

    public function test_complete_chain_reports_the_first_failing_rule_only(): void
    {
        // Cancelled, past the deadline and full: the Published handler fails first.
        $event = $this->openEvent(['capacity' => 1, 'registration_deadline' => Carbon::parse('2026-12-10 00:00', 'UTC')]);
        Registration::factory()->forEvent($event)->create();
        $event->forceFill(['status' => 'cancelled'])->save();

        $this->assertSame(RegistrationDecision::NOT_PUBLISHED, (new RegistrationChainBuilder)->build()->handle($this->request($event))->reason);

        // Published but past the deadline and full: the Deadline handler fails before Capacity.
        $event->forceFill(['status' => 'published'])->save();
        $this->assertSame(RegistrationDecision::DEADLINE_PASSED, (new RegistrationChainBuilder)->build()->handle($this->request($event))->reason);

        // Open but full: Capacity is reached last.
        $event->forceFill(['registration_deadline' => null])->save();
        $this->assertSame(RegistrationDecision::CAPACITY_FULL, (new RegistrationChainBuilder)->build()->handle($this->request($event))->reason);
    }

    private function nextOf(RegistrationHandler $handler): ?RegistrationHandler
    {
        $property = new \ReflectionProperty(AbstractRegistrationHandler::class, 'next');

        return $property->getValue($handler);
    }
}
