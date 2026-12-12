<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Organiser QR scanning: a scanner page, a read-only preview that never
 * consumes the token, and an explicit confirmation that records attendance
 * through QrAttendanceStrategy (HMAC verify → Registration API → atomic
 * consume → insert). Camera decoding with jsQR is reserved for Phase 4.6.
 */

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\QrCheckInRequest;
use App\Http\Requests\Attendance\QrScanPreviewRequest;
use App\Models\Attendance;
use App\Models\Event;
use App\Patterns\AttendanceStrategy\AttendanceRequest;
use App\Services\Attendance\AttendanceRecorder;
use App\Services\Attendance\CheckInWindow;
use App\Services\Attendance\ParticipantNames;
use App\Services\Attendance\QrScanPreview;
use App\Support\CampusTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class QrScanController extends Controller
{
    /**
     * GET /manage/events/{event}/attendance/scan
     */
    public function show(Event $event, CheckInWindow $window): View
    {
        Gate::authorize('manage', [Attendance::class, $event]);

        $event->load('venue:id,name');

        return view('attendance.manage.scan', [
            'event' => $event,
            'windowOpen' => $window->isOpen($event),
            'windowMessage' => $window->closedMessage($event),
            'isSecureContext' => request()->secure() || app()->environment('local'),
        ]);
    }

    /**
     * POST /manage/events/{event}/attendance/scan/preview
     *
     * Verifies the token and returns a participant preview. Does not consume.
     */
    public function preview(QrScanPreviewRequest $request, Event $event, QrScanPreview $preview): JsonResponse
    {
        $result = $preview->preview($event, $request->validated('token'));

        if (! $result->successful) {
            return response()->json([
                'ok' => false,
                'reason' => $result->reason,
                'message' => $result->message,
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'participant' => [
                'registrationId' => $result->registrationId,
                'registrationCode' => $result->registrationCode,
                'name' => $result->participantName,
                'tokenExpiresAt' => CampusTime::format($result->expiresAt, 'g:i:s A').' MYT',
            ],
        ]);
    }

    /**
     * POST /manage/events/{event}/attendance/scan/confirm
     *
     * Explicit confirmation: consumes the nonce once and records attendance.
     */
    public function confirm(
        QrCheckInRequest $request,
        Event $event,
        AttendanceRecorder $recorder,
        ParticipantNames $names,
    ): JsonResponse|RedirectResponse {
        $result = $recorder->forMethod(Attendance::METHOD_QR)->record(
            AttendanceRequest::qr($event, $request->user(), $request->validated('token'))
        );

        if (! $result->successful) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'reason' => $result->reason,
                    'message' => $result->message,
                ], 422);
            }

            return redirect()
                ->route('manage.events.attendance.scan', $event)
                ->with('error', $result->message);
        }

        $attendance = $result->attendance;
        $name = $names->name((int) $attendance->registration->user_id) ?? ParticipantNames::UNAVAILABLE;
        $message = "{$name} ({$attendance->registration->registration_code}) checked in at "
            .CampusTime::format($attendance->checked_in_at, 'g:i A').' MYT.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'attendance' => [
                    'id' => $attendance->id,
                    'checkedInAt' => CampusTime::format($attendance->checked_in_at, 'd M Y, g:i A').' MYT',
                    'method' => $attendance->methodLabel(),
                    'registrationCode' => $attendance->registration->registration_code,
                    'name' => $name,
                ],
            ]);
        }

        return redirect()
            ->route('manage.events.attendance.scan', $event)
            ->with('status', $message);
    }
}
