<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Student attendance QR page. Issues a short-lived HMAC-signed token through
 * AttendanceQrTokenService (revoking earlier unused tokens). Completely
 * separate from the Phase 3 registration QR.
 */

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Registration;
use App\Services\Attendance\AttendanceQrCode;
use App\Services\Attendance\AttendanceQrTokenService;
use App\Services\Attendance\AttendanceTokenException;
use App\Services\Attendance\CheckInWindow;
use App\Services\Attendance\IssuedAttendanceToken;
use App\Support\CampusTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StudentAttendanceQrController extends Controller
{
    /**
     * GET /my/registrations/{registration}/attendance-qr
     */
    public function show(
        Registration $registration,
        AttendanceQrTokenService $tokens,
        AttendanceQrCode $qr,
        CheckInWindow $window,
    ): View {
        Gate::authorize('viewQr', [Attendance::class, $registration]);

        $registration->load(['event.venue:id,name', 'event.category:id,name', 'currentAttendance']);
        $registration->event->loadMissing('venue:id,name');

        [$issued, $error] = $this->tryIssue($tokens, $registration);

        return view('attendance.student.qr', [
            'registration' => $registration,
            'event' => $registration->event,
            'payload' => $issued?->payload,
            'expiresAt' => $issued?->expiresAt,
            'qrSvg' => $issued !== null ? $qr->svg($issued->payload) : null,
            'issueError' => $error,
            'windowOpen' => $window->isOpen($registration->event),
            'windowMessage' => $window->closedMessage($registration->event),
            'alreadyCheckedIn' => $registration->currentAttendance !== null,
            'ttlSeconds' => (int) config('attendance.qr_ttl_seconds', 120),
        ]);
    }

    /**
     * POST /my/registrations/{registration}/attendance-qr/refresh
     */
    public function refresh(
        Request $request,
        Registration $registration,
        AttendanceQrTokenService $tokens,
        AttendanceQrCode $qr,
    ): JsonResponse|RedirectResponse {
        Gate::authorize('viewQr', [Attendance::class, $registration]);

        [$issued, $error] = $this->tryIssue($tokens, $registration);

        if ($issued === null) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $error], 422);
            }

            return redirect()
                ->route('registrations.attendance-qr.show', $registration)
                ->with('error', $error);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'payload' => $issued->payload,
                'expiresAt' => $issued->expiresAt->toIso8601String(),
                'expiresAtUnix' => $issued->expiresAt->getTimestamp(),
                'serverNowUnix' => now('UTC')->getTimestamp(),
                'svg' => $qr->svg($issued->payload),
                'expiresLabel' => CampusTime::format($issued->expiresAt, 'g:i:s A').' MYT',
            ]);
        }

        return redirect()->route('registrations.attendance-qr.show', $registration);
    }

    /**
     * @return array{0: IssuedAttendanceToken|null, 1: string|null}
     */
    private function tryIssue(AttendanceQrTokenService $tokens, Registration $registration): array
    {
        try {
            return [$tokens->issue($registration, request()->user()), null];
        } catch (AttendanceTokenException $e) {
            return [null, $e->getMessage()];
        }
    }
}
