<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace App\Http\Controllers\EventManagement;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventApproval;
use App\Patterns\EventState\PendingApprovalState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        Gate::authorize('viewAny', Event::class);

        $user = $request->user();

        $counts = Event::query()
            ->manageableBy($user)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statuses = collect(Event::STATES)->map(fn (string $class) => [
            'label' => (new $class)->label(),
            'total' => (int) ($counts[(new $class)->name()] ?? 0),
        ]);

        return view('events.manage.dashboard', [
            'statuses' => $statuses,
            'totalEvents' => $statuses->sum('total'),
            'upcoming' => Event::query()->manageableBy($user)->published()->upcoming()
                ->with(['venue', 'category'])->orderBy('start_at')->limit(5)->get(),
            'needsAttention' => Event::query()->manageableBy($user)
                ->whereIn('status', $user->isAdministrator() ? [PendingApprovalState::NAME] : ['draft', 'rejected'])
                ->with(['organisation'])->oldest('updated_at')->limit(5)->get(),
            'activity' => EventApproval::query()
                ->whereHas('event', fn ($query) => $query->manageableBy($user))
                ->with(['event:id,title', 'reviewer:id,name'])
                ->latest('created_at')->latest('id')->limit(6)->get(),
            'organisation' => $user->organisation,
        ]);
    }
}
