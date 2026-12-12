{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@extends('layouts.app')

@section('title', 'Event Management')

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">
                Event Management / {{ auth()->user()->isAdministrator() ? 'All organisations' : ($organisation?->name ?? 'No organisation') }}
            </div>
            @php
                $dashboardRole = auth()->user()->assignedRole;
            @endphp
            @if ($dashboardRole)
                <p class="welcome-heading">{{ $dashboardRole->welcomeHeading() }}</p>
            @endif
            <h1>The events desk<span>.</span></h1>
        </div>
        @can('create', App\Models\Event::class)
            <a href="{{ route('manage.events.create') }}" class="btn btn-with-icon">@include('partials.icon', ['name' => 'plus', 'size' => 15]) CREATE EVENT</a>
        @endcan
    </div>

    @include('events.manage.partials.section-index')

    @cannot('create', App\Models\Event::class)
        <div class="callout" role="status" style="margin-bottom: 28px;">
            <strong>Account not linked</strong>
            Your account is not linked to an active organisation yet, so you cannot create events. Please ask an administrator to add you to your club or organisation.
        </div>
    @endcannot

    <div class="stat-grid">
        @foreach ($statuses as $status => $item)
            <a href="{{ route('manage.events.index', ['status' => $status]) }}" @class(['stat', 'is-highlight' => $status === 'pending_approval' && $item['total'] > 0])>
                <span class="eyebrow">{{ $item['label'] }}</span>
                <strong>{{ str_pad((string) $item['total'], 2, '0', STR_PAD_LEFT) }}</strong>
            </a>
        @endforeach
    </div>

    @if ($totalEvents === 0)
        <div class="empty-state">
            <div class="empty-mark">No. 00</div>
            <h3>Your first issue starts here.</h3>
            <p>There are no events yet. Create a draft, add the details, and submit it for approval when it is ready.</p>
            @can('create', App\Models\Event::class)
                <a href="{{ route('manage.events.create') }}" class="btn btn-with-icon">@include('partials.icon', ['name' => 'plus', 'size' => 15]) CREATE YOUR FIRST EVENT</a>
            @endcan
        </div>
    @else
        <div class="dash-grid">
            <section class="card">
                <div class="card-head">
                    <div>
                        <div class="eyebrow">Coming up</div>
                        <h2>Published and upcoming</h2>
                    </div>
                    <a href="{{ route('manage.events.index', ['status' => 'published']) }}" class="text-link">VIEW ALL</a>
                </div>
                @if ($upcoming->isEmpty())
                    <p class="empty-inline">No published events are coming up.</p>
                @else
                    <ul class="list-plain">
                        @foreach ($upcoming as $event)
                            <li>
                                <div class="date-chip">{{ $event->start_at->campus()->format('d') }}<small>{{ strtoupper($event->start_at->campus()->format('M')) }}</small></div>
                                <div style="flex: 1;">
                                    <a href="{{ route('manage.events.show', $event) }}"><strong>{{ $event->title }}</strong></a>
                                    <div class="meta">{{ $event->start_at->campus()->format('g:i A') }} · {{ $event->venue->name }} · {{ $event->category->name }}</div>
                                </div>
                                <span class="tag">{{ $event->capacity }} places</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <div style="display: grid; gap: 24px; align-content: start;">
                <section class="card">
                    <div class="card-head">
                        <div>
                            <div class="eyebrow">{{ auth()->user()->isAdministrator() ? 'Waiting for review' : 'Needs your attention' }}</div>
                            <h2>{{ auth()->user()->isAdministrator() ? 'Approval queue' : 'Drafts and revisions' }}</h2>
                        </div>
                        @if (auth()->user()->isAdministrator())
                            <a href="{{ route('admin.approvals.index') }}" class="text-link">REVIEW</a>
                        @endif
                    </div>
                    @if ($needsAttention->isEmpty())
                        <p class="empty-inline">All clear. Nothing is waiting for you.</p>
                    @else
                        <ul class="list-plain">
                            @foreach ($needsAttention as $event)
                                <li>
                                    <div>
                                        <a href="{{ route('manage.events.show', $event) }}"><strong>{{ $event->title }}</strong></a>
                                        <div class="meta">{{ $event->organiserName() }}</div>
                                    </div>
                                    @include('events.partials.status', ['event' => $event])
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="card">
                    <div class="eyebrow">Recent activity</div>
                    <h2>Approval history</h2>
                    @if ($activity->isEmpty())
                        <p class="empty-inline">No activity yet.</p>
                    @else
                        <ul class="list-plain activity">
                            @foreach ($activity as $entry)
                                <li>
                                    <span class="dot dot-{{ $entry->action }}" aria-hidden="true"></span>
                                    <div>
                                        <strong>{{ $entry->event?->title }}</strong>
                                        <div class="meta">{{ ucfirst($entry->action) }} by {{ $entry->reviewer?->name }} · {{ $entry->created_at->diffForHumans() }}</div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>
    @endif

@endsection
