<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Manual check-in: a review page (participant and event, eligibility) and
 * the confirmation POST. Recording always goes through the Strategy
 * pattern (AttendanceRecorder + ManualAttendanceStrategy), which verifies
 * the registration again and writes inside a locked transaction; the
 * controller never inserts attendance itself.
 */

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\ManualCheckInRequest;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use App\Patterns\AttendanceStrategy\AttendanceRequest;
use App\Patterns\EventState\PublishedState;
use App\Services\Attendance\AttendanceRecorder;
use App\Services\Attendance\CheckInWindow;
use App\Services\Attendance\ParticipantNames;
use App\Services\Attendance\RegistrationDirectory;
use App\Support\CampusTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ManualCheckInController extends Controller
{
    /**
     * GET /manage/events/{event}/attendance/check-in/{registrationId}
     */
    public function create(
        Event $event,
        int $registrationId,
        RegistrationDirectory $directory,
        ParticipantNames $names,
        CheckInWindow $window,
    ): View {
        Gate::authorize('manage', [Attendance::class, $event]);

        $event->load(['venue:id,name', 'category:id,name']);
        $registrations = $directory->forEvent($event);
        $registration = $registrations->isAvailable() ? $registrations->find($registrationId) : null;

        abort_if($registrations->isAvailable() && $registration === null, 404);

        $current = $registration !== null
            ? Attendance::current()->with('checkedInBy:id,name')->where('registration_id', $registrationId)->first()
            : null;

        $problems = array_values(array_filter([
            $registrations->isAvailable() ? null : 'The registration service is temporarily unavailable, so this participant cannot be verified right now.',
            $event->status === PublishedState::NAME ? null : 'Check-in is only available for published events.',
            $window->isOpen($event) ? null : $window->closedMessage($event),
            $registration !== null && $registration['status'] !== Registration::STATUS_REGISTERED ? 'This registration has been cancelled, so the participant cannot check in.' : null,
            $current !== null ? 'This participant has already checked in.' : null,
        ]));

        return view('attendance.manage.check-in', [
            'event' => $event,
            'registration' => $registration,
            'registrationId' => $registrationId,
            'participantName' => $registration !== null ? $names->name((int) $registration['userID']) : null,
            'current' => $current,
            'problems' => $problems,
        ]);
    }

    /**
     * POST /manage/events/{event}/attendance/check-in
     */
    public function store(ManualCheckInRequest $request, Event $event, AttendanceRecorder $recorder, ParticipantNames $names): RedirectResponse
    {
        $result = $recorder->forMethod(Attendance::METHOD_MANUAL)->record(
            AttendanceRequest::manual($event, $request->user(), (int) $request->validated('registration_id'))
        );

        $dashboard = route('manage.events.attendance.index', $event);

        if (! $result->successful) {
            return redirect()->to($dashboard)->with('error', $result->message);
        }

        $attendance = $result->attendance;
        $name = $names->name((int) $attendance->registration->user_id) ?? 'The participant';

        return redirect()->to($dashboard)->with(
            'status',
            "{$name} ({$attendance->registration->registration_code}) checked in at ".CampusTime::format($attendance->checked_in_at, 'g:i A').' MYT.'
        );
    }
}
