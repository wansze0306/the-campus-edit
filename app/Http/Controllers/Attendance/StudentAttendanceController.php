<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Student "My Attendance" page: the signed-in student's own registrations
 * with attendance status. Students can only read their records; they cannot
 * change attendance.
 */

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StudentAttendanceController extends Controller
{
    /**
     * GET /my/attendance
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Registration::class);

        $registrations = $request->user()->registrations()
            ->with([
                'currentAttendance',
                'event' => fn ($query) => $query
                    ->select(['id', 'title', 'start_at', 'end_at', 'venue_id', 'event_category_id', 'banner_path', 'status'])
                    ->with(['venue:id,name', 'category:id,name']),
            ])
            ->latest('registered_at')
            ->latest('id')
            ->get();

        return view('attendance.student.index', [
            'registrations' => $registrations,
        ]);
    }
}
