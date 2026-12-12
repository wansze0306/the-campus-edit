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
use App\Services\EventRegistration\ParticipantCsvExporter;
use App\Support\RegistrationAvailability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParticipantController extends Controller
{
    public const PER_PAGE = 25;

    /**
     * GET /manage/events/{event}/participants
     */
    public function index(Request $request, Event $event): View
    {
        Gate::authorize('viewParticipants', [Registration::class, $event]);

        $filters = $this->validatedFilters($request);
        $status = $filters['status'] ?? null;
        $q = $filters['q'] ?? null;

        $participants = $event->registrations()
            ->with('user:id,name,email')
            ->when($status, fn ($query, string $value) => $query->where('status', $value))
            ->when($q, function ($query, string $value): void {
                $like = '%'.addcslashes($value, '%_\\').'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('registration_code', 'like', $like)
                        ->orWhereHas('user', fn ($users) => $users->where('name', 'like', $like));
                });
            })
            ->orderBy('registered_at')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $event->loadCount([
            'registrations as total_registrations_count',
            'registrations as active_registrations_count' => fn ($query) => $query->active(),
            'registrations as cancelled_registrations_count' => fn ($query) => $query->where('status', Registration::STATUS_CANCELLED),
        ]);

        $active = (int) $event->active_registrations_count;
        $capacity = (int) $event->capacity;
        $registrationRate = $capacity > 0 ? round($active * 100 / $capacity, 1) : 0.0;

        return view('events.manage.participants', [
            'event' => $event,
            'participants' => $participants,
            'status' => $status,
            'q' => $q,
            'availability' => RegistrationAvailability::for($event),
            'registrationRate' => $registrationRate,
        ]);
    }

    /**
     * GET /manage/events/{event}/participants/export
     *
     * Exports all matching rows (not only the current page). Names come from
     * the User Information API over HTTP.
     */
    public function export(Request $request, Event $event, ParticipantCsvExporter $exporter): StreamedResponse
    {
        Gate::authorize('viewParticipants', [Registration::class, $event]);

        return $exporter->download($event, $this->validatedFilters($request));
    }

    /**
     * @return array{status?: string|null, q?: string|null}
     */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'status' => ['nullable', Rule::in([Registration::STATUS_REGISTERED, Registration::STATUS_CANCELLED])],
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'status.in' => 'Please choose registered or cancelled participants.',
        ]);
    }
}
