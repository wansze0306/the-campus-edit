{{-- Module: User Management (Module 4) | Author: Rafael Hon Zhong Hang --}}
@extends('layouts.app')

@section('title', 'Create Account')

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Administration / Users / New</div>
            <h1>Create an account<span>.</span></h1>
        </div>
        <p>Create club representative, administrator, external organisation or student accounts. Administrator accounts require a stronger password.</p>
    </div>

    <section class="card" style="max-width: 640px;">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf

            <div class="form-group">
                <label for="role">Account type</label>
                <select id="role" name="role" required>
                    <option value="" disabled @selected(! old('role'))>Select an account type</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->name }}" @selected(old('role') === $role->name)>{{ $role->label }}</option>
                    @endforeach
                </select>
                @error('role')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="name">Full name</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required>
                @error('name')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required>
                @error('email')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="password">Temporary password</label>
                <input type="password" id="password" name="password" autocomplete="new-password" required>
                <p class="field-hint">Administrators: at least 12 characters with upper and lower case letters, numbers and symbols. Others: at least 8 characters with letters and numbers.</p>
                @error('password')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation">Confirm password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn btn-with-icon">@include('partials.icon', ['name' => 'plus', 'size' => 15]) CREATE ACCOUNT</button>
            &nbsp; <a href="{{ route('admin.users.index') }}" class="td-muted link-with-icon">@include('partials.icon', ['name' => 'arrow-left', 'size' => 13]) Cancel</a>
        </form>
    </section>

@endsection
