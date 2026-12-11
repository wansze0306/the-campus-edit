{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@extends('layouts.app')

@section('title', $organisation->exists ? 'Edit Organisation' : 'New Organisation')

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Administration / Organisations / {{ $organisation->exists ? 'Edit' : 'New' }}</div>
            <h1>{{ $organisation->exists ? 'Edit organisation' : 'New organisation' }}<span>.</span></h1>
        </div>
        <p>Clubs and societies are managed by club representatives. External organisations are approved partners managed by external organisation users.</p>
    </div>

    @include('events.manage.partials.section-index')
    @include('events.manage.partials.errors')

    <section class="card" style="max-width: 720px;">
        <form method="POST" action="{{ $organisation->exists ? route('admin.organisations.update', $organisation) : route('admin.organisations.store') }}" novalidate>
            @csrf
            @if ($organisation->exists)
                @method('PUT')
            @endif

            <div class="form-row">
                <div class="form-group">
                    <label for="name">Name</label>
                    <input type="text" id="name" name="name" maxlength="150" required value="{{ old('name', $organisation->name) }}" @error('name') aria-invalid="true" @enderror>
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label for="type">Type</label>
                    <select id="type" name="type" required @error('type') aria-invalid="true" @enderror>
                        <option value="">Select a type</option>
                        @foreach (App\Models\Organisation::types() as $value => $label)
                            <option value="{{ $value }}" @selected(old('type', $organisation->type) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="contact_email">Contact email (optional)</label>
                    <input type="email" id="contact_email" name="contact_email" maxlength="255" value="{{ old('contact_email', $organisation->contact_email) }}" @error('contact_email') aria-invalid="true" @enderror>
                    @error('contact_email') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label for="website">Website (optional)</label>
                    <input type="url" id="website" name="website" maxlength="255" placeholder="https://" value="{{ old('website', $organisation->website) }}" @error('website') aria-invalid="true" @enderror>
                    @error('website') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="description">Description (optional)</label>
                <textarea id="description" name="description" maxlength="2000" style="min-height: 110px;">{{ old('description', $organisation->description) }}</textarea>
                @error('description') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
                <input type="hidden" name="is_active" value="0">
                <label class="checkbox"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $organisation->is_active))> Active (members can manage events)</label>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn" data-loading-text="SAVING">{{ $organisation->exists ? 'SAVE CHANGES' : 'CREATE ORGANISATION' }}</button>
                <a href="{{ $organisation->exists ? route('admin.organisations.show', $organisation) : route('admin.organisations.index') }}" class="td-muted">Cancel</a>
            </div>
        </form>
    </section>

@endsection
