{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@extends('layouts.app')

@section('title', $venue->exists ? 'Edit Venue' : 'New Venue')

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Administration / Venues / {{ $venue->exists ? 'Edit' : 'New' }}</div>
            <h1>{{ $venue->exists ? 'Edit venue' : 'New venue' }}<span>.</span></h1>
        </div>
    </div>

    @include('events.manage.partials.section-index')
    @include('events.manage.partials.errors')

    <section class="card" style="max-width: 640px;">
        <form method="POST" action="{{ $venue->exists ? route('admin.venues.update', $venue) : route('admin.venues.store') }}" novalidate>
            @csrf
            @if ($venue->exists)
                @method('PUT')
            @endif

            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" maxlength="120" required value="{{ old('name', $venue->name) }}" @error('name') aria-invalid="true" @enderror>
                @error('name') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
                <label for="location">Location</label>
                <input type="text" id="location" name="location" maxlength="255" required value="{{ old('location', $venue->location) }}" placeholder="Building, floor or room" @error('location') aria-invalid="true" @enderror>
                @error('location') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
                <label for="capacity">Capacity</label>
                <input type="number" id="capacity" name="capacity" min="1" max="20000" required value="{{ old('capacity', $venue->capacity) }}" @error('capacity') aria-invalid="true" @enderror>
                <p class="field-hint">Maximum number of participants. Event capacity cannot exceed this number.</p>
                @error('capacity') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
                <input type="hidden" name="is_active" value="0">
                <label class="checkbox"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $venue->is_active))> Active (available for new events)</label>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn" data-loading-text="SAVING">{{ $venue->exists ? 'SAVE CHANGES' : 'CREATE VENUE' }}</button>
                <a href="{{ route('admin.venues.index') }}" class="td-muted">Cancel</a>
            </div>
        </form>
    </section>

@endsection
