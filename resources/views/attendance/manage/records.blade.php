{{-- Module: Attendance Management (Module 3) | Author: Lee Wen Bin --}}
@extends('layouts.app')

@section('title', 'Attendance records — '.$event->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/attendance.css') }}">
@endpush

@section('content')

    @include('attendance.manage.partials.header', ['heading' => 'Attendance records'])

    <p class="attendance-hint" style="margin-bottom: 22px;">
        Every check-in for <strong>{{ $event->title }}</strong>, including corrected ones. Corrected check-ins are kept for the record and never deleted.
        @unless ($windowOpen)
            Corrections are only possible while the check-in window is open.
        @endunless
    </p>

    @if ($records->isEmpty())
        <div class="empty-state">
            <div class="empty-mark">Nothing here</div>
            <h3>No check-ins yet.</h3>
            <p>Check-ins recorded from the participant list will appear here.</p>
        </div>
    @else
        <div
            class="attendance-table-scroll"
            role="region"
            aria-label="Attendance records"
            tabindex="0"
        >
            <table class="event-table attendance-table">
                <thead>
                    <tr>
                        <th scope="col">Participant</th>
                        <th scope="col">Reference</th>
                        <th scope="col">Checked in (MYT)</th>
                        <th scope="col">Recorded by</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($records as $record)
                        <tr>
                            <td><strong>{{ $names[$record->registration->user_id] ?? 'Name unavailable' }}</strong></td>
                            <td><code>{{ $record->registration->registration_code }}</code></td>
                            <td class="td-muted">
                                {{ $record->checked_in_at->campus()->format('d M Y, g:i A') }}
                                <small>{{ $record->methodLabel() }}</small>
                            </td>
                            <td class="td-muted">{{ $record->checkedInBy?->name }}</td>
                            <td>
                                @if ($record->isCurrent())
                                    <span class="attendance-badge is-in">Checked in</span>
                                @else
                                    <span class="attendance-badge is-voided">Corrected</span>
                                    <small>{{ $record->voided_at?->campus()->format('d M Y, g:i A') }} by {{ $record->voidedBy?->name }}</small>
                                    <small>Reason: {{ $record->void_reason }}</small>
                                @endif
                            </td>
                            <td class="td-action">
                                @if ($record->isCurrent() && $windowOpen)
                                    <a href="{{ route('manage.events.attendance.correct.edit', [$event, $record]) }}" class="text-link is-danger">CORRECT</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">
            <span>Showing {{ $records->firstItem() }}–{{ $records->lastItem() }} of {{ $records->total() }} records</span>
            <span>
                @if ($records->previousPageUrl())
                    <a href="{{ $records->previousPageUrl() }}">← Previous</a>
                @endif
                @if ($records->nextPageUrl())
                    &nbsp; <a href="{{ $records->nextPageUrl() }}">Next →</a>
                @endif
            </span>
        </div>
    @endif

@endsection
