{{-- Module: Event Registration (Module 2) | Author: Gan Li Hui --}}
@extends('layouts.public')

@section('title', 'Registration confirmation')

@php
    $event = $registration->event;
    $start = $event->start_at->campus();
    $end = $event->end_at->campus();
@endphp

@section('content')
<div class="container registration-page">
    <a href="{{ route('registrations.index') }}" class="text-link event-public-back">&larr; MY REGISTRATIONS</a>

    @if (session('status'))
        <p class="registration-message is-success" role="status">{{ session('status') }}</p>
    @endif
    @if (session('registration_error'))
        <p class="registration-message is-error" role="alert">{{ session('registration_error') }}</p>
    @endif

    <article class="registration-ticket">
        <div class="registration-ticket-main">
            <div class="eyebrow">REGISTRATION CONFIRMATION</div>
            <h1>{{ $event->title }}</h1>
            <div class="event-public-tags">
                <span @class(['availability-badge', 'is-open' => $registration->isActive(), 'is-closed' => ! $registration->isActive()])>{{ $registration->isActive() ? 'CONFIRMED' : 'CANCELLED' }}</span>
            </div>

            <dl class="registration-facts">
                <div><dt>Reference</dt><dd class="registration-code-inline">{{ $registration->registration_code }}</dd></div>
                <div><dt>Category</dt><dd>{{ $event->category->name }}</dd></div>
                <div><dt>Date</dt><dd>{{ $start->format('l, d M Y') }}</dd></div>
                <div><dt>Time</dt><dd>{{ $start->format('g:i A') }} – {{ $end->format('g:i A') }}</dd></div>
                <div><dt>Venue</dt><dd>{{ $event->venue->name }}<br><span>{{ $event->venue->location }}</span></dd></div>
                <div><dt>Organiser</dt><dd>{{ $event->organiserName() }}</dd></div>
                <div><dt>Registered</dt><dd>{{ $registration->registered_at->campus()->format('d M Y, g:i A') }}</dd></div>
                {{-- Attendance status added by Module 3 - Attendance Management (Lee Wen Bin). --}}
                <div>
                    <dt>Attendance</dt>
                    <dd>
                        @if ($registration->currentAttendance)
                            <span class="availability-badge is-open">CHECKED IN</span>
                            {{ $registration->currentAttendance->methodLabel() }}
                            · {{ $registration->currentAttendance->checked_in_at->campus()->format('d M Y, g:i A') }} MYT
                        @elseif ($registration->isActive())
                            <span class="availability-badge is-closed">NOT CHECKED IN</span>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                @unless ($registration->isActive())
                    <div><dt>Cancelled</dt><dd>{{ $registration->cancelled_at?->campus()->format('d M Y, g:i A') }}</dd></div>
                    @if ($registration->cancellation_reason)
                        <div><dt>Reason</dt><dd>{{ $registration->cancellation_reason }}</dd></div>
                    @endif
                @endunless
            </dl>
            <p class="event-public-tz">All times are in {{ \App\Support\CampusTime::LABEL }}.</p>

            <div class="registration-actions is-inline">
                <a href="{{ route('events.show', $event) }}" class="btn btn-ghost">VIEW EVENT</a>
                @if ($registration->isActive())
                    <a href="{{ route('registrations.download', $registration) }}" class="btn btn-ghost">DOWNLOAD CONFIRMATION</a>
                    {{-- Attendance QR link added by Module 3 - Attendance Management (Lee Wen Bin). --}}
                    @if ($event->status === 'published' && $registration->currentAttendance === null)
                        <a href="{{ route('registrations.attendance-qr.show', $registration) }}" class="btn">ATTENDANCE QR</a>
                    @endif
                @endif
                <a href="{{ route('attendance.mine') }}" class="btn btn-ghost">MY ATTENDANCE</a>
            </div>

            @if ($registration->isActive() && $event->start_at->isFuture() && $registration->currentAttendance === null)
                <div class="registration-cancel">
                    <a href="{{ route('registrations.cancel.confirm', $registration) }}" class="text-link is-danger">CANCEL THIS REGISTRATION</a>
                </div>
            @endif
        </div>

        <aside class="registration-ticket-code" id="qr" aria-label="Registration code">
            <div class="eyebrow">YOUR CODE</div>
            <p class="registration-code-value">{{ $registration->registration_code }}</p>
            @if ($qrSvg)
                <figure class="registration-qr">
                    <div role="img" aria-label="QR code for registration {{ $registration->registration_code }}">{!! $qrSvg !!}</div>
                    <figcaption>Scan to open the public confirmation page. It shows your initials and the event only. This is not an attendance check-in.</figcaption>
                </figure>
                <a href="{{ $registration->confirmationUrl() }}" class="text-link">OPEN CONFIRMATION PAGE &nearr;</a>
            @else
                <p class="registration-hint">This registration has been cancelled, so no QR code is shown.</p>
            @endif
        </aside>
    </article>
</div>
@endsection
