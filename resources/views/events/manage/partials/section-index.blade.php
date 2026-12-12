{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/event-management.css') }}">
@endpush

<nav class="section-index" aria-label="Event management sections">
    <a href="{{ route('manage.dashboard') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('manage.dashboard')])><small>01</small>@include('partials.icon', ['name' => 'layout', 'size' => 13]) Overview</a>
    <a href="{{ route('manage.events.index') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('manage.events.*')])><small>02</small>@include('partials.icon', ['name' => 'calendar', 'size' => 13]) Events</a>
    @can('review', App\Models\Event::class)
        <a href="{{ route('admin.approvals.index') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('admin.approvals.*')])>
            <small>03</small>@include('partials.icon', ['name' => 'check', 'size' => 13]) Approvals
            @if ($pendingApprovalCount > 0)
                <span class="count" aria-label="{{ $pendingApprovalCount }} pending">{{ $pendingApprovalCount }}</span>
            @endif
        </a>
    @endcan
    @can('viewAny', App\Models\EventCategory::class)
        <a href="{{ route('admin.categories.index') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('admin.categories.*')])><small>04</small>@include('partials.icon', ['name' => 'filter', 'size' => 13]) Categories</a>
    @endcan
    @can('viewAny', App\Models\Venue::class)
        <a href="{{ route('admin.venues.index') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('admin.venues.*')])><small>05</small>@include('partials.icon', ['name' => 'map-pin', 'size' => 13]) Venues</a>
    @endcan
    @can('viewAny', App\Models\Organisation::class)
        <a href="{{ route('admin.organisations.index') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('admin.organisations.*')])><small>06</small>@include('partials.icon', ['name' => 'building', 'size' => 13]) Organisations</a>
    @endcan
</nav>
