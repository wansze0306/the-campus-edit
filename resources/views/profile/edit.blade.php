{{-- Module: User Management (Module 4) | Author: Rafael Hon Zhong Hang --}}
@extends('layouts.app')

@section('title', 'My Profile')

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Your account / Profile</div>
            <h1>My profile<span>.</span></h1>
        </div>
        <p>Keep your details up to date so organisers can reach you about the events you join.</p>
    </div>

    <div class="grid-two">

        <section class="card" aria-labelledby="details-heading">
            <div class="eyebrow">01 / Personal details</div>
            <h2 id="details-heading">Account details</h2>

            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PATCH')

                <div class="form-group">
                    <label for="name">Full name</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required>
                    @error('name')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required>
                    @error('email')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label>Role</label>
                    <p><span class="role-badge role-{{ $user->assignedRole?->name }}">{{ $user->assignedRole?->label }}</span></p>
                    <p class="field-hint">Roles can only be changed by an administrator.</p>
                </div>

                <button type="submit" class="btn">SAVE CHANGES</button>
            </form>
        </section>

        <section class="card" aria-labelledby="password-heading">
            <div class="eyebrow">02 / Security</div>
            <h2 id="password-heading">Change password</h2>

            <form method="POST" action="{{ route('profile.password.update') }}">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="current_password">Current password</label>
                    <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                    @error('current_password', 'updatePassword')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password">New password</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" required>
                    <p class="field-hint">
                        @if ($user->isAdministrator())
                            At least 12 characters, with upper and lower case letters, numbers and symbols.
                        @else
                            At least 8 characters, including letters and numbers.
                        @endif
                    </p>
                    @error('password', 'updatePassword')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Confirm new password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                </div>

                <button type="submit" class="btn">UPDATE PASSWORD</button>
            </form>
        </section>

    </div>

    <section class="card" style="margin-top: 24px;" aria-labelledby="history-heading">
        <div class="eyebrow">03 / Participation</div>
        <h2 id="history-heading">Registration history</h2>
        <p class="card-note">
            Member since {{ $user->created_at?->campus()->format('d M Y') }}.
            Your event registration history will appear here once the Event Registration module is connected.
        </p>
    </section>

@endsection
