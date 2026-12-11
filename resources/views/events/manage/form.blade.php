{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@extends('layouts.app')

@php
    $editing = $event->exists;
    $dt = fn ($value) => \App\Support\CampusTime::toInput($value);
@endphp

@section('title', $editing ? 'Edit Event' : 'Create Event')

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Event Management / Events / {{ $editing ? 'Edit' : 'New' }}</div>
            <h1>{{ $editing ? 'Edit event' : 'Create an event' }}<span>.</span></h1>
        </div>
        <p>
            @if ($editing)
                Changes are saved to this {{ strtolower($event->state()->label()) }}. Published events are locked to protect registered students.
            @else
                New events are saved as drafts. Nothing is visible to students until the event is approved and published.
            @endif
        </p>
    </div>

    @include('events.manage.partials.section-index')
    @include('events.manage.partials.errors')

    @if ($editing && $event->status === 'rejected' && ($rejection = $event->latestRejection()))
        <div class="callout" style="margin-bottom: 24px;">
            <strong>Reviewer remarks</strong>
            {{ $rejection->remarks }}
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data" novalidate
          action="{{ $editing ? route('manage.events.update', $event) : route('manage.events.store') }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="form-layout">
            <section class="card">
                <div class="eyebrow">01 / The story</div>
                <h2>Event details</h2>

                <div class="form-group">
                    <label for="title">Title</label>
                    <input type="text" id="title" name="title" maxlength="150" required
                           value="{{ old('title', $event->title) }}" @error('title') aria-invalid="true" @enderror>
                    @error('title') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" maxlength="5000" required @error('description') aria-invalid="true" @enderror>{{ old('description', $event->description) }}</textarea>
                    <p class="field-hint">At least 20 characters. Plain text only; line breaks are kept.</p>
                    @error('description') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="event_category_id">Category</label>
                        <select id="event_category_id" name="event_category_id" required @error('event_category_id') aria-invalid="true" @enderror>
                            <option value="">Select a category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) old('event_category_id', $event->event_category_id) === $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('event_category_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    @if (auth()->user()->isAdministrator())
                        <div class="form-group">
                            <label for="organisation_id">Organiser</label>
                            <select id="organisation_id" name="organisation_id" @error('organisation_id') aria-invalid="true" @enderror>
                                <option value="">TAR UMT (internal event)</option>
                                @foreach ($organisations as $organisation)
                                    <option value="{{ $organisation->id }}" @selected((int) old('organisation_id', $event->organisation_id) === $organisation->id)>{{ $organisation->name }}</option>
                                @endforeach
                            </select>
                            @error('organisation_id') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <div class="form-group">
                            <label>Organiser</label>
                            <input type="text" value="{{ auth()->user()->organisation?->name }}" disabled>
                            <p class="field-hint">Events are always created for your own organisation.</p>
                        </div>
                    @endif
                </div>

                <div class="eyebrow" style="margin-top: 12px;">02 / When and where</div>
                <h2>Schedule and venue</h2>
                <p class="field-hint" style="margin: -8px 0 18px;">All times are in {{ \App\Support\CampusTime::LABEL }}.</p>

                <div class="form-row">
                    <div class="form-group">
                        <label for="start_at">Starts</label>
                        <input type="datetime-local" id="start_at" name="start_at" required
                               value="{{ old('start_at', $dt($event->start_at)) }}" @error('start_at') aria-invalid="true" @enderror>
                        @error('start_at') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-group">
                        <label for="end_at">Ends</label>
                        <input type="datetime-local" id="end_at" name="end_at" required
                               value="{{ old('end_at', $dt($event->end_at)) }}" @error('end_at') aria-invalid="true" @enderror>
                        @error('end_at') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="venue_id">Venue</label>
                        <select id="venue_id" name="venue_id" required data-capacity-target="capacity" data-capacity-hint="capacity-hint" @error('venue_id') aria-invalid="true" @enderror>
                            <option value="">Select a venue</option>
                            @foreach ($venues as $venue)
                                <option value="{{ $venue->id }}" data-capacity="{{ $venue->capacity }}" @selected((int) old('venue_id', $event->venue_id) === $venue->id)>{{ $venue->name }} ({{ $venue->capacity }})</option>
                            @endforeach
                        </select>
                        @error('venue_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-group">
                        <label for="capacity">Participant capacity</label>
                        <input type="number" id="capacity" name="capacity" min="1" max="20000" required
                               value="{{ old('capacity', $event->capacity) }}" @error('capacity') aria-invalid="true" @enderror>
                        <p class="field-hint" id="capacity-hint">Choose a venue to see its capacity.</p>
                        @error('capacity') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="registration_deadline">Registration closes (optional)</label>
                    <input type="datetime-local" id="registration_deadline" name="registration_deadline"
                           value="{{ old('registration_deadline', $dt($event->registration_deadline)) }}" @error('registration_deadline') aria-invalid="true" @enderror>
                    <p class="field-hint">Leave empty to accept registrations until the event starts.</p>
                    @error('registration_deadline') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </section>

            <div style="display: grid; gap: 24px;">
                <section class="card">
                    <div class="eyebrow">03 / The cover</div>
                    <h2>Banner image</h2>

                    @if ($event->bannerUrl())
                        <div class="current-banner">
                            <img class="banner-preview" src="{{ $event->bannerUrl() }}" alt="Current banner for {{ $event->title }}">
                            <label class="checkbox"><input type="checkbox" name="remove_banner" value="1" @checked(old('remove_banner'))> Remove the current image</label>
                        </div>
                    @endif

                    <div class="dropzone" data-dropzone data-max-kb="{{ \App\Http\Requests\EventManagement\EventRequest::BANNER_MAX_KB }}" data-min-width="600" data-min-height="300">
                        <input type="file" id="banner" name="banner" class="dropzone-input"
                               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                               aria-describedby="banner-hint banner-feedback" @error('banner') aria-invalid="true" @enderror>
                        <label for="banner" class="dropzone-area" data-dropzone-area>
                            <span class="dropzone-icon" aria-hidden="true">&uarr;</span>
                            <strong>{{ $event->bannerUrl() ? 'Drop a new image to replace the banner' : 'Drag and drop an image here' }}</strong>
                            <span>or <span class="dropzone-browse">browse your files</span></span>
                        </label>
                        <div class="dropzone-preview" data-dropzone-preview hidden>
                            <img src="" alt="Preview of the selected banner" data-dropzone-image>
                            <div class="dropzone-meta">
                                <div class="dropzone-file">
                                    <strong data-dropzone-name></strong>
                                    <span data-dropzone-size></span>
                                </div>
                                <div class="dropzone-actions">
                                    <button type="button" class="btn btn-ghost btn-small" data-dropzone-replace>REPLACE</button>
                                    <button type="button" class="btn btn-danger btn-small" data-dropzone-remove>REMOVE</button>
                                </div>
                            </div>
                        </div>
                        <p class="field-hint" id="banner-hint">JPG, JPEG, PNG or WebP, up to 2 MB, at least 600 x 300 pixels.</p>
                        <p class="field-error" id="banner-feedback" role="alert" data-dropzone-feedback></p>
                        @error('banner') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </section>

                <section class="card side-note">
                    <div class="eyebrow">How it works</div>
                    <h2>From draft to published</h2>
                    <ol>
                        <li>Save the event as a draft and edit it as often as you need.</li>
                        <li>Submit it for approval. It is locked while an administrator reviews it.</li>
                        <li>Approved events are published and open for registration.</li>
                        <li>If it is rejected, revise it using the remarks and submit again.</li>
                    </ol>
                </section>

                <div class="form-actions">
                    <button type="submit" class="btn" data-loading-text="SAVING">{{ $editing ? 'SAVE CHANGES' : 'SAVE AS DRAFT' }}</button>
                    <a href="{{ $editing ? route('manage.events.show', $event) : route('manage.events.index') }}" class="td-muted">Cancel</a>
                </div>
            </div>
        </div>
    </form>

@endsection
