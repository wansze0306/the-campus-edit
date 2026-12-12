{{-- Module: User Management (Module 4) | Author: Rafael Hon Zhong Hang --}}
@extends('auth.layout')

@section('title', 'Sign In')

@section('content')

    <div class="auth-eyebrow">
        WELCOME BACK / YOUR CAMPUS AWAITS
    </div>

    <h2>
        Welcome back<span>.</span>
    </h2>

    <p class="auth-subtitle">
        Sign in to discover events, manage your registrations
        and continue your campus journey.
    </p>


    @if(session('status'))
        <div class="auth-alert">
            {{ session('status') }}
        </div>
    @endif


    @if($errors->any())
        <div class="auth-error-box">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif


    <form
        method="POST"
        action="{{ route('login.store') }}"
        class="auth-form">

        @csrf

        <div class="form-group">

            <label for="email">
                EMAIL ADDRESS
            </label>

            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                placeholder="Enter your email address"
                autocomplete="email"
                required
                autofocus>

        </div>


        <div class="form-group">

            <label for="password">
                PASSWORD
            </label>

            <div class="password-wrapper">

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required>

                <button
                    type="button"
                    class="password-toggle"
                    data-target="password">
                    SHOW
                </button>

            </div>

        </div>


        <div class="form-options">

            <label class="remember-label">

                <input
                    type="checkbox"
                    name="remember"
                    value="1">

                Remember me

            </label>

        </div>


        <button type="submit" class="auth-submit">
            SIGN IN TO YOUR ACCOUNT →
        </button>

    </form>


    <div class="auth-switch">
        New to THE CAMPUS EDIT?

        <a href="{{ route('register') }}">
            Create an account
        </a>
    </div>


    <section class="auth-role-guide" aria-labelledby="role-guide-heading">
        <div class="auth-role-guide-intro">
            <p class="auth-role-guide-eyebrow">ACCOUNT TYPES</p>
            <h3 id="role-guide-heading">Four roles on campus.</h3>
            <p>
                Accounts are assigned by the university. These cards explain what each
                role can do — they are informational only and do not change your access.
            </p>
        </div>

        <div class="auth-role-grid">
            @foreach (\App\Models\Role::guideCatalogue() as $guideRole)
                <article class="auth-role-card role-{{ $guideRole['name'] }}">
                    <div class="auth-role-icon" aria-hidden="true">
                        @include('partials.icon', ['name' => $guideRole['icon'], 'size' => 18])
                    </div>
                    <h4>{{ $guideRole['label'] }}</h4>
                    <p>{{ $guideRole['description'] }}</p>
                </article>
            @endforeach
        </div>
    </section>


    <div class="auth-footer">
        © 2026 THE CAMPUS EDIT · TAR UMT
    </div>

@endsection
