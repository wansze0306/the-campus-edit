{{-- Role indicator: icon + label. Never colour-only. Guests must not render this. --}}
@php
    /** @var \App\Models\Role|null $role */
    $role = $role ?? null;
    $size = (int) ($size ?? 12);
    $showLabel = $showLabel ?? true;
@endphp
@if ($role)
    <span class="role-badge role-{{ $role->name }}" title="{{ $role->label }}">
        @include('partials.icon', ['name' => $role->icon(), 'size' => $size, 'class' => 'role-badge-icon'])
        @if ($showLabel)
            <span class="role-badge-label">{{ $role->label }}</span>
        @endif
    </span>
@endif
