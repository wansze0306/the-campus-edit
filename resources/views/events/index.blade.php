{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@extends('layouts.public')

@section('title', 'All Events')

@php
    use App\Http\Controllers\PublicEventController as Directory;
    use App\Support\EventArtwork;

    $isFiltered = $filters['search'] !== '' || $filters['category'] !== null;
    $query = fn (array $changes) => array_filter(array_merge($filters, $changes), fn ($value) => $value !== null && $value !== '');
@endphp

@section('content')
<div class="container">

    <section class="directory-hero">
        <div>
            <div class="eyebrow">THE CAMPUS EDIT / ALL EVENTS</div>
            <h1>Every event,<br><em>one edit.</em></h1>
        </div>
        <div class="directory-hero-aside">
            <p>Browse every published event at TAR UMT, from workshops and seminars to festivals and competitions.</p>
            @if ($events)
                <span class="directory-count"><strong>{{ str_pad((string) $events->total(), 2, '0', STR_PAD_LEFT) }}</strong> {{ $filters['when'] === Directory::WHEN_UPCOMING ? 'upcoming' : 'published' }} {{ \Illuminate\Support\Str::plural('event', $events->total()) }}</span>
            @endif
        </div>
    </section>

    <form method="GET" action="{{ route('events.index') }}" class="directory-filters" role="search" aria-label="Search events">
        <div class="filter-field filter-search">
            <label for="search">Search</label>
            <input type="search" id="search" name="search" value="{{ $filters['search'] }}" maxlength="100" placeholder="Search by event name" autocomplete="off">
        </div>
        <div class="filter-field">
            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}" @selected($filters['category'] === $category->slug)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <input type="hidden" name="when" value="{{ $filters['when'] }}">
        <button type="submit" class="btn btn-with-icon" data-loading-text="SEARCHING">@include('partials.icon', ['name' => 'search', 'size' => 14]) SEARCH</button>
    </form>

    <div class="directory-toolbar">
        <nav class="when-tabs" aria-label="Event timeframe">
            <a href="{{ route('events.index', $query(['when' => Directory::WHEN_UPCOMING])) }}" @class(['is-active' => $filters['when'] === Directory::WHEN_UPCOMING]) @if ($filters['when'] === Directory::WHEN_UPCOMING) aria-current="true" @endif>Upcoming</a>
            <a href="{{ route('events.index', $query(['when' => Directory::WHEN_ALL])) }}" @class(['is-active' => $filters['when'] === Directory::WHEN_ALL]) @if ($filters['when'] === Directory::WHEN_ALL) aria-current="true" @endif>All published</a>
        </nav>
        @if ($isFiltered || $filterErrors)
            <a href="{{ route('events.index') }}" class="text-link">CLEAR FILTERS</a>
        @endif
    </div>

    @if ($filterErrors)
        <div class="directory-state is-error" role="alert">
            <div class="state-mark">!</div>
            <h2>We could not apply those filters.</h2>
            <ul>
                @foreach ($filterErrors as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <a href="{{ route('events.index') }}" class="btn">SHOW ALL EVENTS</a>
        </div>
    @elseif ($events->isEmpty() && $isFiltered)
        <div class="directory-state">
            <div class="state-mark">?</div>
            <h2>No events match your search.</h2>
            @php
                $searchedCategory = $filters['category'] ? ($categories->firstWhere('slug', $filters['category'])?->name ?? 'this category') : null;
                $matched = collect([
                    $filters['search'] !== '' ? '“'.$filters['search'].'”' : null,
                    $searchedCategory ? 'in '.$searchedCategory : null,
                ])->filter()->implode(' ');
            @endphp
            <p>Nothing matched {{ $matched }}. Try a different name, another category or all published events.</p>
            <a href="{{ route('events.index') }}" class="btn btn-ghost">CLEAR FILTERS</a>
        </div>
    @elseif ($events->isEmpty())
        <div class="directory-state">
            <div class="state-mark">∅</div>
            <h2>{{ $events->currentPage() > 1 ? 'There are no more events on this page.' : ($filters['when'] === Directory::WHEN_UPCOMING ? 'No upcoming events yet.' : 'No published events yet.') }}</h2>
            <p>New events appear here as soon as they are approved and published. Check back soon.</p>
            @if ($filters['when'] === Directory::WHEN_UPCOMING || $events->currentPage() > 1)
                <a href="{{ route('events.index', ['when' => Directory::WHEN_ALL]) }}" class="btn btn-ghost">VIEW ALL PUBLISHED EVENTS</a>
            @endif
        </div>
    @else
        <div class="directory-grid">
            @foreach ($events as $event)
                @php
                    $start = $event->start_at->campus();
                    $end = $event->end_at->campus();
                    $isPast = $event->end_at->isPast();
                @endphp
                <article @class(['directory-card', 'is-featured' => $loop->first && $events->onFirstPage(), 'is-past' => $isPast])>
                    <a href="{{ route('events.show', $event) }}" class="directory-card-link" aria-label="{{ $event->title }}, {{ $start->format('l j F Y, g:i A') }}">
                        <div class="directory-card-media">
                            <img src="{{ EventArtwork::imageFor($event, $loop->first ? 1400 : 900) }}" alt="Banner for {{ $event->title }}" loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}">
                            <span class="directory-card-date"><strong>{{ $start->format('d') }}</strong>{{ strtoupper($start->format('M')) }}</span>
                            {{-- Live availability added by Module 2 - Event Registration (Gan Li Hui). --}}
                            @if ($availability = \App\Support\RegistrationAvailability::for($event))
                                <span class="directory-card-flag is-{{ $availability->status }}">{{ $availability->label() }}</span>
                            @endif
                            <span class="directory-card-overlay" aria-hidden="true">VIEW EVENT →</span>
                        </div>
                        <div class="directory-card-body">
                            <div class="directory-card-meta">
                                <span>{{ $event->category->name }}</span>
                                <span>{{ $event->organiserName() }}</span>
                            </div>
                            <h2>{{ $event->title }}</h2>
                            <dl class="directory-card-facts">
                                <div><dt>When</dt><dd>{{ $start->format('D, d M Y') }} · {{ $start->format('g:i A') }} – {{ $end->format('g:i A') }}</dd></div>
                                <div><dt>Where</dt><dd>{{ $event->venue->name }}</dd></div>
                            </dl>
                            {{-- Registration action added by Module 2 - Event Registration (Gan Li Hui). --}}
                            @php($action = $registrationActions[$event->id] ?? null)
                            @if ($action && $action->state !== \App\Support\RegistrationAction::STUDENTS_ONLY)
                                <span class="directory-card-more directory-card-action is-{{ $action->state }}">{{ $action->label() }}@if ($action->isActionable()) &nearr;@endif</span>
                            @else
                                <span class="directory-card-more">VIEW EVENT &nearr;</span>
                            @endif
                        </div>
                    </a>
                </article>
            @endforeach
        </div>

        @if ($events->hasPages())
            <nav class="directory-pagination" aria-label="Pagination">
                <span class="pagination-summary">Showing {{ $events->firstItem() }}–{{ $events->lastItem() }} of {{ $events->total() }}</span>
                <div class="pagination-pages">
                    @if ($events->onFirstPage())
                        <span class="is-disabled" aria-hidden="true">&larr;</span>
                    @else
                        <a href="{{ $events->previousPageUrl() }}" rel="prev" aria-label="Previous page">&larr;</a>
                    @endif
                    @foreach ($events->getUrlRange(1, $events->lastPage()) as $page => $url)
                        @if ($page === $events->currentPage())
                            <span class="is-current" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                    @if ($events->hasMorePages())
                        <a href="{{ $events->nextPageUrl() }}" rel="next" aria-label="Next page">&rarr;</a>
                    @else
                        <span class="is-disabled" aria-hidden="true">&rarr;</span>
                    @endif
                </div>
            </nav>
        @endif
    @endif

    <p class="directory-note">All dates and times are shown in {{ \App\Support\CampusTime::LABEL }}.</p>
</div>
@endsection
