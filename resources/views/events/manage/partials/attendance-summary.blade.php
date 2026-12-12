{{-- Module: Attendance Management (Module 3) | Author: Lee Wen Bin --}}
{{-- Added by Module 3 – Attendance API Integration. Data from the Attendance Information API over HTTP; never from Module 3 models directly. --}}
@if ($attendanceSummary !== null || $attendanceSummaryUnavailable)
    <section class="card attendance-api-summary" aria-label="Attendance summary">
        <div class="eyebrow">Attendance</div>
        <h2>Attendance summary</h2>

        @if ($attendanceSummaryUnavailable)
            <p class="card-note" role="status">
                {{ $attendanceSummaryMessage ?? 'Attendance figures are temporarily unavailable. Please try again in a moment.' }}
            </p>
        @else
            <div class="fact-grid attendance-api-figures">
                <div class="fact">
                    <span>Registered participants</span>
                    <strong>{{ $attendanceSummary['registeredCount'] }}</strong>
                </div>
                <div class="fact">
                    <span>Checked-in participants</span>
                    <strong>{{ $attendanceSummary['checkedInCount'] }}</strong>
                </div>
                <div class="fact">
                    <span>Remaining participants</span>
                    <strong>{{ $attendanceSummary['remainingCount'] }}</strong>
                </div>
                <div class="fact">
                    <span>Attendance percentage</span>
                    <strong>{{ rtrim(rtrim(number_format((float) $attendanceSummary['attendanceRate'], 1), '0'), '.') }}%</strong>
                </div>
            </div>
        @endif

        @if ($event->status === 'published')
            @can('manage', [App\Models\Attendance::class, $event])
                <div class="attendance-manage-actions">
                    <a href="{{ route('manage.events.attendance.index', $event) }}" class="btn btn-coral btn-attendance">
                        <svg class="btn-attendance-icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 11l3 3L22 4"/>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                        </svg>
                        <span>MANAGE ATTENDANCE</span>
                    </a>
                </div>
            @endcan
        @endif
    </section>
@elseif ($event->status === 'published')
    @can('manage', [App\Models\Attendance::class, $event])
        <section class="card attendance-manage-section" aria-label="Attendance management">
            <div class="eyebrow">Attendance</div>
            <h2>Attendance management</h2>
            <p class="card-note">Open the attendance dashboard for manual check-in, QR scanning and corrections.</p>
            <div class="attendance-manage-actions">
                <a href="{{ route('manage.events.attendance.index', $event) }}" class="btn btn-coral btn-attendance">
                    <svg class="btn-attendance-icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 11l3 3L22 4"/>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                    </svg>
                    <span>MANAGE ATTENDANCE</span>
                </a>
            </div>
        </section>
    @endcan
@endif
