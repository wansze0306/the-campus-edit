{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@extends('layouts.app')

@section('title', 'Event Approvals')

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Administration / Event Approvals</div>
            <h1>Review desk<span>.</span></h1>
        </div>
        <p>Events submitted by clubs and external organisations wait here. Approving an event publishes it; rejecting it sends it back to the organiser with your remarks.</p>
    </div>

    @include('events.manage.partials.section-index')
    @include('events.manage.partials.errors')

    @if ($pending->isEmpty())
        <div class="empty-state">
            <div class="empty-mark">All caught up</div>
            <h3>No events are waiting for review.</h3>
            <p>New submissions will appear here, oldest first.</p>
        </div>
    @else
        <div class="queue">
            @foreach ($pending as $event)
                <article class="queue-item">
                    <div class="date-chip">{{ $event->start_at->campus()->format('d') }}<small>{{ strtoupper($event->start_at->campus()->format('M Y')) }}</small></div>
                    <div>
                        <span class="tag">{{ $event->category->name }}</span>
                        <h3 style="margin-top: 10px;"><a href="{{ route('manage.events.show', $event) }}">{{ $event->title }}</a></h3>
                        <div class="queue-meta">
                            <span>{{ $event->organiserName() }}</span>
                            <span>{{ $event->venue->name }} · {{ $event->capacity }} places</span>
                            <span>{{ $event->start_at->campus()->format('g:i A') }} – {{ $event->end_at->campus()->format('g:i A') }}</span>
                            <span>Submitted by {{ $event->creator->name }} {{ $event->submitted_at?->diffForHumans() }}</span>
                        </div>
                        <p class="prose" style="margin-top: 12px; font-size: 13px;">{{ \Illuminate\Support\Str::limit($event->description, 220) }}</p>
                    </div>
                    <div class="decision-panel">
                        <form method="POST" action="{{ route('manage.events.approve', $event) }}">
                            @csrf
                            <button type="submit" class="btn btn-with-icon" style="width: 100%; justify-content: center;" data-loading-text="APPROVING">@include('partials.icon', ['name' => 'thumbs-up', 'size' => 15]) APPROVE AND PUBLISH</button>
                        </form>
                        <details class="decision">
                            <summary>REJECT</summary>
                            <form method="POST" action="{{ route('manage.events.reject', $event) }}">
                                @csrf
                                <div class="form-group">
                                    <label for="reject-{{ $event->id }}">Reason (required)</label>
                                    <textarea id="reject-{{ $event->id }}" name="remarks" maxlength="1000" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-danger btn-with-icon" data-loading-text="REJECTING">@include('partials.icon', ['name' => 'thumbs-down', 'size' => 15]) REJECT EVENT</button>
                            </form>
                        </details>
                        <a href="{{ route('manage.events.show', $event) }}" class="text-link link-with-icon" style="justify-self: start;">@include('partials.icon', ['name' => 'eye', 'size' => 14]) VIEW FULL DETAILS</a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <section class="card" style="margin-top: 32px;">
        <div class="eyebrow">Recently decided</div>
        <h2>Latest decisions</h2>
        @if ($decisions->isEmpty())
            <p class="empty-inline">No decisions have been made yet.</p>
        @else
            <ul class="list-plain activity">
                @foreach ($decisions as $decision)
                    <li>
                        <span class="dot dot-{{ $decision->action }}" aria-hidden="true"></span>
                        <div>
                            <a href="{{ route('manage.events.show', $decision->event_id) }}"><strong>{{ $decision->event?->title }}</strong></a>
                            <div class="meta">{{ ucfirst($decision->action) }} by {{ $decision->reviewer?->name }} · {{ $decision->created_at->campus()->format('d M Y, g:i A') }}</div>
                            @if ($decision->remarks)
                                <div class="meta">"{{ $decision->remarks }}"</div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

@endsection
