<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Exposes the Attendance Information API for Module 1 (organiser event
 * detail) and other modules. registeredCount comes from the Registration
 * Information API over real HTTP (never invented locally). Active
 * attendance rows come from Eloquent; voided rows are excluded.
 */

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceInfoResource;
use App\Models\Event;
use App\Services\Api\RegistrationServiceClient;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceInfoController extends Controller
{
    /**
     * GET /api/v1/events/{eventID}/attendance
     */
    public function index(Request $request, int $eventId, RegistrationServiceClient $registrations): JsonResponse
    {
        $filters = $request->validate([
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $event = Event::query()->find($eventId);

        if ($event === null || ! $event->state()->isVisibleToServices()) {
            return ApiResponse::fail("Event {$eventId} was not found.", 404);
        }

        // registeredCount must come from Module 2 over real HTTP (outside any lock).
        $registrationResult = $registrations->getEventRegistrations($eventId, ['perPage' => 1, 'page' => 1]);

        if ($registrationResult->isError() || ! $registrationResult->isSuccess()) {
            return ApiResponse::error(
                'The Registration Information service is currently unavailable.',
                503
            );
        }

        $registeredCount = isset($registrationResult->data['event']['registeredCount'])
            ? (int) $registrationResult->data['event']['registeredCount']
            : null;

        if ($registeredCount === null) {
            return ApiResponse::error(
                'The Registration Information service returned an incomplete response.',
                503
            );
        }

        $perPage = (int) ($filters['perPage'] ?? 50);
        $attendances = $event->attendances()
            ->where('attendances.active_marker', true)
            ->with(['registration:id,registration_code,user_id'])
            ->orderByDesc('attendances.checked_in_at')
            ->orderByDesc('attendances.id')
            ->paginate($perPage);

        $checkedInCount = $attendances->total();
        $remainingCount = max(0, $registeredCount - $checkedInCount);
        $attendanceRate = $registeredCount > 0
            ? round($checkedInCount * 100 / $registeredCount, 1)
            : 0.0;

        return ApiResponse::success([
            'event' => [
                'eventID' => $event->id,
                'title' => $event->title,
                'status' => $event->status,
                'capacity' => $event->capacity,
            ],
            'summary' => [
                'registeredCount' => $registeredCount,
                'checkedInCount' => $checkedInCount,
                'remainingCount' => $remainingCount,
                'attendanceRate' => $attendanceRate,
            ],
            'attendances' => AttendanceInfoResource::collection($attendances->getCollection())->resolve($request),
            'pagination' => [
                'currentPage' => $attendances->currentPage(),
                'perPage' => $attendances->perPage(),
                'total' => $attendances->total(),
                'lastPage' => $attendances->lastPage(),
            ],
        ], $checkedInCount === 0 ? 'No attendance records match the request.' : 'Attendance information retrieved successfully.');
    }
}
