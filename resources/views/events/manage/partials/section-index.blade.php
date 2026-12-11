{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/event-management.css') }}">
@endpush

<nav class="section-index" aria-label="Event management sections">
    <a href="{{ route('manage.dashboard') }}" @class(['is-active' => request()->routeIs('manage.dashboard')])><small>01</small>Overview</a>
    <a href="{{ route('manage.events.index') }}" @class(['is-active' => request()->routeIs('manage.events.*')])><small>02</small>Events</a>
    @can('review', App\Models\Event::class)
        <a href="{{ route('admin.approvals.index') }}" @class(['is-active' => request()->routeIs('admin.approvals.*')])>
            <small>03</small>Approvals
            @if ($pendingApprovalCount > 0)
                <span class="count" aria-label="{{ $pendingApprovalCount }} pending">{{ $pendingApprovalCount }}</span>
            @endif
        </a>
    @endcan
    @can('viewAny', App\Models\EventCategory::class)
        <a href="{{ route('admin.categories.index') }}" @class(['is-active' => request()->routeIs('admin.categories.*')])><small>04</small>Categories</a>
    @endcan
    @can('viewAny', App\Models\Venue::class)
        <a href="{{ route('admin.venues.index') }}" @class(['is-active' => request()->routeIs('admin.venues.*')])><small>05</small>Venues</a>
    @endcan
    @can('viewAny', App\Models\Organisation::class)
        <a href="{{ route('admin.organisations.index') }}" @class(['is-active' => request()->routeIs('admin.organisations.*')])><small>06</small>Organisations</a>
    @endcan
</nav>
