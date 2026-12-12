{{-- Module: Attendance Management (Module 3) | Author: Lee Wen Bin --}}
@extends('layouts.app')

@section('title', 'Attendance — '.$event->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/attendance.css') }}">
@endpush

@section('content')

    @include('attendance.manage.partials.header', ['heading' => 'Attendance'])

    <section class="attendance-event" aria-label="Event">
        <div>
            <div class="eyebrow">Event</div>
            <h2>{{ $event->title }}</h2>
            <p>
                {{ $event->start_at->campus()->format('l, d M Y · g:i A') }} – {{ $event->end_at->campus()->format($event->end_at->campus()->isSameDay($event->start_at->campus()) ? 'g:i A' : 'd M Y, g:i A') }} (MYT)
                · {{ $event->venue?->name }}
            </p>
        </div>
        <div class="attendance-window">
            <div class="eyebrow">Check-in window</div>
            @if ($event->status !== 'published')
                <strong><span class="attendance-badge is-cancelled">Not published</span></strong>
                <p>Check-in is only available for published events.</p>
            @elseif ($windowOpen)
                <strong><span class="attendance-badge is-in">Open now</span></strong>
                <p>Open from {{ $windowOpensAt->campus()->format('d M Y, g:i A') }} until the event ends at {{ $event->end_at->campus()->format('d M Y, g:i A') }} (MYT).</p>
            @else
                <strong><span class="attendance-badge">Closed</span></strong>
                <p>{{ $windowMessage }}</p>
            @endif
        </div>
    </section>

    <section class="attendance-figures" aria-label="Attendance summary">
        <div><span class="status-with-icon">@include('partials.icon', ['name' => 'users', 'size' => 14]) Registered participants</span><strong>{{ $summary->registered ?? '—' }}</strong></div>
        <div><span class="status-with-icon">@include('partials.icon', ['name' => 'check', 'size' => 14]) Checked-in participants</span><strong>{{ $summary->checkedIn }}</strong></div>
        <div><span class="status-with-icon">@include('partials.icon', ['name' => 'ticket', 'size' => 14]) Remaining participants</span><strong>{{ $summary->remaining ?? '—' }}</strong></div>
        <div class="is-rate">
            <span class="status-with-icon">@include('partials.icon', ['name' => 'sparkles', 'size' => 14]) Attendance percentage</span>
            <strong>{{ $summary->rateLabel() }}</strong>
            <div class="attendance-meter" aria-hidden="true"><i style="width: {{ min(100, $summary->rate ?? 0) }}%"></i></div>
        </div>
    </section>

    <section class="attendance-figures attendance-method-figures" aria-label="Check-in methods">
        <div><span class="status-with-icon">@include('partials.icon', ['name' => 'check-square', 'size' => 14]) Manual check-ins</span><strong>{{ $summary->manualCount }}</strong></div>
        <div><span class="status-with-icon">@include('partials.icon', ['name' => 'qr', 'size' => 14]) QR check-ins</span><strong>{{ $summary->qrCount }}</strong></div>
        <div class="attendance-quick-links">
            <span>Quick links</span>
            <strong>
                <a href="{{ route('manage.events.attendance.index', $event) }}#participant-list" class="link-with-icon">@include('partials.icon', ['name' => 'check', 'size' => 13]) Manual check-in</a>
                · <a href="{{ route('manage.events.attendance.scan', $event) }}" class="link-with-icon">@include('partials.icon', ['name' => 'scan', 'size' => 13]) QR scanner</a>
                · <a href="{{ route('manage.events.attendance.records', $event) }}" class="link-with-icon">@include('partials.icon', ['name' => 'eye', 'size' => 13]) Records</a>
            </strong>
        </div>
    </section>

    {{-- Visible scroll target for Manual check-in tab + Quick Link (must not be an empty zero-height div). --}}
    <section id="participant-list" class="attendance-manual-section" aria-labelledby="participant-list-heading">
        <div class="attendance-manual-head">
            <div>
                <div class="eyebrow">Manual check-in</div>
                <h2 id="participant-list-heading">Participants</h2>
                <p class="attendance-hint">Review a registered participant, then confirm check-in. QR scanning is on the QR scanner tab.</p>
            </div>
        </div>

        @if ($registrations->status === 'unavailable')
            <div class="attendance-notice is-error" role="alert">
                The registration service is temporarily unavailable, so the participant list cannot be shown right now. Please try again in a moment.
            </div>
        @elseif ($registrations->status === 'not_found')
            <div class="attendance-notice" role="status">
                Participants appear here once the event is published and open to registration.
            </div>
        @else
            <form method="GET" action="{{ route('manage.events.attendance.index', $event) }}#participant-list" class="toolbar" role="search">
                <div class="form-group">
                    <label for="q">Search</label>
                    <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Participant name or registration reference">
                </div>
                <div class="form-group">
                    <label for="status">Registration</label>
                    <select id="status" name="status">
                        <option value="">All registrations</option>
                        <option value="registered" @selected(($filters['status'] ?? null) === 'registered')>Registered</option>
                        <option value="cancelled" @selected(($filters['status'] ?? null) === 'cancelled')>Cancelled</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="attendance">Attendance</label>
                    <select id="attendance" name="attendance">
                        <option value="">Everyone</option>
                        <option value="checked_in" @selected(($filters['attendance'] ?? null) === 'checked_in')>Checked in</option>
                        <option value="not_checked_in" @selected(($filters['attendance'] ?? null) === 'not_checked_in')>Not checked in</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-with-icon">@include('partials.icon', ['name' => 'search', 'size' => 14]) SEARCH</button>
            </form>

            @if ($participants->isEmpty())
                <div class="empty-state">
                    <div class="empty-mark">Nothing here</div>
                    <h3>{{ array_filter($filters) ? 'No participants match this search.' : 'No registrations yet.' }}</h3>
                    <p>Students who register for this event will appear here.</p>
                </div>
            @else
                <div
                    class="attendance-table-scroll"
                    role="region"
                    aria-label="Participant list"
                    tabindex="0"
                >
                    <table class="event-table attendance-table">
                        <thead>
                            <tr>
                                <th scope="col">Participant</th>
                                <th scope="col">Reference</th>
                                <th scope="col">Registration</th>
                                <th scope="col">Attendance</th>
                                <th scope="col">Checked in (MYT)</th>
                                <th scope="col"><span class="sr-only">Action</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($participants as $row)
                                <tr>
                                    <td><strong>{{ $row['name'] ?? 'Name unavailable' }}</strong></td>
                                    <td><code>{{ $row['registrationCode'] }}</code></td>
                                    <td>
                                        @if ($row['status'] === 'registered')
                                            <span class="attendance-badge">Registered</span>
                                        @else
                                            <span class="attendance-badge is-cancelled">Cancelled</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($row['attendance'])
                                            <span class="attendance-badge is-in">Checked in</span>
                                        @else
                                            <span class="td-muted">Not checked in</span>
                                        @endif
                                    </td>
                                    <td class="td-muted">
                                        @if ($row['attendance'])
                                            {{ $row['attendance']->checked_in_at->campus()->format('d M Y, g:i A') }}
                                            <small>{{ $row['attendance']->methodLabel() }}</small>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="td-action">
                                        @if ($row['status'] === 'registered' && ! $row['attendance'])
                                            <a href="{{ route('manage.events.attendance.check-in.create', [$event, $row['registrationID']]) }}" class="text-link link-with-icon">@include('partials.icon', ['name' => 'check', 'size' => 13]) REVIEW &amp; CHECK IN</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="pagination">
                    <span>Showing {{ $participants->firstItem() }}–{{ $participants->lastItem() }} of {{ $participants->total() }} participants</span>
                    <span>
                        @if ($participants->previousPageUrl())
                            <a href="{{ $participants->previousPageUrl() }}#participant-list">← Previous</a>
                        @endif
                        @if ($participants->nextPageUrl())
                            &nbsp; <a href="{{ $participants->nextPageUrl() }}#participant-list">Next →</a>
                        @endif
                    </span>
                </div>
            @endif
        @endif
    </section>

@endsection

@push('scripts')
    <script src="{{ asset('js/attendance-nav.js') }}" defer></script>
@endpush
