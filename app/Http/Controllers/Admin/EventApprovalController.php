<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Administrator approval queue.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventApproval;
use App\Patterns\EventState\PendingApprovalState;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventApprovalController extends Controller
{
    public function index(): View
    {
        Gate::authorize('review', Event::class);

        return view('admin.approvals.index', [
            'pending' => Event::query()
                ->withStatus(PendingApprovalState::NAME)
                ->with(['organisation', 'category', 'venue', 'creator'])
                ->oldest('submitted_at')
                ->get(),
            'decisions' => EventApproval::query()
                ->whereIn('action', [EventApproval::ACTION_APPROVED, EventApproval::ACTION_REJECTED])
                ->with(['event:id,title', 'reviewer:id,name'])
                ->latest('created_at')->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }
}
