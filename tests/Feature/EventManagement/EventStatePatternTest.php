<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Proves the State pattern: each status is a separate state object, valid
 * transitions move the Context and record history, invalid ones are refused.
 */

namespace Tests\Feature\EventManagement;

use App\Models\Event;
use App\Models\EventApproval;
use App\Models\User;
use App\Patterns\EventState\AbstractEventState;
use App\Patterns\EventState\CancelledState;
use App\Patterns\EventState\DraftState;
use App\Patterns\EventState\EventState;
use App\Patterns\EventState\InvalidEventTransition;
use App\Patterns\EventState\PendingApprovalState;
use App\Patterns\EventState\PublishedState;
use App\Patterns\EventState\RejectedState;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventStatePatternTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_status_maps_to_its_own_concrete_state_class(): void
    {
        $expected = [
            'draft' => DraftState::class,
            'pending_approval' => PendingApprovalState::class,
            'published' => PublishedState::class,
            'rejected' => RejectedState::class,
            'cancelled' => CancelledState::class,
        ];

        $this->assertSame($expected, Event::STATES);

        foreach ($expected as $status => $class) {
            $event = Event::factory()->make(['status' => $status]);

            $this->assertInstanceOf($class, $event->state());
            $this->assertInstanceOf(EventState::class, $event->state());
            $this->assertInstanceOf(AbstractEventState::class, $event->state());
            $this->assertSame($status, $event->state()->name());
        }
    }

    public function test_new_event_starts_as_draft(): void
    {
        $event = Event::factory()->create();

        $this->assertSame('draft', $event->fresh()->status);
        $this->assertInstanceOf(DraftState::class, $event->state());
    }

    public function test_full_approval_lifecycle_changes_state_and_records_history(): void
    {
        $organiser = User::factory()->clubRepresentative()->create();
        $admin = User::factory()->administrator()->create();
        $event = Event::factory()->create();

        $event->submit($organiser);
        $this->assertInstanceOf(PendingApprovalState::class, $event->state());
        $this->assertNotNull($event->submitted_at);

        $event->approve($admin, 'Looks good.');
        $this->assertInstanceOf(PublishedState::class, $event->state());
        $this->assertNotNull($event->published_at);

        $event->cancel($organiser, 'Speaker unavailable.');
        $this->assertInstanceOf(CancelledState::class, $event->state());
        $this->assertNotNull($event->cancelled_at);

        $history = $event->approvals()->get()->reverse()->values();
        $this->assertSame(
            [['submitted', 'draft', 'pending_approval'], ['approved', 'pending_approval', 'published'], ['cancelled', 'published', 'cancelled']],
            $history->map(fn (EventApproval $a) => [$a->action, $a->from_status, $a->to_status])->all()
        );
        $this->assertSame($admin->id, $history[1]->reviewer_id);
        $this->assertSame('Speaker unavailable.', $history[2]->remarks);
    }

    public function test_rejected_event_can_be_edited_and_resubmitted(): void
    {
        $organiser = User::factory()->clubRepresentative()->create();
        $admin = User::factory()->administrator()->create();
        $event = Event::factory()->create();

        $event->submit($organiser);
        $event->reject($admin, 'Missing speaker details.');

        $this->assertInstanceOf(RejectedState::class, $event->state());
        $this->assertTrue($event->state()->canEdit());
        $this->assertSame('Missing speaker details.', $event->latestRejection()->remarks);

        $event->submit($organiser);
        $this->assertInstanceOf(PendingApprovalState::class, $event->state());
    }

    public function test_administrator_can_publish_a_draft_directly(): void
    {
        $admin = User::factory()->administrator()->create();
        $event = Event::factory()->internal()->create(['created_by' => $admin->id]);

        $event->publish($admin);

        $this->assertSame('published', $event->fresh()->status);
        $this->assertDatabaseHas('event_approvals', ['event_id' => $event->id, 'action' => 'published', 'reviewer_id' => $admin->id]);
    }

    public function test_organiser_cannot_publish_or_approve_even_when_calling_the_state_directly(): void
    {
        $organiser = User::factory()->clubRepresentative()->create();

        $draft = Event::factory()->create();
        try {
            $draft->publish($organiser);
            $this->fail('An organiser was able to publish without approval.');
        } catch (AuthorizationException) {
            $this->assertSame('draft', $draft->fresh()->status);
        }

        $pending = Event::factory()->pendingApproval()->create();
        $this->expectException(AuthorizationException::class);
        $pending->approve($organiser);
    }

    public function test_rejection_and_cancellation_require_a_reason(): void
    {
        $admin = User::factory()->administrator()->create();

        $pending = Event::factory()->pendingApproval()->create();
        try {
            $pending->reject($admin, '   ');
            $this->fail('An event was rejected without remarks.');
        } catch (InvalidEventTransition) {
            $this->assertSame('pending_approval', $pending->fresh()->status);
        }

        $published = Event::factory()->published()->create();
        $this->expectException(InvalidEventTransition::class);
        $published->cancel($admin, '');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidTransitions(): array
    {
        return [
            'draft cannot be approved' => ['draft', 'approve'],
            'draft cannot be rejected' => ['draft', 'reject'],
            'draft cannot be cancelled' => ['draft', 'cancel'],
            'pending cannot be submitted again' => ['pending_approval', 'submit'],
            'pending cannot be published directly' => ['pending_approval', 'publish'],
            'published cannot be submitted' => ['published', 'submit'],
            'published cannot be approved again' => ['published', 'approve'],
            'published cannot be rejected' => ['published', 'reject'],
            'rejected cannot be approved' => ['rejected', 'approve'],
            'rejected cannot be published' => ['rejected', 'publish'],
            'rejected cannot be cancelled' => ['rejected', 'cancel'],
            'cancelled cannot be submitted' => ['cancelled', 'submit'],
            'cancelled cannot be approved' => ['cancelled', 'approve'],
            'cancelled cannot be published' => ['cancelled', 'publish'],
            'cancelled cannot be cancelled again' => ['cancelled', 'cancel'],
        ];
    }

    #[DataProvider('invalidTransitions')]
    public function test_invalid_transitions_are_refused_and_leave_the_event_unchanged(string $status, string $action): void
    {
        $admin = User::factory()->administrator()->create();
        $event = Event::factory()->create(['status' => $status]);

        $this->assertFalse($event->allows($action));

        try {
            match ($action) {
                'submit' => $event->submit($admin),
                'approve' => $event->approve($admin),
                'reject' => $event->reject($admin, 'Reason'),
                'publish' => $event->publish($admin),
                'cancel' => $event->cancel($admin, 'Reason'),
            };
            $this->fail("Transition {$action} from {$status} was allowed.");
        } catch (InvalidEventTransition $e) {
            $this->assertStringContainsString('cannot be', $e->getMessage());
        }

        $this->assertSame($status, $event->fresh()->status);
        $this->assertSame(0, $event->approvals()->count());
    }

    public function test_state_specific_behaviour(): void
    {
        $rows = [
            // status => [canEdit, canDelete, publiclyListed, visibleToServices, acceptsRegistrations]
            'draft' => [true, true, false, false, false],
            'pending_approval' => [false, false, false, false, false],
            'published' => [false, false, true, true, true],
            'rejected' => [true, true, false, false, false],
            'cancelled' => [false, false, false, true, false],
        ];

        foreach ($rows as $status => $expected) {
            $state = Event::factory()->make(['status' => $status])->state();

            $this->assertSame($expected, [
                $state->canEdit(),
                $state->canDelete(),
                $state->isPubliclyListed(),
                $state->isVisibleToServices(),
                $state->acceptsRegistrations(),
            ], "Unexpected behaviour for {$status}.");
        }
    }

    public function test_unknown_status_value_is_rejected(): void
    {
        $this->expectException(\UnexpectedValueException::class);

        Event::factory()->make(['status' => 'approved'])->state();
    }
}
