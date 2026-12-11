{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@extends('layouts.public')

@section('title', $event->title)
@section('description', \Illuminate\Support\Str::limit($event->description, 155))

@php
    use App\Support\EventArtwork;

    $start = $event->start_at->campus();
    $end = $event->end_at->campus();
    $deadline = $event->registration_deadline?->campus();

    if ($event->end_at->isPast()) {
        $timing = 'Past event';
    } elseif ($event->start_at->isPast()) {
        $timing = 'Happening now';
    } else {
        $timing = 'Upcoming';
    }
@endphp

@section('content')
<article class="event-public">
    <div class="container">
        <a href="{{ route('events.index') }}" class="text-link event-public-back">&larr; ALL EVENTS</a>

        <header class="event-public-header">
            <div class="event-public-heading">
                <div class="eyebrow">{{ $event->category->name }} / {{ $event->organiserName() }}</div>
                <h1>{{ $event->title }}</h1>
                <div class="event-public-tags">
                    <span @class(['tag', 'is-muted' => $timing === 'Past event'])>{{ $timing }}</span>
                </div>
            </div>
            <div class="event-public-date" aria-hidden="true">
                <strong>{{ $start->format('d') }}</strong>
                <span>{{ strtoupper($start->format('M Y')) }}</span>
                <small>{{ strtoupper($start->format('l')) }}</small>
            </div>
        </header>

        <figure class="event-public-banner">
            <img src="{{ EventArtwork::imageFor($event, 1800) }}" alt="Banner for {{ $event->title }}">
        </figure>

        <div class="event-public-layout">
            <section class="event-public-story">
                <div class="eyebrow">ABOUT THIS EVENT</div>
                {{-- e() escapes the text first, so only the inserted <br> tags are HTML. --}}
                <div class="event-public-prose">{!! nl2br(e($event->description)) !!}</div>
            </section>

            <aside class="event-public-facts" aria-label="Event details">
                <dl>
                    <div><dt>Starts</dt><dd>{{ $start->format('l, d M Y') }}<br><strong>{{ $start->format('g:i A') }}</strong></dd></div>
                    <div><dt>Ends</dt><dd>{{ $end->format('l, d M Y') }}<br><strong>{{ $end->format('g:i A') }}</strong></dd></div>
                    @if ($deadline)
                        <div><dt>Registration closes</dt><dd>{{ $deadline->format('d M Y, g:i A') }}</dd></div>
                    @endif
                    <div><dt>Venue</dt><dd>{{ $event->venue->name }}<br><span>{{ $event->venue->location }}</span></dd></div>
                    <div><dt>Organiser</dt><dd>{{ $event->organiserName() }}</dd></div>
                    <div><dt>Category</dt><dd><a href="{{ route('events.index', ['category' => $event->category->slug, 'when' => 'all']) }}">{{ $event->category->name }}</a></dd></div>
                    <div><dt>Capacity</dt><dd>{{ number_format($event->capacity) }} participants</dd></div>
                </dl>
                <p class="event-public-tz">All times are in {{ \App\Support\CampusTime::LABEL }}.</p>

                {{-- Registration panel added by Module 2 - Event Registration (Gan Li Hui). --}}
                @include('registrations.partials.event-panel', ['event' => $event])
            </aside>
        </div>

        @if ($moreEvents->isNotEmpty())
            <section class="event-public-more">
                <div class="directory-toolbar">
                    <div>
                        <div class="eyebrow">MORE IN {{ strtoupper($event->category->name) }}</div>
                        <h2>Keep exploring.</h2>
                    </div>
                    <a href="{{ route('events.index') }}" class="text-link">VIEW ALL EVENTS &nearr;</a>
                </div>
                <div class="directory-grid is-compact">
                    @foreach ($moreEvents as $more)
                        @php($moreStart = $more->start_at->campus())
                        <article class="directory-card">
                            <a href="{{ route('events.show', $more) }}" class="directory-card-link" aria-label="{{ $more->title }}, {{ $moreStart->format('l j F Y, g:i A') }}">
                                <div class="directory-card-media">
                                    <img src="{{ EventArtwork::imageFor($more, 900) }}" alt="" loading="lazy">
                                    <span class="directory-card-date"><strong>{{ $moreStart->format('d') }}</strong>{{ strtoupper($moreStart->format('M')) }}</span>
                                </div>
                                <div class="directory-card-body">
                                    <div class="directory-card-meta"><span>{{ $more->category->name }}</span><span>{{ $more->organiserName() }}</span></div>
                                    <h2>{{ $more->title }}</h2>
                                    <dl class="directory-card-facts">
                                        <div><dt>When</dt><dd>{{ $moreStart->format('D, d M Y') }} · {{ $moreStart->format('g:i A') }}</dd></div>
                                        <div><dt>Where</dt><dd>{{ $more->venue->name }}</dd></div>
                                    </dl>
                                </div>
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</article>
@endsection
