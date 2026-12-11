{{-- Module: Event Registration (Module 2) | Author: Gan Li Hui --}}
{{-- Public page: initials only. Never show email, user ID, full name, role or other personal data. --}}
@extends('layouts.public')

@section('title', 'Registration check')
@section('description', 'Public confirmation of a THE CAMPUS EDIT event registration.')
@section('robots', 'noindex, nofollow')

@php
    $event = $registration->event;
    $start = $event->start_at->campus();
@endphp

@section('content')
<div class="container registration-page">
    <article class="registration-verify">
        <div class="eyebrow">THE CAMPUS EDIT / REGISTRATION CHECK</div>
        <h1>{{ $registration->isActive() ? 'Registration confirmed.' : 'Registration cancelled.' }}</h1>
        <span @class(['availability-badge', 'is-open' => $registration->isActive(), 'is-past' => ! $registration->isActive()])>{{ $registration->isActive() ? 'CONFIRMED' : 'CANCELLED' }}</span>

        <dl class="registration-facts">
            <div><dt>Event</dt><dd>{{ $event->title }}</dd></div>
            <div><dt>Date</dt><dd>{{ $start->format('l, d M Y · g:i A') }}</dd></div>
            <div><dt>Venue</dt><dd>{{ $event->venue->name }}</dd></div>
            <div><dt>Participant</dt><dd>{{ $registration->participantInitials() }}</dd></div>
            <div><dt>Code</dt><dd>{{ $registration->registration_code }}</dd></div>
            <div><dt>Registered</dt><dd>{{ $registration->registered_at->campus()->format('d M Y') }}</dd></div>
        </dl>
        <p class="event-public-tz">All times are in {{ \App\Support\CampusTime::LABEL }}. This page confirms a registration only; it is not an attendance check-in.</p>
    </article>
</div>
@endsection
