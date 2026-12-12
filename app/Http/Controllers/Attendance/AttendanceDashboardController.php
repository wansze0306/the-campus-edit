<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Organiser attendance dashboard and participant list. Participants come
 * from the Registration Information API and names from the User
 * Information API (both over real HTTP); attendance from Module 3's table.
 */

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use App\Services\Attendance\CheckInWindow;
use App\Services\Attendance\EventAttendanceOverview;
use App\Services\Attendance\RegistrationDirectory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceDashboardController extends Controller
{
    /**
     * GET /manage/events/{event}/attendance
     */
    public function index(
        Request $request,
        Event $event,
        RegistrationDirectory $directory,
        EventAttendanceOverview $overview,
        CheckInWindow $window,
    ): View {
        Gate::authorize('manage', [Attendance::class, $event]);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([Registration::STATUS_REGISTERED, Registration::STATUS_CANCELLED])],
            'attendance' => ['nullable', Rule::in([EventAttendanceOverview::CHECKED_IN, EventAttendanceOverview::NOT_CHECKED_IN])],
            'page' => ['nullable', 'integer', 'min:1'],
        ], [
            'q.max' => 'Please search with at most 100 characters.',
            'status.in' => 'Please choose registered or cancelled participants.',
            'attendance.in' => 'Please choose checked in or not checked in.',
        ]);

        $event->load('venue:id,name');
        $registrations = $directory->forEvent($event);
        $participants = $registrations->isAvailable()
            ? $overview->participants($registrations, $filters, (int) ($filters['page'] ?? 1), $request->url())->withQueryString()
            : null;

        return view('attendance.manage.index', [
            'event' => $event,
            'registrations' => $registrations,
            'summary' => $overview->summary($event, $registrations),
            'participants' => $participants,
            'filters' => $filters,
            'windowOpen' => $window->isOpen($event),
            'windowOpensAt' => $window->opensAt($event),
            'windowMessage' => $window->closedMessage($event),
        ]);
    }
}
