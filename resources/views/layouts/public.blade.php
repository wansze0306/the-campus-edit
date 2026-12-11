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
    <link rel="stylesheet" href="{{ asset('css/events-public.css') }}">
    {{-- Registration styles added by Module 2 - Event Registration (Gan Li Hui). --}}
    <link rel="stylesheet" href="{{ asset('css/registrations.css') }}">
</head>
<body class="public-page">

<header class="public-header">
    <div class="container public-nav">
        <a href="{{ route('home') }}" class="app-logo">THE CAMPUS EDIT.</a>

        <nav class="public-links" aria-label="Main navigation">
            <a href="{{ route('home') }}">Home</a>
            <a href="{{ route('events.index') }}" @class(['is-active' => request()->routeIs('events.*')]) @if (request()->routeIs('events.index')) aria-current="page" @endif>All Events</a>
            <a href="{{ route('home') }}#timeline">Timeline</a>
            <a href="{{ route('home') }}#moments">Campus Life</a>
        </nav>

        <div class="public-account">
            @auth
                @can('viewAny', App\Models\Event::class)
                    <a href="{{ route('manage.dashboard') }}">Manage Events</a>
                @endcan
                @can('viewAny', App\Models\Registration::class)
                    <a href="{{ route('registrations.index') }}" @class(['is-active' => request()->routeIs('registrations.*')])>My Registrations</a>
                @endcan
                <a href="{{ route('profile.edit') }}">My Profile</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="link-button">LOG OUT</button>
                </form>
            @else
                <a href="{{ route('login') }}">Sign In</a>
                <a href="{{ route('register') }}" class="public-cta">JOIN THE EDIT &nearr;</a>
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
</body>
</html>
