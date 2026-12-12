{{-- Module: Attendance Management (Module 3) | Author: Lee Wen Bin --}}
@extends('layouts.app')

@section('title', 'Correct a check-in — '.$event->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/attendance.css') }}">
@endpush

@section('content')

    @include('attendance.manage.partials.header', [
        'heading' => 'Correct a check-in',
        'backUrl' => route('manage.events.attendance.records', $event),
        'backLabel' => '← BACK TO RECORDS',
    ])

    <div class="attendance-review">
        <section class="attendance-panel" aria-labelledby="record-heading">
            <div class="eyebrow">Check-in</div>
            <h2 id="record-heading">{{ $participantName ?? 'Name unavailable' }}</h2>
            <dl class="attendance-facts">
                <div><dt>Reference</dt><dd>{{ $attendance->registration->registration_code }}</dd></div>
                <div><dt>Event</dt><dd>{{ $event->title }}</dd></div>
                <div><dt>Checked in</dt><dd>{{ $attendance->checked_in_at->campus()->format('d M Y, g:i A') }} (MYT) · {{ $attendance->methodLabel() }}</dd></div>
                <div><dt>Recorded by</dt><dd>{{ $attendance->checkedInBy?->name }}</dd></div>
                <div>
                    <dt>Status</dt>
                    <dd>
                        @if ($attendance->isCurrent())
                            <span class="attendance-badge is-in">Checked in</span>
                        @else
                            <span class="attendance-badge is-voided">Corrected</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        <section class="attendance-panel" aria-labelledby="correct-heading">
            <div class="eyebrow">Correction</div>
            <h2 id="correct-heading">Undo this check-in</h2>

            @if (! $attendance->isCurrent())
                <p class="attendance-hint">This check-in has already been corrected.</p>
            @elseif (! $windowOpen)
                <p class="attendance-hint">Check-ins can only be corrected while the check-in window is open. {{ $windowMessage }}</p>
            @else
                <p class="attendance-hint">Use this when someone was checked in by mistake. The record is kept with your name and reason, and the participant can be checked in again afterwards.</p>
                <form method="POST" action="{{ route('manage.events.attendance.correct.update', [$event, $attendance]) }}">
                    @csrf
                    <label for="void_reason">Reason</label>
                    <textarea id="void_reason" name="void_reason" rows="4" maxlength="255" required minlength="5" @if ($errors->has('void_reason')) aria-invalid="true" aria-describedby="void_reason_error" @endif>{{ old('void_reason') }}</textarea>
                    @error('void_reason')
                        <div class="field-error" id="void_reason_error">{{ $message }}</div>
                    @enderror
                    <button type="submit" class="btn btn-danger">CORRECT CHECK-IN</button>
                </form>
            @endif
        </section>
    </div>

@endsection
