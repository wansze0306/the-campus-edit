{{-- Module: User Management (Module 4) | Author: Rafael Hon Zhong Hang --}}
@extends('auth.layout')

@section('title', 'Create Account')

@section('content')

    <div class="auth-eyebrow">
        JOIN OUR CAMPUS COMMUNITY
    </div>

    <h2>
        Create your<br>account<span>.</span>
    </h2>

    <p class="auth-subtitle">
        Join THE CAMPUS EDIT and start discovering
        experiences happening around your campus.
    </p>


    @if($errors->any())
        <div class="auth-error-box">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif


    <form
        method="POST"
        action="{{ route('register.store') }}"
        class="auth-form">

        @csrf

        <div class="form-group">

            <label for="name">
                FULL NAME
            </label>

            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name') }}"
                placeholder="Enter your full name"
                autocomplete="name"
                required>

            @error('name')
                <p class="field-error">{{ $message }}</p>
            @enderror

        </div>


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
                required>

            @error('email')
                <p class="field-error">{{ $message }}</p>
            @enderror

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
                    placeholder="At least 8 characters, letters and numbers"
                    autocomplete="new-password"
                    required>

                <button
                    type="button"
                    class="password-toggle"
                    data-target="password">
                    SHOW
                </button>

            </div>

            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror

        </div>


        <div class="form-group">

            <label for="password_confirmation">
                CONFIRM PASSWORD
            </label>

            <div class="password-wrapper">

                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    placeholder="Confirm your password"
                    autocomplete="new-password"
                    required>

                <button
                    type="button"
                    class="password-toggle"
                    data-target="password_confirmation">
                    SHOW
                </button>

            </div>

        </div>


        <button type="submit" class="auth-submit">
            CREATE MY ACCOUNT →
        </button>

    </form>


    <div class="auth-switch">
        Already have an account?

        <a href="{{ route('login') }}">
            Sign in
        </a>
    </div>


    <div class="auth-footer">
        © 2026 THE CAMPUS EDIT · TAR UMT
    </div>

@endsection
