<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Builds the organiser attendance dashboard: summary figures and the
 * participant list. Registrations come from the Registration Information
 * API (Module 2), names from the User Information API (Module 4), and
 * attendance from Module 3's own attendances table.
 */

namespace App\Services\Attendance;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

final class EventAttendanceOverview
{
    public const PER_PAGE = 25;

    public const CHECKED_IN = 'checked_in';

    public const NOT_CHECKED_IN = 'not_checked_in';

    public function __construct(private readonly ParticipantNames $names) {}

    public function summary(Event $event, EventRegistrationList $registrations): AttendanceSummary
    {
        $current = $registrations->isAvailable()
            ? Attendance::current()->whereIn('registration_id', $registrations->activeRegistrationIds())->get(['id', 'method'])
            : $event->attendances()->where('attendances.active_marker', true)->get(['attendances.id', 'attendances.method']);

        return AttendanceSummary::from(
            $registrations->registeredCount(),
            $current->count(),
            $current->where('method', Attendance::METHOD_MANUAL)->count(),
            $current->where('method', Attendance::METHOD_QR)->count(),
        );
    }

    /**
     * @param  array{q?: string|null, status?: string|null, attendance?: string|null}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function participants(EventRegistrationList $registrations, array $filters, int $page, string $path): LengthAwarePaginator
    {
        $rows = collect($registrations->registrations);
        $attendance = Attendance::current()
            ->whereIn('registration_id', $rows->pluck('registrationID')->map(fn ($id) => (int) $id))
            ->get()
            ->keyBy('registration_id');

        $rows = $rows->map(fn (array $row) => [
            'registrationID' => (int) $row['registrationID'],
            'registrationCode' => (string) $row['registrationCode'],
            'userID' => (int) $row['userID'],
            'status' => (string) $row['status'],
            'attendance' => $attendance->get((int) $row['registrationID']),
            'name' => null,
        ]);

        if (($filters['status'] ?? null) !== null) {
            $rows = $rows->where('status', $filters['status']);
        }

        if (($filters['attendance'] ?? null) === self::CHECKED_IN) {
            $rows = $rows->filter(fn (array $row) => $row['attendance'] !== null);
        } elseif (($filters['attendance'] ?? null) === self::NOT_CHECKED_IN) {
            $rows = $rows->filter(fn (array $row) => $row['attendance'] === null && $row['status'] === Registration::STATUS_REGISTERED);
        }

        $search = trim((string) ($filters['q'] ?? ''));

        if ($search !== '') {
            // Searching by name needs every name; the cache keeps repeated searches cheap.
            $rows = $rows->map(fn (array $row) => ['name' => $this->names->name($row['userID'])] + $row)
                ->filter(fn (array $row) => Str::contains($row['registrationCode'], $search, true)
                    || ($row['name'] !== null && Str::contains($row['name'], $search, true)));
        }

        $rows = $rows->values();
        $pageRows = $rows->forPage($page, self::PER_PAGE)
            ->map(fn (array $row) => ['name' => $row['name'] ?? $this->names->name($row['userID'])] + $row)
            ->values();

        return new LengthAwarePaginator($pageRows, $rows->count(), self::PER_PAGE, $page, ['path' => $path]);
    }
}
