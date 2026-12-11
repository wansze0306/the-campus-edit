<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Exposes the Event Information API consumed by Event Registration
 * (Module 2) and other modules. Only events whose state is visible to
 * services (published or cancelled) are returned; drafts, pending and
 * rejected events never leave Module 1.
 */

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventInfoResource;
use App\Models\Event;
use App\Patterns\EventState\CancelledState;
use App\Patterns\EventState\PublishedState;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventInfoController extends Controller
{
    private const SERVICE_STATUSES = [PublishedState::NAME, CancelledState::NAME];

    /**
     * GET /api/v1/events
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(self::SERVICE_STATUSES)],
            'category' => ['nullable', 'string', 'max:90', 'exists:event_categories,slug'],
            'organisationID' => ['nullable', 'integer', 'min:1'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'upcoming' => ['nullable', 'boolean'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $events = Event::query()
            ->with(['category', 'venue', 'organisation'])
            ->withStatus($filters['status'] ?? PublishedState::NAME)
            ->when($filters['category'] ?? null, fn ($query, string $slug) => $query->whereRelation('category', 'slug', $slug))
            ->when($filters['organisationID'] ?? null, fn ($query, int $id) => $query->where('organisation_id', $id))
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->where('start_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->where('start_at', '<=', $to))
            ->when($request->boolean('upcoming'), fn ($query) => $query->upcoming())
            ->orderBy('start_at')
            ->orderBy('id')
            ->paginate((int) ($filters['perPage'] ?? 15));

        return ApiResponse::success([
            'events' => EventInfoResource::collection($events->getCollection())->resolve($request),
            'pagination' => [
                'currentPage' => $events->currentPage(),
                'perPage' => $events->perPage(),
                'total' => $events->total(),
                'lastPage' => $events->lastPage(),
            ],
        ], $events->total() === 0 ? 'No events match the request.' : 'Event list retrieved successfully.');
    }

    /**
     * GET /api/v1/events/{eventID}
     */
    public function show(Request $request, int $eventId): JsonResponse
    {
        $event = Event::query()->with(['category', 'venue', 'organisation'])->find($eventId);

        if ($event === null || ! $event->state()->isVisibleToServices()) {
            return ApiResponse::fail("Event {$eventId} was not found.", 404);
        }

        return ApiResponse::success(
            (new EventInfoResource($event))->resolve($request),
            'Event information retrieved successfully.'
        );
    }
}
