{{-- Module: Event Registration (Module 2) | Author: Gan Li Hui --}}
@extends('layouts.app')

@section('title', 'Participants — '.$event->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/registrations.css') }}">
@endpush

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Event Management / Events / #{{ $event->id }} / Participants</div>
            <h1>Participants<span>.</span></h1>
        </div>
        <div class="page-heading-actions">
            <a href="{{ route('manage.events.participants.export', ['event' => $event] + array_filter(['status' => $status, 'q' => $q])) }}" class="btn btn-ghost btn-with-icon">@include('partials.icon', ['name' => 'download', 'size' => 14]) EXPORT PARTICIPANTS</a>
            <a href="{{ route('manage.events.show', $event) }}" class="text-link">← BACK TO EVENT</a>
        </div>
    </div>

    @include('events.manage.partials.section-index')

    <section class="participant-summary" aria-label="Registration statistics">
        <div>
            <span>Event</span>
            <strong>{{ $event->title }}</strong>
            <small>{{ $event->start_at->campus()->format('l, d M Y · g:i A') }} (MYT)</small>
        </div>
        <div><span>Total registrations</span><strong>{{ $event->total_registrations_count }}</strong></div>
        <div><span>Active registrations</span><strong>{{ $event->active_registrations_count }} / {{ $event->capacity }}</strong></div>
        <div><span>Cancelled</span><strong>{{ $event->cancelled_registrations_count }}</strong></div>
        <div><span>Available seats</span><strong>{{ max(0, $event->capacity - $event->active_registrations_count) }}</strong></div>
        <div><span>Registration rate</span><strong>{{ rtrim(rtrim(number_format($registrationRate, 1), '0'), '.') }}%</strong></div>
        <div>
            <span>Availability</span>
            @if ($availability)
                <strong><span class="availability-badge is-{{ $availability->status }}">{{ $availability->label() }}</span></strong>
            @else
                <strong>{{ $event->state()->label() }}</strong>
            @endif
        </div>
    </section>

    <form method="GET" action="{{ route('manage.events.participants', $event) }}" class="toolbar" role="search">
        <div class="form-group">
            <label for="q">Search</label>
            <input id="q" name="q" type="search" value="{{ $q ?? '' }}" maxlength="100" placeholder="Name or registration reference">
        </div>
        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All participants</option>
                <option value="registered" @selected($status === 'registered')>Registered</option>
                <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
            </select>
        </div>
        <button type="submit" class="btn btn-with-icon">@include('partials.icon', ['name' => 'filter', 'size' => 14]) FILTER</button>
    </form>

    @if ($participants->isEmpty())
        <div class="empty-state">
            <div class="empty-mark">Nothing here</div>
            <h3>{{ ($status || $q) ? 'No participants match this filter.' : 'No registrations yet.' }}</h3>
            <p>Students who register on the public event page will appear here.</p>
        </div>
    @else
        <div class="table-wrap">
            <table class="event-table">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Participant</th>
                        <th scope="col">Registration code</th>
                        <th scope="col">Registered (MYT)</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($participants as $registration)
                        <tr>
                            <td class="td-muted">{{ $participants->firstItem() + $loop->index }}</td>
                            <td>
                                <strong>{{ $registration->user->name }}</strong>
                                <div class="td-muted">{{ $registration->user->email }}</div>
                            </td>
                            <td><code>{{ $registration->registration_code }}</code></td>
                            <td class="td-muted">{{ $registration->registered_at->campus()->format('d M Y, g:i A') }}</td>
                            <td>
                                @if ($registration->isActive())
                                    <span class="availability-badge is-open">REGISTERED</span>
                                @else
                                    <span class="availability-badge is-past">CANCELLED</span>
                                    <div class="td-muted">{{ $registration->cancelled_at?->campus()->format('d M Y, g:i A') }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">
            <span>Showing {{ $participants->firstItem() }}–{{ $participants->lastItem() }} of {{ $participants->total() }} participants</span>
            <span>
                @if ($participants->previousPageUrl())
                    <a href="{{ $participants->previousPageUrl() }}">← Previous</a>
                @endif
                @if ($participants->nextPageUrl())
                    &nbsp; <a href="{{ $participants->nextPageUrl() }}">Next →</a>
                @endif
            </span>
        </div>
    @endif

@endsection
