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
</head>
<body>

<header class="app-header">
    <div class="container app-nav">
        <a href="{{ route('home') }}" class="app-logo">THE CAMPUS EDIT.</a>

        <nav class="app-links" aria-label="Main navigation">
            <a href="{{ route('home') }}">Home</a>
            <a href="{{ route('profile.edit') }}" @class(['is-active' => request()->routeIs('profile.*')])>My Profile</a>
            @can('viewAny', App\Models\User::class)
                <a href="{{ route('admin.users.index') }}" @class(['is-active' => request()->routeIs('admin.users.*')])>User Management</a>
            @endcan
        </nav>

        <div class="app-user">
            <span>{{ auth()->user()->name }}</span>
            <span class="role-badge role-{{ auth()->user()->assignedRole?->name }}">
                {{ auth()->user()->assignedRole?->label }}
            </span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="link-button">LOG OUT</button>
            </form>
        </div>
    </div>
</header>

<main class="page">
    <div class="container">
        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        @yield('content')
    </div>
</main>

<footer class="app-footer">
    © 2026 THE CAMPUS EDIT · TAR UMT
</footer>

</body>
</html>
