{{-- Module: Attendance Management (Module 3) | Author: Lee Wen Bin --}}
@php
    $dashboardCurrent = request()->routeIs('manage.events.attendance.index') && ! request()->routeIs('manage.events.attendance.check-in.*');
    $manualCurrent = request()->routeIs('manage.events.attendance.check-in.*');
    $scanCurrent = request()->routeIs('manage.events.attendance.scan*');
    $recordsCurrent = request()->routeIs('manage.events.attendance.records', 'manage.events.attendance.correct.*');
@endphp
<div class="page-heading">
    <div>
        <div class="eyebrow">Event Management / Events / #{{ $event->id }} / Attendance</div>
        <h1>{{ $heading }}<span>.</span></h1>
    </div>
    <a href="{{ $backUrl ?? route('manage.events.show', $event) }}" class="text-link">{{ $backLabel ?? '← BACK TO EVENT' }}</a>
</div>

@include('events.manage.partials.section-index')

<nav class="attendance-tabs" aria-label="Attendance sections" data-attendance-tabs>
    <a href="{{ route('manage.events.attendance.index', $event) }}"
       data-attendance-tab="dashboard"
       class="nav-with-icon"
       @class(['is-current' => $dashboardCurrent])
       @if ($dashboardCurrent) aria-current="page" @endif>@include('partials.icon', ['name' => 'layout', 'size' => 13]) Dashboard &amp; participants</a>
    <a href="{{ route('manage.events.attendance.index', $event) }}#participant-list"
       data-attendance-tab="manual"
       class="nav-with-icon"
       @class(['is-current' => $manualCurrent])
       @if ($manualCurrent) aria-current="page" @endif>@include('partials.icon', ['name' => 'check', 'size' => 13]) Manual check-in</a>
    <a href="{{ route('manage.events.attendance.scan', $event) }}"
       data-attendance-tab="scan"
       class="nav-with-icon"
       @class(['is-current' => $scanCurrent])
       @if ($scanCurrent) aria-current="page" @endif>@include('partials.icon', ['name' => 'scan', 'size' => 13]) QR scanner</a>
    <a href="{{ route('manage.events.attendance.records', $event) }}"
       data-attendance-tab="records"
       class="nav-with-icon"
       @class(['is-current' => $recordsCurrent])
       @if ($recordsCurrent) aria-current="page" @endif>@include('partials.icon', ['name' => 'pencil', 'size' => 13]) Records &amp; corrections</a>
</nav>
