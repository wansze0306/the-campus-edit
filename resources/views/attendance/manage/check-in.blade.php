{{-- Module: Attendance Management (Module 3) | Author: Lee Wen Bin --}}
@extends('layouts.app')

@section('title', 'Manual check-in — '.$event->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/attendance.css') }}">
@endpush

@section('content')

    @include('attendance.manage.partials.header', [
        'heading' => 'Manual check-in',
        'backUrl' => route('manage.events.attendance.index', $event),
        'backLabel' => '← BACK TO PARTICIPANTS',
    ])

    <div class="attendance-review">
        <section class="attendance-panel" aria-labelledby="participant-heading">
            <div class="eyebrow">Participant</div>
            <h2 id="participant-heading">{{ $registration ? ($participantName ?? 'Name unavailable') : 'Participant details unavailable' }}</h2>
            <dl class="attendance-facts">
                <div><dt>Reference</dt><dd>{{ $registration['registrationCode'] ?? '—' }}</dd></div>
                <div>
                    <dt>Registration</dt>
                    <dd>
                        @if (! $registration)
                            —
                        @elseif ($registration['status'] === 'registered')
                            <span class="attendance-badge">Registered</span>
                        @else
                            <span class="attendance-badge is-cancelled">Cancelled</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Attendance</dt>
                    <dd>
                        @if ($current)
                            <span class="attendance-badge is-in">Checked in</span>
                            {{ $current->checked_in_at->campus()->format('d M Y, g:i A') }} (MYT) · {{ $current->methodLabel() }}
                        @else
                            Not checked in
                        @endif
                    </dd>
                </div>
            </dl>

            <div class="eyebrow" style="margin-top: 10px;">Event</div>
            <dl class="attendance-facts">
                <div><dt>Event</dt><dd>{{ $event->title }}</dd></div>
                <div><dt>Date and time</dt><dd>{{ $event->start_at->campus()->format('l, d M Y · g:i A') }} – {{ $event->end_at->campus()->format('g:i A') }} (MYT)</dd></div>
                <div><dt>Venue</dt><dd>{{ $event->venue?->name }}</dd></div>
            </dl>
        </section>

        <section class="attendance-panel" aria-labelledby="eligibility-heading">
            <div class="eyebrow">Eligibility</div>
            <h2 id="eligibility-heading">{{ $problems === [] ? 'Ready to check in' : 'Cannot check in' }}</h2>

            @if ($problems === [])
                <ul class="attendance-checks is-ok">
                    <li>The event is published.</li>
                    <li>The check-in window is open.</li>
                    <li>The registration is active.</li>
                    <li>The participant has not checked in yet.</li>
                </ul>
                <form method="POST" action="{{ route('manage.events.attendance.check-in.store', $event) }}">
                    @csrf
                    <input type="hidden" name="registration_id" value="{{ $registrationId }}">
                    <p class="attendance-hint">Confirm that you have checked the participant's identity. The check-in time is recorded now, in Malaysia Time (MYT, UTC+8).</p>
                    <button type="submit" class="btn btn-coral btn-with-icon">@include('partials.icon', ['name' => 'check', 'size' => 15]) MANUAL CHECK-IN</button>
                </form>
            @else
                <ul class="attendance-checks">
                    @foreach ($problems as $problem)
                        <li>{{ $problem }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('manage.events.attendance.index', $event) }}" class="text-link" style="justify-self: start;">← BACK TO PARTICIPANTS</a>
            @endif
        </section>
    </div>

@endsection
