{{-- Module: Event Registration (Module 2) | Author: Gan Li Hui --}}
{{-- Step 2 of 3. This page only reads data; the registration is created by the confirmation POST. --}}
@extends('layouts.public')

@section('title', 'Review your registration')
@section('robots', 'noindex, nofollow')

@php
    use App\Support\EventArtwork;

    $start = $event->start_at->campus();
    $end = $event->end_at->campus();
    $deadline = $event->registration_deadline?->campus();
@endphp

@section('content')
<div class="container registration-page">
    <a href="{{ route('events.show', $event) }}" class="text-link event-public-back link-with-icon">@include('partials.icon', ['name' => 'arrow-left', 'size' => 14]) BACK TO EVENT</a>

    @include('registrations.partials.steps', ['current' => 2])

    <header class="registration-flow-head">
        <div class="eyebrow">REVIEW YOUR REGISTRATION</div>
        <h1>Almost there<span>.</span></h1>
        <p>Check the event and your details below. Nothing is booked until you confirm.</p>
    </header>

    <form method="POST" action="{{ route('events.registrations.store', $event) }}" class="registration-review">
        @csrf

        <div class="registration-review-main">
            <section class="registration-review-event" aria-labelledby="review-event-heading">
                <figure class="registration-review-banner">
                    <img src="{{ EventArtwork::imageFor($event, 1200) }}" alt="Banner for {{ $event->title }}">
                </figure>
                <div class="registration-review-body">
                    <div class="eyebrow">{{ $event->category->name }}</div>
                    <h2 id="review-event-heading">{{ $event->title }}</h2>
                    <dl class="registration-facts">
                        <div><dt>Date</dt><dd>{{ $start->format('l, d M Y') }}</dd></div>
                        <div><dt>Time</dt><dd>{{ $start->format('g:i A') }} – {{ $end->format('g:i A') }}</dd></div>
                        <div><dt>Venue</dt><dd>{{ $event->venue->name }}<br><span>{{ $event->venue->location }}</span></dd></div>
                        <div><dt>Organisation</dt><dd>{{ $event->organiserName() }}</dd></div>
                        <div><dt>Category</dt><dd>{{ $event->category->name }}</dd></div>
                        <div><dt>Registration closes</dt><dd>{{ $deadline ? $deadline->format('d M Y, g:i A') : 'When the event starts' }}</dd></div>
                        <div><dt>Seats left</dt><dd>{{ number_format($action->availability->remaining()) }} of {{ number_format($action->availability->capacity) }}</dd></div>
                    </dl>
                    <p class="event-public-tz">All times are in {{ \App\Support\CampusTime::LABEL }}.</p>
                </div>
            </section>
        </div>

        <aside class="registration-review-side">
            <section class="registration-review-card" aria-labelledby="review-student-heading">
                <div class="eyebrow" id="review-student-heading">YOUR DETAILS</div>
                <dl class="registration-facts">
                    <div><dt>Full name</dt><dd>{{ $user->name }}</dd></div>
                    <div><dt>Email</dt><dd>{{ $user->email }}</dd></div>
                </dl>
                <p class="registration-hint">Taken from your account. To change them, update <a href="{{ route('profile.edit') }}" class="text-link">your profile</a> before registering.</p>
            </section>

            <section class="registration-review-card" aria-labelledby="review-policy-heading">
                <div class="eyebrow" id="review-policy-heading">REGISTRATION POLICY</div>
                <ul class="registration-policy">
                    <li>One seat per student. Registration is free.</li>
                    <li>Seats are confirmed in the order registrations are received, up to the event capacity.</li>
                    <li>You may cancel any time before the event starts. Your seat is then released to other students.</li>
                    <li>Your name and email are shared with the event organiser for this event only.</li>
                    <li>Your registration QR code confirms your booking. It is not an attendance check-in.</li>
                </ul>
            </section>

            <section class="registration-review-card registration-review-confirm">
                <label class="registration-check">
                    <input type="checkbox" name="confirm_details" value="1" @checked(old('confirm_details')) required>
                    <span>I confirm that the information above is correct.</span>
                </label>
                @error('confirm_details')
                    <p class="registration-message is-error" role="alert">{{ $message }}</p>
                @enderror
                <div class="registration-actions">
                    <button type="submit" class="btn btn-register btn-with-icon" data-loading-text="CONFIRMING">@include('partials.icon', ['name' => 'check', 'size' => 15]) CONFIRM REGISTRATION</button>
                    <a href="{{ route('events.show', $event) }}" class="btn btn-ghost">BACK TO EVENT</a>
                </div>
            </section>
        </aside>
    </form>
</div>
@endsection
