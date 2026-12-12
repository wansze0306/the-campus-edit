{{-- Module: Event Registration (Module 2) | Author: Gan Li Hui --}}
@extends('layouts.public')

@section('title', 'My Registrations')

@php
    $sections = [
        'upcoming' => ['Upcoming', 'Events you are registered for.'],
        'past' => ['Past', 'Events you registered for that have ended.'],
        'cancelled' => ['Cancelled', 'Registrations you cancelled.'],
    ];
@endphp

@section('content')
<div class="container registration-page">
    <header class="directory-hero registration-hero">
        <div>
            <div class="eyebrow">THE CAMPUS EDIT / MY REGISTRATIONS</div>
            @php
                $studentRole = auth()->user()?->assignedRole;
            @endphp
            @if ($studentRole)
                <p class="welcome-heading">{{ $studentRole->welcomeHeading() }}</p>
            @endif
            <h1>Your campus <em>calendar.</em></h1>
        </div>
        <div class="directory-hero-aside">
            <p>Every event you have registered for, with your registration codes. All times are in {{ \App\Support\CampusTime::LABEL }}.</p>
            <div class="directory-count"><strong>{{ $groups['upcoming']->count() }}</strong> upcoming</div>
            {{-- My Attendance link added by Module 3 - Attendance Management (Lee Wen Bin). --}}
            <p style="margin-top: 12px;"><a href="{{ route('attendance.mine') }}" class="text-link link-with-icon">@include('partials.icon', ['name' => 'check-square', 'size' => 14]) MY ATTENDANCE</a></p>
        </div>
    </header>

    @if (session('status'))
        <p class="registration-message is-success" role="status">{{ session('status') }}</p>
    @endif

    @if ($total === 0)
        <div class="directory-state">
            <div class="state-mark">✦</div>
            <h2>No registrations yet.</h2>
            <p>Browse the published events and register for the ones you would like to attend.</p>
            <a href="{{ route('events.index') }}" class="btn">EXPLORE EVENTS &nearr;</a>
        </div>
    @else
        @foreach ($sections as $key => [$heading, $intro])
            @continue($groups[$key]->isEmpty())
            <section class="registration-section" aria-labelledby="section-{{ $key }}">
                <div class="registration-section-head">
                    <h2 id="section-{{ $key }}">{{ $heading }} <span>{{ $groups[$key]->count() }}</span></h2>
                    <p>{{ $intro }}</p>
                </div>
                <div class="registration-cards">
                    @foreach ($groups[$key] as $registration)
                        @php
                            $event = $registration->event;
                            $start = $event->start_at->campus();
                            $end = $event->end_at->campus();
                            [$statusLabel, $statusClass] = match ($key) {
                                'upcoming' => ['CONFIRMED', 'is-open'],
                                'past' => ['EVENT ENDED', 'is-past'],
                                default => ['CANCELLED', 'is-closed'],
                            };
                        @endphp
                        <article @class(['registration-card', 'is-muted' => $key !== 'upcoming'])>
                            <a href="{{ route('registrations.show', $registration) }}" class="registration-card-media media-link" aria-label="View registration for {{ $event->title }}">
                                <img src="{{ \App\Support\EventArtwork::imageFor($event, 700) }}" alt="Banner for {{ $event->title }}" loading="lazy">
                                <span class="directory-card-date"><strong>{{ $start->format('d') }}</strong>{{ strtoupper($start->format('M')) }}</span>
                                <span class="media-link-overlay" aria-hidden="true">VIEW →</span>
                            </a>
                            <div class="registration-card-body">
                                <div class="registration-card-meta">
                                    <span>{{ $event->category?->name }}</span>
                                    <span class="availability-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                </div>
                                <h3><a href="{{ route('registrations.show', $registration) }}">{{ $event->title }}</a></h3>
                                <dl class="registration-card-facts">
                                    <div><dt>When</dt><dd>{{ $start->format('D, d M Y') }} · {{ $start->format('g:i A') }} – {{ $end->format('g:i A') }}</dd></div>
                                    <div><dt>Where</dt><dd>{{ $event->venue?->name }}</dd></div>
                                    <div><dt>Reference</dt><dd class="registration-code-inline">{{ $registration->registration_code }}</dd></div>
                                    @if ($registration->isActive())
                                        <div><dt>Registered</dt><dd>{{ $registration->registered_at->campus()->format('d M Y, g:i A') }}</dd></div>
                                        {{-- Attendance status added by Module 3 - Attendance Management (Lee Wen Bin). --}}
                                        <div><dt>Attendance</dt><dd>
                                            @if ($registration->currentAttendance)
                                                Checked in · {{ $registration->currentAttendance->methodLabel() }} · {{ $registration->currentAttendance->checked_in_at->campus()->format('d M Y, g:i A') }} MYT
                                            @else
                                                Not checked in
                                            @endif
                                        </dd></div>
                                    @else
                                        <div><dt>Cancelled</dt><dd>{{ $registration->cancelled_at?->campus()->format('d M Y, g:i A') }}</dd></div>
                                    @endif
                                </dl>
                                <div class="registration-card-actions">
                                    <a href="{{ route('registrations.show', $registration) }}" class="text-link">{{ $registration->isActive() ? 'VIEW CONFIRMATION' : 'VIEW CANCELLATION RECORD' }}</a>
                                    @if ($registration->isActive())
                                        <a href="{{ route('registrations.show', $registration) }}#qr" class="text-link">VIEW QR CODE</a>
                                        @if ($event->status === 'published' && $registration->currentAttendance === null)
                                            <a href="{{ route('registrations.attendance-qr.show', $registration) }}" class="text-link">ATTENDANCE QR</a>
                                        @endif
                                    @endif
                                    @if ($registration->isActive() && $event->start_at->isFuture() && $registration->currentAttendance === null)
                                        <a href="{{ route('registrations.cancel.confirm', $registration) }}" class="text-link is-danger">CANCEL REGISTRATION</a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif
</div>
@endsection
