{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@php
    $statusIcon = match ($event->status) {
        'draft' => 'pencil',
        'pending_approval' => 'clock',
        'published' => 'check',
        'rejected' => 'x',
        'cancelled' => 'alert',
        default => 'circle',
    };
@endphp
<span class="status status-{{ $event->status }} status-with-icon">@include('partials.icon', ['name' => $statusIcon, 'size' => 12]){{ $event->state()->label() }}</span>
