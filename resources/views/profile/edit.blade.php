{{-- Module: User Management (Module 4) | Author: Rafael Hon Zhong Hang --}}
@extends('layouts.app')

@section('title', 'My Profile')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/registrations.css') }}">
@endpush

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Your account / Profile</div>
            <h1>My profile<span>.</span></h1>
        </div>
        <p>Keep your details up to date so organisers can reach you about the events you join.</p>
    </div>

    @if ($user->assignedRole)
        <section class="role-identity-card role-{{ $user->assignedRole->name }}" aria-labelledby="role-identity-heading" style="margin-bottom: 24px;">
            <div class="role-identity-head">
                <div class="role-identity-mark" aria-hidden="true">
                    @include('partials.icon', ['name' => $user->assignedRole->icon(), 'size' => 22])
                </div>
                <div>
                    <div class="eyebrow">Role identity</div>
                    <h3 id="role-identity-heading">{{ $user->name }}</h3>
                </div>
            </div>
            <div class="role-identity-meta">
                <div><strong>Email</strong> · {{ $user->email }}</div>
                <div>
                    <strong>Role</strong> ·
                    @include('partials.role-badge', ['role' => $user->assignedRole, 'size' => 12])
                </div>
                @if ($user->organisation)
                    <div><strong>Organisation</strong> · {{ $user->organisation->name }}</div>
                @endif
                <p class="field-hint" style="margin: 0;">Your role is assigned by an administrator and cannot be changed here.</p>
            </div>
        </section>
    @endif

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

                <button type="submit" class="btn btn-with-icon">@include('partials.icon', ['name' => 'check', 'size' => 15]) SAVE CHANGES</button>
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

                <button type="submit" class="btn btn-with-icon">@include('partials.icon', ['name' => 'shield', 'size' => 15]) UPDATE PASSWORD</button>
            </form>
        </section>

    </div>

    <section class="card" style="margin-top: 24px;" aria-labelledby="history-heading">
        <div class="eyebrow">03 / Participation</div>
        <h2 id="history-heading">Registration history</h2>
        <p class="card-note">Member since {{ $user->created_at?->campus()->format('d M Y') }}.</p>

        {{-- Registration history added by Module 2 - Event Registration (Gan Li Hui), from the Registration History API. --}}
        @if ($registrationHistory === null)
            <p class="card-note">Event registration is available to student accounts.</p>
        @elseif (! $registrationHistory->isSuccess())
            <p class="card-note">Your registration history is temporarily unavailable. Please try again later.</p>
        @elseif (empty($registrationHistory->data['registrations']))
            <p class="card-note">You have not registered for any events yet. <a href="{{ route('events.index') }}" class="text-link">EXPLORE EVENTS</a></p>
        @else
            <ul class="profile-registrations">
                @foreach ($registrationHistory->data['registrations'] as $item)
                    <li>
                        <strong>{{ $item['event']['title'] ?? 'Event' }}</strong>
                        <span>
                            {{ isset($item['event']['startAt']) ? \Carbon\CarbonImmutable::parse($item['event']['startAt'])->campus()->format('d M Y, g:i A') : '' }}
                            · {{ $item['status'] === 'registered' ? 'Registered' : 'Cancelled' }}
                            · {{ $item['registrationCode'] }}
                        </span>
                    </li>
                @endforeach
            </ul>
            <p class="card-note">All times are in {{ \App\Support\CampusTime::LABEL }}.</p>
            <a href="{{ route('registrations.index') }}" class="text-link">VIEW ALL MY REGISTRATIONS &nearr;</a>
        @endif
    </section>

@endsection
