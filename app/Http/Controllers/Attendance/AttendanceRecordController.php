<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Attendance records of one event, including voided (corrected)
 * check-ins, and the correction workflow. Corrections void the record
 * through AttendanceCorrectionService; nothing is ever deleted.
 */

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\CorrectAttendanceRequest;
use App\Models\Attendance;
use App\Models\Event;
use App\Services\Attendance\AttendanceCorrectionService;
use App\Services\Attendance\CheckInWindow;
use App\Services\Attendance\ParticipantNames;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AttendanceRecordController extends Controller
{
    public const PER_PAGE = 25;

    /**
     * GET /manage/events/{event}/attendance/records
     */
    public function index(Event $event, ParticipantNames $names, CheckInWindow $window): View
    {
        Gate::authorize('manage', [Attendance::class, $event]);

        $records = $event->attendances()
            ->with(['registration:id,registration_code,user_id', 'checkedInBy:id,name', 'voidedBy:id,name'])
            ->orderByDesc('attendances.checked_in_at')
            ->orderByDesc('attendances.id')
            ->paginate(self::PER_PAGE);

        return view('attendance.manage.records', [
            'event' => $event,
            'records' => $records,
            'names' => $names->many($records->getCollection()->pluck('registration.user_id')->unique()),
            'windowOpen' => $window->isOpen($event),
        ]);
    }

    /**
     * GET /manage/events/{event}/attendance/records/{attendance}/correct
     */
    public function edit(Event $event, Attendance $attendance, ParticipantNames $names, CheckInWindow $window): View
    {
        $this->ensureBelongsToEvent($event, $attendance);
        Gate::authorize('correct', $attendance);

        $attendance->load(['registration:id,registration_code,user_id,event_id', 'checkedInBy:id,name']);

        return view('attendance.manage.correct', [
            'event' => $event,
            'attendance' => $attendance,
            'participantName' => $names->name((int) $attendance->registration->user_id),
            'windowOpen' => $window->isOpen($event),
            'windowMessage' => $window->closedMessage($event),
        ]);
    }

    /**
     * POST /manage/events/{event}/attendance/records/{attendance}/correct
     */
    public function update(CorrectAttendanceRequest $request, Event $event, Attendance $attendance, AttendanceCorrectionService $corrections): RedirectResponse
    {
        $this->ensureBelongsToEvent($event, $attendance);

        $result = $corrections->void($attendance, $request->user(), $request->validated('void_reason'));
        $records = route('manage.events.attendance.records', $event);

        return $result->successful
            ? redirect()->to($records)->with('status', 'The check-in was corrected. The participant can now be checked in again.')
            : redirect()->to($records)->with('error', $result->message);
    }

    private function ensureBelongsToEvent(Event $event, Attendance $attendance): void
    {
        abort_unless((int) $attendance->registration?->event_id === (int) $event->id, 404);
    }
}
