<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Exposes the Registration Information API (registrations of one event),
 * intended for Attendance Management (Module 3) and other modules. Only
 * events visible to services (published or cancelled) are answered, so
 * unpublished events stay hidden, as in the Event Information API.
 */

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RegistrationInfoResource;
use App\Models\Event;
use App\Models\Registration;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegistrationInfoController extends Controller
{
    /**
     * GET /api/v1/events/{eventID}/registrations
     */
    public function index(Request $request, int $eventId): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in([Registration::STATUS_REGISTERED, Registration::STATUS_CANCELLED])],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $event = Event::query()
            ->withCount(['registrations as active_registrations_count' => fn ($query) => $query->active()])
            ->find($eventId);

        if ($event === null || ! $event->state()->isVisibleToServices()) {
            return ApiResponse::fail("Event {$eventId} was not found.", 404);
        }

        $registrations = $event->registrations()
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('registered_at')
            ->orderBy('id')
            ->paginate((int) ($filters['perPage'] ?? 50));

        return ApiResponse::success([
            'event' => [
                'eventID' => $event->id,
                'title' => $event->title,
                'status' => $event->status,
                'capacity' => $event->capacity,
                'registeredCount' => $event->active_registrations_count,
                'remainingSeats' => $event->remainingSeats(),
            ],
            'registrations' => RegistrationInfoResource::collection($registrations->getCollection())->resolve($request),
            'pagination' => [
                'currentPage' => $registrations->currentPage(),
                'perPage' => $registrations->perPage(),
                'total' => $registrations->total(),
                'lastPage' => $registrations->lastPage(),
            ],
        ], $registrations->total() === 0 ? 'No registrations match the request.' : 'Registration information retrieved successfully.');
    }
}
