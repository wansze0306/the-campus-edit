{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@extends('layouts.app')

@section('title', 'Event Categories')

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Administration / Categories</div>
            <h1>Event categories<span>.</span></h1>
        </div>
        <a href="{{ route('admin.categories.create') }}" class="btn">NEW CATEGORY +</a>
    </div>

    @include('events.manage.partials.section-index')
    @include('events.manage.partials.errors')

    @if ($categories->isEmpty())
        <div class="empty-state">
            <div class="empty-mark">No categories</div>
            <h3>Start with a category.</h3>
            <p>Organisers need at least one active category, such as Workshop or Seminar, before they can create events.</p>
            <a href="{{ route('admin.categories.create') }}" class="btn">CREATE CATEGORY</a>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Description</th>
                        <th scope="col">Events</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span hidden>Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td><strong>{{ $category->name }}</strong><div class="td-muted">{{ $category->slug }}</div></td>
                            <td class="td-muted">{{ $category->description ?: '—' }}</td>
                            <td class="td-muted">{{ $category->events_count }}</td>
                            <td><span class="tag">{{ $category->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td>
                                <div class="inline-form">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-small btn-ghost">EDIT</a>
                                    @can('delete', $category)
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Delete the category &quot;{{ $category->name }}&quot;?">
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
        <p class="field-hint" style="margin-top: 12px;">Categories used by events cannot be deleted. Deactivate them to hide them from new events.</p>
    @endif

@endsection
