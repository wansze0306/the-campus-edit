<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace App\Http\Controllers\EventManagement;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventManagement\EventRequest;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Organisation;
use App\Models\Venue;
use App\Services\EventManagement\OrganiserVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Event::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(Event::STATES))],
            'category' => ['nullable', 'integer'],
        ]);

        $events = Event::query()
            ->manageableBy($request->user())
            ->with(['category', 'venue', 'organisation'])
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('title', 'like', "%{$search}%"))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->withStatus($status))
            ->when($filters['category'] ?? null, fn ($query, int $category) => $query->where('event_category_id', $category))
            ->orderByDesc('start_at')
            ->paginate(12)
            ->withQueryString();

        return view('events.manage.index', [
            'events' => $events,
            'filters' => $filters,
            'categories' => EventCategory::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => collect(Event::STATES)->map(fn (string $class) => (new $class)->label()),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Event::class);

        return view('events.manage.form', $this->formData($request, new Event));
    }

    public function store(EventRequest $request, OrganiserVerifier $verifier): RedirectResponse
    {
        $user = $request->user();

        if ($error = $verifier->verifySubmitter($user->id)) {
            return back()->withInput()->with('error', $error);
        }

        $event = new Event($request->eventData());
        $event->organisation_id = $user->isAdministrator()
            ? $request->validated('organisation_id')
            : $user->organisation_id;
        $event->creator()->associate($user);

        if ($banner = $request->file('banner')) {
            $event->banner_path = $this->storeBanner($banner);
        }

        $event->save();

        return redirect()
            ->route('manage.events.show', $event)
            ->with('status', 'Event saved as a draft. Submit it for approval when it is ready.');
    }

    public function show(Event $event): View
    {
        Gate::authorize('view', $event);

        $event->load(['category', 'venue', 'organisation', 'creator', 'approvals.reviewer']);

        return view('events.manage.show', ['event' => $event]);
    }

    public function edit(Request $request, Event $event): View
    {
        Gate::authorize('update', $event);

        return view('events.manage.form', $this->formData($request, $event));
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        $event->fill($request->eventData());

        if ($request->user()->isAdministrator()) {
            $event->organisation_id = $request->validated('organisation_id');
        }

        $oldBanner = $event->banner_path;

        if ($banner = $request->file('banner')) {
            $event->banner_path = $this->storeBanner($banner);
        } elseif ($request->validated('remove_banner')) {
            $event->banner_path = null;
        }

        $event->save();

        if ($oldBanner && $oldBanner !== $event->banner_path) {
            Storage::disk('public')->delete($oldBanner);
        }

        return redirect()->route('manage.events.show', $event)->with('status', 'Event details updated.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $event->delete();

        if ($event->banner_path) {
            Storage::disk('public')->delete($event->banner_path);
        }

        return redirect()->route('manage.events.index')->with('status', "Event \"{$event->title}\" deleted.");
    }

    /**
     * Uploaded banners get a random file name, so user-supplied names never
     * reach the file system.
     */
    private function storeBanner(UploadedFile $banner): string
    {
        return $banner->store('events', 'public');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request, Event $event): array
    {
        return [
            'event' => $event,
            'categories' => EventCategory::query()->active()->orderBy('name')->get(['id', 'name']),
            'venues' => Venue::query()->active()->orderBy('name')->get(['id', 'name', 'capacity']),
            'organisations' => $request->user()->isAdministrator()
                ? Organisation::query()->active()->orderBy('name')->get(['id', 'name'])
                : collect(),
        ];
    }
}
