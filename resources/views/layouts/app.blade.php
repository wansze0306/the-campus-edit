{{-- Module: User Management (Module 4) | Author: Rafael Hon Zhong Hang --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') — THE CAMPUS EDIT</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/campus-app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ui-polish.css') }}">
    @stack('styles')
</head>
<body>

<header class="app-header">
    <div class="container app-nav">
        <a href="{{ route('home') }}" class="app-logo">THE CAMPUS EDIT.</a>

        <nav class="app-links" aria-label="Main navigation">
            <a href="{{ route('home') }}" class="nav-with-icon">@include('partials.icon', ['name' => 'home', 'size' => 14]) Home</a>
            <a href="{{ route('events.index') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('events.*')])>@include('partials.icon', ['name' => 'calendar', 'size' => 14]) All Events</a>
            @can('viewAny', App\Models\Event::class)
                <a href="{{ route('manage.dashboard') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('manage.*', 'admin.approvals.*', 'admin.categories.*', 'admin.venues.*', 'admin.organisations.*')])>@include('partials.icon', ['name' => 'layout', 'size' => 14]) Event Management</a>
            @endcan
            {{-- My Registrations link added by Module 2 - Event Registration (Gan Li Hui). --}}
            @can('viewAny', App\Models\Registration::class)
                <a href="{{ route('registrations.index') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('registrations.*')])>@include('partials.icon', ['name' => 'ticket', 'size' => 14]) My Registrations</a>
                {{-- My Attendance link added by Module 3 - Attendance Management (Lee Wen Bin). --}}
                <a href="{{ route('attendance.mine') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('attendance.mine')])>@include('partials.icon', ['name' => 'check-square', 'size' => 14]) My Attendance</a>
            @endcan
            <a href="{{ route('profile.edit') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('profile.*')])>@include('partials.icon', ['name' => 'user', 'size' => 14]) My Profile</a>
            @can('viewAny', App\Models\User::class)
                <a href="{{ route('admin.users.index') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('admin.users.*')])>@include('partials.icon', ['name' => 'users', 'size' => 14]) User Management</a>
            @endcan
        </nav>

        <div class="app-user">
            @include('partials.role-nav-identity')
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="link-button nav-with-icon">@include('partials.icon', ['name' => 'log-out', 'size' => 14]) LOG OUT</button>
            </form>
        </div>
    </div>
</header>

<main class="page">
    <div class="container">
        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-error" role="alert">{{ session('error') }}</div>
        @endif

        @yield('content')
    </div>
</main>

<footer class="app-footer">
    © 2026 THE CAMPUS EDIT · TAR UMT
</footer>

<script src="{{ asset('js/campus-app.js') }}" defer></script>
@stack('scripts')

</body>
</html>
