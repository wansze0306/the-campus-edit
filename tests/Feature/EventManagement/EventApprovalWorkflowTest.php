<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Submit, approve, reject, publish and cancel over HTTP, including the
 * User Information API check performed when an event is submitted.
 */

namespace Tests\Feature\EventManagement;

use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Feature\EventManagement\Concerns\BuildsEvents;
use Tests\TestCase;

class EventApprovalWorkflowTest extends TestCase
{
    use BuildsEvents, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stubAttendanceInformationApi();
    }

    public function test_organiser_submits_and_administrator_approves(): void
    {
        $this->fakeUserInformationApi();
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);
        $admin = User::factory()->administrator()->create();
        $event = Event::factory()->forOrganisation($club)->create(['title' => 'Hackathon 2027']);

        $this->actingAs($rep)->post(route('manage.events.submit', $event))
            ->assertRedirect(route('manage.events.show', $event))
            ->assertSessionHas('status');
        $this->assertSame('pending_approval', $event->fresh()->status);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), "/api/v1/users/{$rep->id}")
            && $request->hasHeader('X-API-KEY', 'test-key')
            && $request->hasHeader('X-Request-ID')
            && filled($request['timestamp']));

        $this->actingAs($admin)->get(route('admin.approvals.index'))->assertOk()->assertSee('Hackathon 2027');

        $this->actingAs($admin)->post(route('manage.events.approve', $event), ['remarks' => 'Approved for January.'])
            ->assertRedirect(route('manage.events.show', $event));

        $event->refresh();
        $this->assertSame('published', $event->status);
        $this->assertNotNull($event->published_at);
        $this->assertDatabaseHas('event_approvals', [
            'event_id' => $event->id, 'action' => 'approved', 'reviewer_id' => $admin->id, 'remarks' => 'Approved for January.',
        ]);

        $this->actingAs($admin)->get(route('manage.events.show', $event))
            ->assertSee('Approved for January.')
            ->assertSee('Published');
    }

    public function test_submission_is_blocked_when_the_user_information_api_cannot_verify_the_organiser(): void
    {
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);
        $event = Event::factory()->forOrganisation($club)->create();

        $this->fakeUserInformationApi(forceRole: 'student');
        $this->actingAs($rep)->post(route('manage.events.submit', $event))
            ->assertSessionHas('error', 'The User Information service reports that this user does not have a permitted organiser role.');
        $this->assertSame('draft', $event->fresh()->status);

        Http::fake(['campus-api.test/*' => Http::failedConnection()]);
        $this->actingAs($rep)->post(route('manage.events.submit', $event))
            ->assertSessionHas('error', 'The User Information service is currently unavailable, so the user could not be verified. Please try again later.');
        $this->assertSame('draft', $event->fresh()->status);
        $this->assertSame(0, $event->approvals()->count());
    }

    public function test_rejection_requires_remarks_and_the_organiser_can_resubmit(): void
    {
        $this->fakeUserInformationApi();
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);
        $admin = User::factory()->administrator()->create();
        $event = Event::factory()->forOrganisation($club)->pendingApproval()->create();

        $this->actingAs($admin)->post(route('manage.events.reject', $event), ['remarks' => '  '])
            ->assertSessionHasErrors('remarks');
        $this->assertSame('pending_approval', $event->fresh()->status);

        $this->actingAs($admin)->post(route('manage.events.reject', $event), ['remarks' => 'Please add the speaker list.'])
            ->assertRedirect();
        $this->assertSame('rejected', $event->fresh()->status);

        $this->actingAs($rep)->get(route('manage.events.edit', $event))->assertOk()->assertSee('Please add the speaker list.');
        $this->actingAs($rep)->put(route('manage.events.update', $event), $this->validEventPayload(['title' => 'Revised Event']))->assertRedirect();
        $this->actingAs($rep)->post(route('manage.events.submit', $event))->assertRedirect();

        $this->assertSame('pending_approval', $event->fresh()->status);
        $this->assertSame(['submitted', 'rejected'], $event->approvals()->pluck('action')->take(2)->all());
    }

    public function test_only_administrators_can_approve_reject_or_publish(): void
    {
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);
        $pending = Event::factory()->forOrganisation($club)->pendingApproval()->create();
        $draft = Event::factory()->forOrganisation($club)->create();

        $this->actingAs($rep)->post(route('manage.events.approve', $pending))->assertForbidden();
        $this->actingAs($rep)->post(route('manage.events.reject', $pending), ['remarks' => 'No'])->assertForbidden();
        $this->actingAs($rep)->post(route('manage.events.publish', $draft))->assertForbidden();
        $this->actingAs($rep)->get(route('admin.approvals.index'))->assertForbidden();

        $this->assertSame('pending_approval', $pending->fresh()->status);
        $this->assertSame('draft', $draft->fresh()->status);
    }

    public function test_administrator_can_publish_a_draft_directly(): void
    {
        $admin = User::factory()->administrator()->create();
        $event = Event::factory()->internal()->create(['created_by' => $admin->id]);

        $this->actingAs($admin)->post(route('manage.events.publish', $event))->assertRedirect(route('manage.events.show', $event));

        $this->assertSame('published', $event->fresh()->status);
    }

    public function test_invalid_transitions_over_http_are_refused(): void
    {
        $admin = User::factory()->administrator()->create();
        $published = Event::factory()->published()->create();
        $draft = Event::factory()->create();

        $this->actingAs($admin)->post(route('manage.events.approve', $published))->assertForbidden();
        $this->actingAs($admin)->post(route('manage.events.publish', $published))->assertForbidden();
        $this->actingAs($admin)->post(route('manage.events.reject', $draft), ['remarks' => 'x'])->assertForbidden();

        $this->assertSame('published', $published->fresh()->status);
        $this->assertSame('draft', $draft->fresh()->status);
    }

    public function test_cancelling_requires_a_reason_and_is_final(): void
    {
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);
        $event = Event::factory()->forOrganisation($club)->published()->create();

        $this->actingAs($rep)->post(route('manage.events.cancel', $event), ['remarks' => ''])->assertSessionHasErrors('remarks');
        $this->assertSame('published', $event->fresh()->status);

        $this->actingAs($rep)->post(route('manage.events.cancel', $event), ['remarks' => 'Venue flooded.'])->assertRedirect();
        $this->assertSame('cancelled', $event->fresh()->status);
        $this->assertNotNull($event->fresh()->cancelled_at);

        $this->actingAs($rep)->post(route('manage.events.cancel', $event), ['remarks' => 'Again'])->assertForbidden();
        $this->actingAs($rep)->get(route('manage.events.show', $event))->assertOk()->assertSee('Venue flooded.');
    }

    public function test_action_buttons_follow_the_current_state(): void
    {
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);
        $admin = User::factory()->administrator()->create();
        $draft = Event::factory()->forOrganisation($club)->create();
        $pending = Event::factory()->forOrganisation($club)->pendingApproval()->create();

        $this->actingAs($rep)->get(route('manage.events.show', $draft))
            ->assertSee('SUBMIT FOR APPROVAL')->assertSee('EDIT EVENT')->assertDontSee('PUBLISH NOW')->assertDontSee('APPROVE AND PUBLISH');

        $this->actingAs($rep)->get(route('manage.events.show', $pending))
            ->assertDontSee('SUBMIT FOR APPROVAL')->assertDontSee('EDIT EVENT')->assertDontSee('APPROVE AND PUBLISH');

        $this->actingAs($admin)->get(route('manage.events.show', $pending))
            ->assertSee('APPROVE AND PUBLISH')
            ->assertSee('Approving publishes this event immediately.')
            ->assertSee('REJECT');

        $this->actingAs($admin)->get(route('manage.events.show', $draft))->assertSee('PUBLISH NOW');
    }
}
