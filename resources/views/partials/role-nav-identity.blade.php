{{-- Authenticated nav identity: user name + role badge. Omit for guests. --}}
@auth
    @php
        $identityUser = $identityUser ?? auth()->user();
        $identityUser?->loadMissing('assignedRole');
        $compact = $compact ?? false;
    @endphp
    @if ($identityUser?->assignedRole)
        <div class="role-nav-identity{{ $compact ? ' is-compact' : '' }}" aria-label="Signed in as {{ $identityUser->name }}, {{ $identityUser->assignedRole->label }}">
            <span class="role-nav-name">{{ $identityUser->name }}</span>
            @include('partials.role-badge', ['role' => $identityUser->assignedRole, 'size' => 12])
        </div>
    @endif
@endauth
