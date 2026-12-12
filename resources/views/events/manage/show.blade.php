{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@extends('layouts.app')

@section('title', $event->title)

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Event Management / Events / #{{ $event->id }}</div>
            <h1>Event details<span>.</span></h1>
        </div>
        <a href="{{ route('manage.events.index') }}" class="text-link">← BACK TO EVENTS</a>
    </div>

    @include('events.manage.partials.section-index')
    @include('events.manage.partials.errors')

    <article class="event-hero">
        <div class="event-hero-art">
            @if ($event->bannerUrl())
                <img src="{{ $event->bannerUrl() }}" alt="Banner for {{ $event->title }}">
            @else
                <div class="art-fallback"><span>{{ $event->category->name }}.</span></div>
            @endif
        </div>
        <div class="event-hero-body">
            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                @include('events.partials.status', ['event' => $event])
                <span class="tag">{{ $event->category->name }}</span>
            </div>
            <h1>{{ $event->title }}</h1>
            <div class="fact-grid">
                <div class="fact"><span>Date</span><strong>{{ $event->start_at->campus()->format('l, d M Y') }}</strong></div>
                <div class="fact"><span>Time (MYT)</span><strong>{{ $event->start_at->campus()->format('g:i A') }} – {{ $event->end_at->campus()->format('g:i A') }}{{ $event->end_at->campus()->isSameDay($event->start_at->campus()) ? '' : ' ('.$event->end_at->campus()->format('d M').')' }}</strong></div>
                <div class="fact"><span>Venue</span><strong>{{ $event->venue->name }}</strong></div>
                <div class="fact"><span>Capacity</span><strong>{{ $event->capacity }} participants</strong></div>
                <div class="fact"><span>Organiser</span><strong>{{ $event->organiserName() }}</strong></div>
                <div class="fact"><span>Registration closes (MYT)</span><strong>{{ $event->registration_deadline?->campus()->format('d M Y, g:i A') ?? 'When the event starts' }}</strong></div>
                {{-- Participant count and list link added by Module 2 - Event Registration (Gan Li Hui). --}}
                @can('viewParticipants', [App\Models\Registration::class, $event])
                    <div class="fact"><span>Registered</span><strong>{{ $event->activeRegistrations()->count() }} / {{ $event->capacity }} · <a href="{{ route('manage.events.participants', $event) }}">VIEW PARTICIPANTS</a></strong></div>
                @endcan
            </div>
        </div>
    </article>

    {{-- Added by Module 3 – Attendance API Integration. --}}
    @include('events.manage.partials.attendance-summary')

    <div class="dash-grid">
        <section class="card">
            <div class="eyebrow">About this event</div>
            <h2>Description</h2>
            {{-- e() escapes the text first, so only the inserted <br> tags are HTML. --}}
            <div class="prose">{!! nl2br(e($event->description)) !!}</div>

            <div class="fact-grid" style="margin-top: 26px;">
                <div class="fact"><span>Created by</span><strong>{{ $event->creator->name }}</strong></div>
                <div class="fact"><span>Last updated</span><strong>{{ $event->updated_at->campus()->format('d M Y, g:i A') }}</strong></div>
                <div class="fact"><span>Location</span><strong>{{ $event->venue->location }}</strong></div>
                <div class="fact"><span>Published</span><strong>{{ $event->published_at?->campus()->format('d M Y, g:i A') ?? 'Not yet' }}</strong></div>
            </div>
        </section>

        <div style="display: grid; gap: 24px; align-content: start;">
            <section class="card">
                <div class="eyebrow">Actions</div>
                <h2>What happens next</h2>

                @if ($event->status === 'rejected' && ($rejection = $event->approvals->firstWhere('action', 'rejected')))
                    <div class="callout" style="margin-bottom: 16px;">
                        <strong>Rejected by {{ $rejection->reviewer?->name }}</strong>
                        {{ $rejection->remarks }}
                    </div>
                @endif

                <div class="decision-panel">
                    @can('update', $event)
                        <a href="{{ route('manage.events.edit', $event) }}" class="btn btn-ghost btn-with-icon" style="text-align: center; justify-content: center;">@include('partials.icon', ['name' => 'pencil', 'size' => 15]) EDIT EVENT</a>
                    @endcan

                    @can('duplicate', $event)
                        <form method="POST" action="{{ route('manage.events.duplicate', $event) }}" data-confirm="Create a draft copy of this event? Registrations and attendance will not be copied.">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-with-icon" style="width: 100%; justify-content: center;" data-loading-text="DUPLICATING">@include('partials.icon', ['name' => 'copy', 'size' => 15]) DUPLICATE EVENT</button>
                        </form>
                    @endcan

                    @can('submit', $event)
                        <form method="POST" action="{{ route('manage.events.submit', $event) }}" data-confirm="Submit this event for approval? It cannot be edited while it is being reviewed.">
                            @csrf
                            <button type="submit" class="btn btn-with-icon" style="width: 100%; justify-content: center;" data-loading-text="SUBMITTING">@include('partials.icon', ['name' => 'send', 'size' => 15]) SUBMIT FOR APPROVAL</button>
                        </form>
                    @endcan

                    @can('publish', $event)
                        <form method="POST" action="{{ route('manage.events.publish', $event) }}" data-confirm="Publish this event now? Students will be able to see it immediately.">
                            @csrf
                            <button type="submit" class="btn btn-coral btn-with-icon" style="width: 100%; justify-content: center;" data-loading-text="PUBLISHING">@include('partials.icon', ['name' => 'sparkles', 'size' => 15]) PUBLISH NOW</button>
                        </form>
                    @endcan

                    @can('approve', $event)
                        <details class="decision" open>
                            <summary>Approval</summary>
                            <form method="POST" action="{{ route('manage.events.approve', $event) }}">
                                @csrf
                                <p class="decision-hint">Approving publishes this event immediately. Students will be able to register once it is published. Optional remarks are stored in the approval history.</p>
                                <div class="form-group">
                                    <label for="approve-remarks">Remarks (optional)</label>
                                    <textarea id="approve-remarks" name="remarks" maxlength="1000"></textarea>
                                </div>
                                <button type="submit" class="btn btn-coral btn-with-icon" style="width: 100%; justify-content: center;" data-loading-text="APPROVING">@include('partials.icon', ['name' => 'thumbs-up', 'size' => 15]) APPROVE AND PUBLISH</button>
                            </form>
                        </details>
                    @endcan

                    @can('reject', $event)
                        <details class="decision" @if ($errors->has('remarks') && old('_action') === 'reject') open @endif>
                            <summary>REJECT</summary>
                            <form method="POST" action="{{ route('manage.events.reject', $event) }}">
                                @csrf
                                <input type="hidden" name="_action" value="reject">
                                <div class="form-group">
                                    <label for="reject-remarks">Reason (required)</label>
                                    <textarea id="reject-remarks" name="remarks" maxlength="1000" required>{{ old('_action') === 'reject' ? old('remarks') : '' }}</textarea>
                                </div>
                                <button type="submit" class="btn btn-danger btn-with-icon" data-loading-text="REJECTING">@include('partials.icon', ['name' => 'thumbs-down', 'size' => 15]) REJECT EVENT</button>
                            </form>
                        </details>
                    @endcan

                    @can('cancel', $event)
                        <details class="decision" @if ($errors->has('remarks') && old('_action') === 'cancel') open @endif>
                            <summary>CANCEL EVENT</summary>
                            <form method="POST" action="{{ route('manage.events.cancel', $event) }}" data-confirm="Cancel this event? This cannot be undone.">
                                @csrf
                                <input type="hidden" name="_action" value="cancel">
                                <div class="form-group">
                                    <label for="cancel-remarks">Reason (required)</label>
                                    <textarea id="cancel-remarks" name="remarks" maxlength="1000" required>{{ old('_action') === 'cancel' ? old('remarks') : '' }}</textarea>
                                </div>
                                <button type="submit" class="btn btn-danger btn-with-icon" data-loading-text="CANCELLING">@include('partials.icon', ['name' => 'x', 'size' => 15]) CANCEL EVENT</button>
                            </form>
                        </details>
                    @endcan

                    @can('delete', $event)
                        <form method="POST" action="{{ route('manage.events.destroy', $event) }}" data-confirm="Delete this event permanently?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-with-icon" style="width: 100%; justify-content: center;" data-loading-text="DELETING">@include('partials.icon', ['name' => 'trash', 'size' => 15]) DELETE EVENT</button>
                        </form>
                    @endcan

                    @if ($event->state()->allowedActions() === [] && ! $event->state()->canEdit())
                        <p class="empty-inline">This event is {{ strtolower($event->state()->label()) }}. No further actions are available.</p>
                    @endif
                </div>
            </section>

            <section class="card">
                <div class="eyebrow">Approval history</div>
                <h2>Timeline</h2>
                @if ($event->approvals->isEmpty())
                    <p class="empty-inline">No actions yet. This event has not been submitted.</p>
                @else
                    <ol class="timeline">
                        @foreach ($event->approvals as $entry)
                            <li class="t-{{ $entry->action }}">
                                <div class="t-head">{{ ucfirst($entry->action) }}</div>
                                <div class="t-meta">{{ $entry->reviewer?->name }} · {{ $entry->created_at->campus()->format('d M Y, g:i A') }}</div>
                                @if ($entry->remarks)
                                    <div class="t-remarks">{{ $entry->remarks }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>
    </div>

@endsection
