<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Participant list for the organisation that owns the event and for
 * administrators. Other users receive 404 (IDOR prevention).
 */

namespace App\Http\Controllers\EventRegistration;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use App\Support\RegistrationAvailability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ParticipantController extends Controller
{
    public const PER_PAGE = 25;

    /**
     * GET /manage/events/{event}/participants
     */
    public function index(Request $request, Event $event): View
    {
        Gate::authorize('viewParticipants', [Registration::class, $event]);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in([Registration::STATUS_REGISTERED, Registration::STATUS_CANCELLED])],
        ], [
            'status.in' => 'Please choose registered or cancelled participants.',
        ]);
        $status = $filters['status'] ?? null;

        $participants = $event->registrations()
            ->with('user:id,name,email')
            ->when($status, fn ($query, string $value) => $query->where('status', $value))
            ->orderBy('registered_at')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $event->loadCount([
            'registrations as active_registrations_count' => fn ($query) => $query->active(),
            'registrations as cancelled_registrations_count' => fn ($query) => $query->where('status', Registration::STATUS_CANCELLED),
        ]);

        return view('events.manage.participants', [
            'event' => $event,
            'participants' => $participants,
            'status' => $status,
            'availability' => RegistrationAvailability::for($event),
        ]);
    }
}
