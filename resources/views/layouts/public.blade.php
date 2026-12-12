{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
{{-- Public pages: works for guests and every signed-in role. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('description', 'Browse every published campus event at TAR UMT.')">
    @hasSection('robots')
        <meta name="robots" content="@yield('robots')">
    @endif
    <title>@yield('title') — THE CAMPUS EDIT</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/campus-app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ui-polish.css') }}">
    <link rel="stylesheet" href="{{ asset('css/events-public.css') }}">
    {{-- Registration styles added by Module 2 - Event Registration (Gan Li Hui). --}}
    <link rel="stylesheet" href="{{ asset('css/registrations.css') }}">
    {{-- Style and script stacks used by Module 3 - Attendance Management (Lee Wen Bin). --}}
    @stack('styles')
</head>
<body class="public-page">

<header class="public-header">
    <div class="container public-nav">
        <a href="{{ route('home') }}" class="app-logo">THE CAMPUS EDIT.</a>

        <nav class="public-links" aria-label="Main navigation">
            <a href="{{ route('home') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('home')])>@include('partials.icon', ['name' => 'home', 'size' => 14]) Home</a>
            <a href="{{ route('events.index') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('events.*')]) @if (request()->routeIs('events.index')) aria-current="page" @endif>@include('partials.icon', ['name' => 'calendar', 'size' => 14]) All Events</a>
            <a href="{{ route('home') }}#timeline" class="nav-with-icon">@include('partials.icon', ['name' => 'clock', 'size' => 14]) Timeline</a>
            <a href="{{ route('home') }}#moments" class="nav-with-icon">@include('partials.icon', ['name' => 'images', 'size' => 14]) Campus Life</a>
        </nav>

        <div class="public-account">
            @auth
                @include('partials.role-nav-identity')
                @can('viewAny', App\Models\Event::class)
                    <a href="{{ route('manage.dashboard') }}" class="nav-with-icon">@include('partials.icon', ['name' => 'layout', 'size' => 14]) Manage Events</a>
                @endcan
                @can('viewAny', App\Models\Registration::class)
                    <a href="{{ route('registrations.index') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('registrations.*')])>@include('partials.icon', ['name' => 'ticket', 'size' => 14]) My Registrations</a>
                    {{-- My Attendance link added by Module 3 - Attendance Management (Lee Wen Bin). --}}
                    <a href="{{ route('attendance.mine') }}" class="nav-with-icon" @class(['is-active' => request()->routeIs('attendance.mine')])>@include('partials.icon', ['name' => 'check-square', 'size' => 14]) My Attendance</a>
                @endcan
                <a href="{{ route('profile.edit') }}" class="nav-with-icon">@include('partials.icon', ['name' => 'user', 'size' => 14]) My Profile</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="link-button nav-with-icon">@include('partials.icon', ['name' => 'log-out', 'size' => 14]) LOG OUT</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="nav-with-icon">@include('partials.icon', ['name' => 'user', 'size' => 14]) Sign In</a>
                <a href="{{ route('register') }}" class="public-cta nav-with-icon">JOIN THE EDIT @include('partials.icon', ['name' => 'arrow-right', 'size' => 14])</a>
            @endauth
        </div>
    </div>
</header>

<main class="public-main">
    @yield('content')
</main>

<footer class="public-footer">
    <div class="container public-footer-inner">
        <span class="app-logo">THE CAMPUS EDIT.</span>
        <span>Campus events at TAR UMT · All times are {{ \App\Support\CampusTime::LABEL }}</span>
        <span>© 2026 THE CAMPUS EDIT</span>
    </div>
</footer>

<script src="{{ asset('js/campus-app.js') }}" defer></script>
@stack('scripts')
</body>
</html>
