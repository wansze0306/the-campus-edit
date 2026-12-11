<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Public event directory for guests and every signed-in role. Only
 * published events are ever listed or shown; any other event is a 404,
 * so drafts, pending, rejected and cancelled events cannot be discovered
 * by guessing IDs.
 */

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicEventController extends Controller
{
    public const PER_PAGE = 9;

    public const WHEN_UPCOMING = 'upcoming';

    public const WHEN_ALL = 'all';

    public function index(Request $request): View|Response
    {
        $validator = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:90', Rule::exists('event_categories', 'slug')],
            'when' => ['nullable', Rule::in([self::WHEN_UPCOMING, self::WHEN_ALL])],
            'page' => ['nullable', 'integer', 'min:1'],
        ], [
            'search.string' => 'The search must be plain text.',
            'search.max' => 'The search may not be longer than 100 characters.',
            'category.*' => 'The selected category does not exist.',
            'when.in' => 'Please choose upcoming or all published events.',
            'page.*' => 'The page number is not valid.',
        ]);

        $categories = EventCategory::query()
            ->whereHas('events', fn ($query) => $query->published())
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        if ($validator->fails()) {
            return response()->view('events.index', [
                'events' => null,
                'categories' => $categories,
                'filters' => ['search' => '', 'category' => null, 'when' => self::WHEN_UPCOMING],
                'filterErrors' => $validator->errors()->all(),
            ], 422);
        }

        $data = $validator->validated();
        $filters = [
            'search' => trim((string) ($data['search'] ?? '')),
            'category' => $data['category'] ?? null,
            'when' => $data['when'] ?? self::WHEN_UPCOMING,
        ];

        $events = $this->publishedEvents()
            ->when($filters['search'] !== '', fn ($query) => $query->where('title', 'like', '%'.$filters['search'].'%'))
            ->when($filters['category'], fn ($query, string $slug) => $query->whereHas('category', fn ($category) => $category->where('slug', $slug)))
            ->when(
                $filters['when'] === self::WHEN_UPCOMING,
                fn ($query) => $query->upcoming()->orderBy('start_at'),
                // Upcoming events first (soonest first), then past events (most recent first).
                fn ($query) => $query
                    ->orderByRaw('CASE WHEN start_at >= ? THEN 0 ELSE 1 END', [now()])
                    ->orderByRaw('CASE WHEN start_at >= ? THEN start_at END ASC', [now()])
                    ->orderByDesc('start_at'),
            )
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('events.index', [
            'events' => $events,
            'categories' => $categories,
            'filters' => $filters,
            'filterErrors' => [],
        ]);
    }

    public function show(Event $event): View
    {
        abort_unless($event->state()->isPubliclyListed(), 404);

        $event->load(['category:id,name,slug', 'venue:id,name,location', 'organisation:id,name']);

        $moreEvents = $this->publishedEvents()
            ->upcoming()
            ->whereKeyNot($event->id)
            ->where('event_category_id', $event->event_category_id)
            ->orderBy('start_at')
            ->limit(3)
            ->get();

        return view('events.show', ['event' => $event, 'moreEvents' => $moreEvents]);
    }

    /**
     * Published events with only the public columns of their relations, so
     * organisation contact details and approval history are never loaded.
     * The active registration count (added by Module 2 - Event Registration)
     * feeds the live OPEN / FULL / CLOSED / PAST badges without extra queries.
     */
    private function publishedEvents()
    {
        return Event::query()
            ->published()
            ->with(['category:id,name,slug', 'venue:id,name,location', 'organisation:id,name'])
            ->withCount(['registrations as active_registrations_count' => fn ($query) => $query->active()]);
    }
}
