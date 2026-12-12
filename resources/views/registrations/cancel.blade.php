{{-- Module: Event Registration (Module 2) | Author: Gan Li Hui --}}
{{-- Cancellation confirmation. This page only reads data; the POST from the confirm button cancels. --}}
@extends('layouts.public')

@section('title', 'Cancel registration')
@section('robots', 'noindex, nofollow')

@php
    $event = $registration->event;
    $start = $event->start_at->campus();
@endphp

@section('content')
<div class="container registration-page">
    <a href="{{ route('registrations.show', $registration) }}" class="text-link event-public-back link-with-icon">@include('partials.icon', ['name' => 'arrow-left', 'size' => 14]) BACK TO MY REGISTRATION</a>

    <article class="registration-cancel-page" aria-labelledby="cancel-heading">
        <div class="eyebrow">CANCEL REGISTRATION</div>
        <h1 id="cancel-heading">Cancel your seat<span>?</span></h1>

        <dl class="registration-facts">
            <div><dt>Event</dt><dd>{{ $event->title }}</dd></div>
            <div><dt>Date</dt><dd>{{ $start->format('l, d M Y, g:i A') }}</dd></div>
            <div><dt>Venue</dt><dd>{{ $event->venue->name }}</dd></div>
            <div><dt>Reference</dt><dd class="registration-code-inline">{{ $registration->registration_code }}</dd></div>
        </dl>
        <p class="event-public-tz">All times are in {{ \App\Support\CampusTime::LABEL }}.</p>

        <section class="registration-consequences" aria-labelledby="consequences-heading">
            <h2 id="consequences-heading">What happens if you cancel</h2>
            <ul>
                <li>Your registration and QR code will no longer be valid.</li>
                <li>Your reserved seat will be released immediately to other students.</li>
                <li>You may register again later, but only if seats are still available and registration is still open.</li>
                <li>The cancellation is kept in your registration history.</li>
            </ul>
        </section>

        <form method="POST" action="{{ route('registrations.cancel', $registration) }}" class="registration-cancel-form">
            @csrf
            <label for="cancellation_reason">Reason (optional)</label>
            <textarea id="cancellation_reason" name="cancellation_reason" maxlength="255" rows="3" placeholder="For example, a timetable clash">{{ old('cancellation_reason') }}</textarea>
            @error('cancellation_reason')
                <p class="registration-message is-error" role="alert">{{ $message }}</p>
            @enderror
            @error('confirm_cancellation')
                <p class="registration-message is-error" role="alert">{{ $message }}</p>
            @enderror

            <div class="registration-actions is-inline">
                <a href="{{ route('registrations.show', $registration) }}" class="btn btn-with-icon">@include('partials.icon', ['name' => 'arrow-left', 'size' => 14]) KEEP MY REGISTRATION</a>
                <button type="submit" name="confirm_cancellation" value="1" class="btn btn-danger btn-with-icon" data-loading-text="CANCELLING">@include('partials.icon', ['name' => 'x', 'size' => 15]) CONFIRM CANCELLATION</button>
            </div>
        </form>
    </article>
</div>
@endsection
