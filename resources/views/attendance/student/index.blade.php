{{-- Module: Attendance Management (Module 3) | Author: Lee Wen Bin --}}
@extends('layouts.public')

@section('title', 'My Attendance')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/attendance.css') }}">
@endpush

@section('content')
<div class="container registration-page">
    <header class="directory-hero registration-hero">
        <div>
            <div class="eyebrow">THE CAMPUS EDIT / MY ATTENDANCE</div>
            <h1>Your check-ins<span>.</span></h1>
        </div>
        <div class="directory-hero-aside">
            <p>Attendance for events you registered for. You can only view your own records. All times are in {{ \App\Support\CampusTime::LABEL }}.</p>
            <a href="{{ route('registrations.index') }}" class="text-link link-with-icon">@include('partials.icon', ['name' => 'ticket', 'size' => 14]) MY REGISTRATIONS</a>
        </div>
    </header>

    @if ($registrations->isEmpty())
        <div class="directory-state">
            <div class="state-mark">✦</div>
            <h2>No registrations yet.</h2>
            <p>Register for a published event to see attendance status here.</p>
            <a href="{{ route('events.index') }}" class="btn">EXPLORE EVENTS &nearr;</a>
        </div>
    @else
        <div class="table-wrap">
            <table class="event-table attendance-table">
                <thead>
                    <tr>
                        <th scope="col">Event</th>
                        <th scope="col">When (MYT)</th>
                        <th scope="col">Reference</th>
                        <th scope="col">Attendance</th>
                        <th scope="col">Checked in (MYT)</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($registrations as $registration)
                        @php $event = $registration->event; $attendance = $registration->currentAttendance; @endphp
                        <tr>
                            <td>
                                <strong>{{ $event->title }}</strong>
                                <small class="td-muted">{{ $event->venue?->name }}</small>
                            </td>
                            <td class="td-muted">{{ $event->start_at->campus()->format('d M Y, g:i A') }}</td>
                            <td><code>{{ $registration->registration_code }}</code></td>
                            <td>
                                @if (! $registration->isActive())
                                    <span class="attendance-badge is-cancelled">Cancelled</span>
                                @elseif ($attendance)
                                    <span class="attendance-badge is-in">Checked in</span>
                                    <small>{{ $attendance->methodLabel() }}</small>
                                @else
                                    <span class="attendance-badge">Not checked in</span>
                                @endif
                            </td>
                            <td class="td-muted">
                                @if ($attendance)
                                    {{ $attendance->checked_in_at->campus()->format('d M Y, g:i A') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="td-action">
                                <a href="{{ route('registrations.show', $registration) }}" class="text-link">VIEW</a>
                                @if ($registration->isActive() && $event->status === 'published' && $attendance === null)
                                    · <a href="{{ route('registrations.attendance-qr.show', $registration) }}" class="text-link">ATTENDANCE QR</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
