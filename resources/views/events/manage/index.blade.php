{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@extends('layouts.app')

@section('title', 'Events')

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Event Management / Events</div>
            <h1>All events<span>.</span></h1>
        </div>
        @can('create', App\Models\Event::class)
            <a href="{{ route('manage.events.create') }}" class="btn btn-with-icon">@include('partials.icon', ['name' => 'plus', 'size' => 15]) CREATE EVENT</a>
        @endcan
    </div>

    @include('events.manage.partials.section-index')

    <form method="GET" action="{{ route('manage.events.index') }}" class="toolbar">
        <div class="form-group">
            <label for="search">Search</label>
            <input type="search" id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Event title">
        </div>
        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All statuses</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) ($filters['category'] ?? 0) === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-with-icon">@include('partials.icon', ['name' => 'filter', 'size' => 14]) FILTER</button>
    </form>

    @if ($events->isEmpty())
        <div class="empty-state">
            <div class="empty-mark">Nothing here</div>
            @if (array_filter($filters))
                <h3>No events match your filters.</h3>
                <p>Try a different search term or status.</p>
                <a href="{{ route('manage.events.index') }}" class="btn btn-ghost">CLEAR FILTERS</a>
            @else
                <h3>No events yet.</h3>
                <p>Events you create will appear here with their approval status.</p>
                @can('create', App\Models\Event::class)
                    <a href="{{ route('manage.events.create') }}" class="btn">CREATE EVENT</a>
                @endcan
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table class="event-table">
                <thead>
                    <tr>
                        <th scope="col">Event</th>
                        <th scope="col">Date</th>
                        <th scope="col">Venue</th>
                        <th scope="col">Organiser</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($events as $event)
                        <tr>
                            <td>
                                <div class="event-title-cell">
                                    <a href="{{ route('manage.events.show', $event) }}" class="thumb-link" aria-label="Open {{ $event->title }}">
                                        @if ($event->bannerUrl())
                                            <img src="{{ $event->bannerUrl() }}" alt="Banner for {{ $event->title }}" class="thumb" loading="lazy">
                                        @else
                                            <span class="thumb" aria-hidden="true">{{ mb_substr($event->title, 0, 1) }}</span>
                                        @endif
                                    </a>
                                    <div>
                                        <a href="{{ route('manage.events.show', $event) }}">{{ $event->title }}</a>
                                        <div class="td-muted">{{ $event->category->name }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="td-muted">{{ $event->start_at->campus()->format('d M Y') }}<br>{{ $event->start_at->campus()->format('g:i A') }}</td>
                            <td class="td-muted">{{ $event->venue->name }}</td>
                            <td class="td-muted">{{ $event->organiserName() }}</td>
                            <td>@include('events.partials.status', ['event' => $event])</td>
                            <td class="td-action">
                                <a href="{{ route('manage.events.show', $event) }}" class="text-link link-with-icon">@include('partials.icon', ['name' => 'eye', 'size' => 13]) VIEW</a>
                                @if ($event->status === 'published')
                                    @can('manage', [App\Models\Attendance::class, $event])
                                        <span class="td-sep" aria-hidden="true">·</span>
                                        <a href="{{ route('manage.events.attendance.index', $event) }}" class="text-link link-with-icon">@include('partials.icon', ['name' => 'check-square', 'size' => 13]) ATTENDANCE</a>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">
            <span>Showing {{ $events->firstItem() }}–{{ $events->lastItem() }} of {{ $events->total() }} events</span>
            <span>
                @if ($events->previousPageUrl())
                    <a href="{{ $events->previousPageUrl() }}">← Previous</a>
                @endif
                @if ($events->nextPageUrl())
                    &nbsp; <a href="{{ $events->nextPageUrl() }}">Next →</a>
                @endif
            </span>
        </div>
    @endif

@endsection
