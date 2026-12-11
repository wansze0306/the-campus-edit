{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@extends('layouts.app')

@section('title', 'Venues')

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Administration / Venues</div>
            <h1>Venues<span>.</span></h1>
        </div>
        <a href="{{ route('admin.venues.create') }}" class="btn">NEW VENUE +</a>
    </div>

    @include('events.manage.partials.section-index')
    @include('events.manage.partials.errors')

    @if ($venues->isEmpty())
        <div class="empty-state">
            <div class="empty-mark">No venues</div>
            <h3>Add your first venue.</h3>
            <p>Every event takes place in a venue. Its capacity limits how many participants an event can accept.</p>
            <a href="{{ route('admin.venues.create') }}" class="btn">CREATE VENUE</a>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Venue</th>
                        <th scope="col">Location</th>
                        <th scope="col">Capacity</th>
                        <th scope="col">Events</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span hidden>Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($venues as $venue)
                        <tr>
                            <td><strong>{{ $venue->name }}</strong></td>
                            <td class="td-muted">{{ $venue->location }}</td>
                            <td class="td-muted">{{ number_format($venue->capacity) }}</td>
                            <td class="td-muted">{{ $venue->events_count }}</td>
                            <td><span class="tag">{{ $venue->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td>
                                <div class="inline-form">
                                    <a href="{{ route('admin.venues.edit', $venue) }}" class="btn btn-small btn-ghost">EDIT</a>
                                    @can('delete', $venue)
                                        <form method="POST" action="{{ route('admin.venues.destroy', $venue) }}" data-confirm="Delete the venue &quot;{{ $venue->name }}&quot;?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-small btn-danger">DELETE</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="field-hint" style="margin-top: 12px;">Venues used by events cannot be deleted. Deactivate them to hide them from new events.</p>
    @endif

@endsection
