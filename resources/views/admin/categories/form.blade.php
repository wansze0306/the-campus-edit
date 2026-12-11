{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@extends('layouts.app')

@section('title', $category->exists ? 'Edit Category' : 'New Category')

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Administration / Categories / {{ $category->exists ? 'Edit' : 'New' }}</div>
            <h1>{{ $category->exists ? 'Edit category' : 'New category' }}<span>.</span></h1>
        </div>
    </div>

    @include('events.manage.partials.section-index')
    @include('events.manage.partials.errors')

    <section class="card" style="max-width: 640px;">
        <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" novalidate>
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif

            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" maxlength="80" required value="{{ old('name', $category->name) }}" @error('name') aria-invalid="true" @enderror>
                @error('name') <p class="field-error">{{ $message }}</p> @enderror
                @error('slug') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
                <label for="description">Description (optional)</label>
                <textarea id="description" name="description" maxlength="255" style="min-height: 90px;">{{ old('description', $category->description) }}</textarea>
                @error('description') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
                <input type="hidden" name="is_active" value="0">
                <label class="checkbox"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))> Active (available for new events)</label>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn" data-loading-text="SAVING">{{ $category->exists ? 'SAVE CHANGES' : 'CREATE CATEGORY' }}</button>
                <a href="{{ route('admin.categories.index') }}" class="td-muted">Cancel</a>
            </div>
        </form>
    </section>

@endsection
