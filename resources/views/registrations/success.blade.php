{{-- Module: Event Registration (Module 2) | Author: Gan Li Hui --}}
{{-- Step 3 of 3, shown after a successful registration. --}}
@extends('layouts.public')

@section('title', 'Registration successful')
@section('robots', 'noindex, nofollow')

@php
    $event = $registration->event;
    $start = $event->start_at->campus();
    $end = $event->end_at->campus();
@endphp

@section('content')
<div class="container registration-page">
    @include('registrations.partials.steps', ['current' => 3])

    <article class="registration-ticket registration-success">
        <div class="registration-ticket-main">
            <div class="registration-success-mark" aria-hidden="true">✓</div>
            <div class="eyebrow">REGISTRATION SUCCESSFUL</div>
            <h1>You're in<span>.</span></h1>
            <p class="registration-success-lead">Your seat for <strong>{{ $event->title }}</strong> is confirmed.</p>

            <dl class="registration-facts">
                <div><dt>Event</dt><dd>{{ $event->title }}</dd></div>
                <div><dt>Reference</dt><dd class="registration-code-inline">{{ $registration->registration_code }}</dd></div>
                <div><dt>Registered</dt><dd>{{ $registration->registered_at->campus()->format('l, d M Y, g:i A') }}</dd></div>
                <div><dt>Schedule</dt><dd>{{ $start->format('l, d M Y') }}<br><span>{{ $start->format('g:i A') }} – {{ $end->format('g:i A') }}</span></dd></div>
                <div><dt>Venue</dt><dd>{{ $event->venue->name }}<br><span>{{ $event->venue->location }}</span></dd></div>
                <div><dt>Status</dt><dd><span class="availability-badge is-open">CONFIRMED</span></dd></div>
                {{-- Attendance note added by Module 3 - Attendance Management (Lee Wen Bin). --}}
                <div><dt>Attendance</dt><dd><span class="availability-badge is-closed">NOT CHECKED IN</span> Use your Attendance QR at the event entrance.</dd></div>
            </dl>
            <p class="event-public-tz">All times are in {{ \App\Support\CampusTime::LABEL }}.</p>

            <div class="registration-actions is-inline">
                <a href="{{ route('registrations.index') }}" class="btn btn-with-icon">@include('partials.icon', ['name' => 'ticket', 'size' => 14]) VIEW MY REGISTRATIONS</a>
                <a href="{{ route('attendance.mine') }}" class="btn btn-ghost btn-with-icon">@include('partials.icon', ['name' => 'check-square', 'size' => 14]) MY ATTENDANCE</a>
                <a href="{{ route('events.show', $event) }}" class="btn btn-ghost btn-with-icon">@include('partials.icon', ['name' => 'arrow-left', 'size' => 14]) BACK TO EVENT</a>
                <a href="{{ route('registrations.download', $registration) }}" class="btn btn-ghost btn-with-icon">@include('partials.icon', ['name' => 'download', 'size' => 14]) DOWNLOAD CONFIRMATION</a>
                @if ($event->status === 'published')
                    <a href="{{ route('registrations.attendance-qr.show', $registration) }}" class="btn btn-ghost btn-with-icon">@include('partials.icon', ['name' => 'qr', 'size' => 14]) ATTENDANCE QR</a>
                @endif
            </div>
        </div>

        <aside class="registration-ticket-code" id="qr" aria-label="Registration QR code">
            <div class="eyebrow">YOUR CODE</div>
            <p class="registration-code-value">{{ $registration->registration_code }}</p>
            <figure class="registration-qr">
                <div role="img" aria-label="QR code for registration {{ $registration->registration_code }}">{!! $qrSvg !!}</div>
                <figcaption>Scan to open the public confirmation page. It shows your initials and the event only. This is not an attendance check-in.</figcaption>
            </figure>
        </aside>
    </article>
</div>
@endsection
