<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Lifecycle actions. Each action is authorised by EventPolicy, then
 * delegated to the event's current state object (State pattern). The row
 * is locked during the change so two simultaneous requests cannot both
 * move the same event.
 */

namespace App\Http\Controllers\EventManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventManagement\EventDecisionRequest;
use App\Models\Event;
use App\Patterns\EventState\InvalidEventTransition;
use App\Services\EventManagement\OrganiserVerifier;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EventWorkflowController extends Controller
{
    public function submit(Request $request, Event $event, OrganiserVerifier $verifier): RedirectResponse
    {
        Gate::authorize('submit', $event);

        if ($error = $verifier->verifySubmitter($request->user()->id)) {
            return back()->with('error', $error);
        }

        return $this->transition($event, fn (Event $locked) => $locked->submit($request->user()),
            'Event submitted for approval. An administrator will review it.');
    }

    public function publish(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('publish', $event);

        return $this->transition($event, fn (Event $locked) => $locked->publish($request->user()),
            'Event published. It is now visible to students.');
    }

    public function approve(EventDecisionRequest $request, Event $event): RedirectResponse
    {
        return $this->transition($event, fn (Event $locked) => $locked->approve($request->user(), $request->remarks()),
            'Event approved and published.');
    }

    public function reject(EventDecisionRequest $request, Event $event): RedirectResponse
    {
        return $this->transition($event, fn (Event $locked) => $locked->reject($request->user(), (string) $request->remarks()),
            'Event rejected. The organiser can revise and resubmit it.');
    }

    public function cancel(EventDecisionRequest $request, Event $event): RedirectResponse
    {
        return $this->transition($event, fn (Event $locked) => $locked->cancel($request->user(), (string) $request->remarks()),
            'Event cancelled.');
    }

    /**
     * @param  Closure(Event): void  $action
     */
    private function transition(Event $event, Closure $action, string $success): RedirectResponse
    {
        try {
            DB::transaction(function () use ($event, $action) {
                $action(Event::query()->lockForUpdate()->findOrFail($event->id));
            });
        } catch (InvalidEventTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('manage.events.show', $event)->with('status', $success);
    }
}
