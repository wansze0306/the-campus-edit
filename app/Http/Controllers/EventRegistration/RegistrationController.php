<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Student registration pages: review, confirmation, success, cancellation
 * and personal registration history.
 *
 * Every GET page only reads data. A registration is created only by the
 * explicit confirmation POST from the review page, and cancelled only by
 * the explicit confirmation POST from the cancellation page; both are
 * protected by the CSRF token, authorised on the server by
 * RegistrationPolicy and carried out by RegistrationService.
 */

namespace App\Http\Controllers\EventRegistration;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventRegistration\CancelRegistrationRequest;
use App\Http\Requests\EventRegistration\StoreRegistrationRequest;
use App\Models\Event;
use App\Models\Registration;
use App\Services\EventRegistration\RegistrationQrCode;
use App\Services\EventRegistration\RegistrationService;
use App\Support\RegistrationAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    /**
     * GET /events/{event}/register - step 2, registration review (signed-in only).
     * Guests are sent to the login page first and come back here.
     */
    public function start(Request $request, Event $event): View|RedirectResponse
    {
        $user = $request->user();
        $latest = RegistrationAction::latestRegistrations($user, [$event->id])[$event->id] ?? null;
        $action = RegistrationAction::for($event, $user, $latest);

        if ($action?->state === RegistrationAction::REGISTERED) {
            return redirect()->route('registrations.show', $action->registration)
                ->with('status', 'You are already registered for this event.');
        }

        if ($action?->state === RegistrationAction::STUDENTS_ONLY) {
            return redirect()->to(route('events.show', $event).'#registration');
        }

        if ($action === null || ! $action->canRegister) {
            return redirect()->to(route('events.show', $event).'#registration')
                ->with('registration_error', $this->unavailableMessage($action));
        }

        $event->load(['category:id,name', 'venue:id,name,location', 'organisation:id,name']);

        return view('registrations.review', ['event' => $event, 'user' => $user, 'action' => $action]);
    }

    /**
     * POST /events/{event}/registrations - explicit confirmation from the review page.
     */
    public function store(StoreRegistrationRequest $request, Event $event, RegistrationService $registrations): RedirectResponse
    {
        $outcome = $registrations->register($request->user(), $event->id);

        if (! $outcome->successful) {
            return redirect()->to(route('events.show', $event).'#registration')
                ->with('registration_error', $outcome->message);
        }

        return redirect()->route('registrations.success', $outcome->registration);
    }

    /**
     * GET /my/registrations/{registration}/confirmed - step 3, registration successful.
     */
    public function success(Registration $registration, RegistrationQrCode $qr): View|RedirectResponse
    {
        Gate::authorize('view', $registration);

        if (! $registration->isActive()) {
            return redirect()->route('registrations.show', $registration);
        }

        $registration->load(['event.venue:id,name,location', 'event.category:id,name', 'event.organisation:id,name']);

        return view('registrations.success', [
            'registration' => $registration,
            'qrSvg' => $qr->svg($registration),
        ]);
    }

    /**
     * GET /my/registrations/{registration}/download - self-contained HTML
     * confirmation for the owner only (no scripts or external files).
     */
    public function download(Registration $registration, RegistrationQrCode $qr): Response
    {
        Gate::authorize('view', $registration);
        abort_unless($registration->isActive(), 404);

        $registration->load(['event.venue:id,name,location', 'event.category:id,name', 'event.organisation:id,name', 'user:id,name']);

        $html = view('registrations.download', [
            'registration' => $registration,
            'qrSvg' => $qr->svg($registration, 240),
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="campus-edit-'.Str::lower($registration->registration_code).'.html"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src data:",
        ]);
    }

    /**
     * GET /my/registrations
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Registration::class);

        // currentAttendance eager-load added by Module 3 - Attendance Management (Lee Wen Bin).
        $registrations = $request->user()->registrations()
            ->with([
                'currentAttendance',
                'event' => fn ($query) => $query
                    ->select(['id', 'title', 'start_at', 'end_at', 'venue_id', 'event_category_id', 'banner_path', 'status'])
                    ->with(['venue:id,name', 'category:id,name']),
            ])
            ->latest('registered_at')
            ->latest('id')
            ->get();

        // A calendar view: upcoming soonest first, past most recent first,
        // cancelled by most recent cancellation.
        $now = now();
        $groups = [
            'upcoming' => $registrations->filter(fn (Registration $r) => $r->isActive() && $r->event->end_at->greaterThan($now))->sortBy(fn (Registration $r) => $r->event->start_at->getTimestamp())->values(),
            'past' => $registrations->filter(fn (Registration $r) => $r->isActive() && $r->event->end_at->lessThanOrEqualTo($now))->sortByDesc(fn (Registration $r) => $r->event->start_at->getTimestamp())->values(),
            'cancelled' => $registrations->reject(fn (Registration $r) => $r->isActive())->sortByDesc(fn (Registration $r) => $r->cancelled_at?->getTimestamp() ?? 0)->values(),
        ];

        return view('registrations.index', ['groups' => $groups, 'total' => $registrations->count()]);
    }

    /**
     * GET /my/registrations/{registration}
     */
    public function show(Registration $registration, RegistrationQrCode $qr): View
    {
        Gate::authorize('view', $registration);

        // currentAttendance eager-load added by Module 3 - Attendance Management (Lee Wen Bin).
        $registration->load(['event.venue:id,name,location', 'event.category:id,name', 'event.organisation:id,name', 'currentAttendance']);

        return view('registrations.show', [
            'registration' => $registration,
            'qrSvg' => $registration->isActive() ? $qr->svg($registration) : null,
        ]);
    }

    /**
     * GET /my/registrations/{registration}/cancel - cancellation confirmation (reads only).
     */
    public function confirmCancel(Registration $registration): View|RedirectResponse
    {
        Gate::authorize('cancel', $registration);

        $registration->load(['event.venue:id,name']);

        if (! $registration->isActive()) {
            return redirect()->route('registrations.show', $registration)
                ->with('registration_error', 'This registration has already been cancelled.');
        }

        if (! $registration->event->start_at->isFuture()) {
            return redirect()->route('registrations.show', $registration)
                ->with('registration_error', 'This registration can no longer be cancelled because the event has already started.');
        }

        // Module 3 - Attendance Management (added by Module 3): block the cancel page after check-in.
        if ($registration->currentAttendance()->exists()) {
            return redirect()->route('registrations.show', $registration)
                ->with('registration_error', 'This registration cannot be cancelled because you have already checked in.');
        }

        return view('registrations.cancel', ['registration' => $registration]);
    }

    /**
     * POST /my/registrations/{registration}/cancel - explicit confirmation from the cancellation page.
     */
    public function cancel(CancelRegistrationRequest $request, Registration $registration, RegistrationService $registrations): RedirectResponse
    {
        $outcome = $registrations->cancel($registration, $request->user(), $request->validated('cancellation_reason'));

        return redirect()->route('registrations.show', $registration)
            ->with($outcome->successful ? 'status' : 'registration_error', $outcome->successful
                ? 'Your registration has been cancelled and your seat has been released.'
                : $outcome->message);
    }

    private function unavailableMessage(?RegistrationAction $action): string
    {
        return match ($action?->state) {
            RegistrationAction::FULL => 'This event is fully booked.',
            RegistrationAction::CLOSED => 'Registration for this event has closed.',
            RegistrationAction::STARTED => 'Registration is closed because this event has already started.',
            RegistrationAction::STUDENTS_ONLY => 'Only student accounts can register for events.',
            RegistrationAction::PAST => 'This event has ended. Registration is no longer available.',
            default => 'This event is not open for registration.',
        };
    }
}
