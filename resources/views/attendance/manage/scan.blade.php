{{-- Module: Attendance Management (Module 3) | Author: Lee Wen Bin --}}
@extends('layouts.app')

@section('title', 'Scan attendance — '.$event->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/attendance.css') }}">
@endpush

@section('content')

    @include('attendance.manage.partials.header', [
        'heading' => 'QR scanner',
        'backUrl' => route('manage.events.attendance.index', $event),
        'backLabel' => '← BACK TO PARTICIPANTS',
    ])

    <div class="attendance-scan"
         id="attendance-scan"
         data-preview-url="{{ route('manage.events.attendance.scan.preview', $event) }}"
         data-confirm-url="{{ route('manage.events.attendance.scan.confirm', $event) }}"
         data-csrf="{{ csrf_token() }}"
         data-secure="{{ $isSecureContext ? '1' : '0' }}">

        <section class="attendance-panel">
            <div class="eyebrow">Event</div>
            <h2>{{ $event->title }}</h2>
            <p class="attendance-hint">
                {{ $event->start_at->campus()->format('l, d M Y · g:i A') }} – {{ $event->end_at->campus()->format('g:i A') }} (MYT)
                · {{ $event->venue?->name }}
            </p>
            @if ($windowOpen)
                <p><span class="attendance-badge is-in">Check-in open</span></p>
            @else
                <div class="attendance-notice is-error" role="status">{{ $windowMessage }}</div>
            @endif

            <div class="attendance-camera" aria-label="Camera scanner">
                <div class="eyebrow">Camera</div>
                <p class="attendance-hint" id="attendance-camera-help">
                    Camera access needs a secure page (HTTPS) or localhost in supported browsers.
                    Ordinary HTTP addresses on a local network usually cannot use the camera — use the manual token field instead.
                </p>
                @unless ($isSecureContext)
                    <p class="attendance-notice is-error" role="status">This page is not a secure context, so the browser will not allow the camera. Paste the token below, or open the site over HTTPS or localhost.</p>
                @endunless
                <div class="attendance-camera-frame" id="attendance-camera-frame">
                    <video id="attendance-camera-video" class="attendance-camera-video" playsinline muted hidden></video>
                    <canvas id="attendance-camera-canvas" class="attendance-camera-canvas" hidden></canvas>
                    <p class="attendance-hint" id="attendance-camera-status" role="status">Camera is off. Start the camera to scan an attendance QR code.</p>
                </div>
                <div class="attendance-scan-actions">
                    <button type="button" class="btn btn-coral btn-with-icon" id="attendance-camera-start" @disabled(! $windowOpen || ! $isSecureContext)>@include('partials.icon', ['name' => 'scan', 'size' => 15]) START SCANNING</button>
                    <button type="button" class="btn btn-ghost btn-with-icon" id="attendance-camera-stop" hidden>@include('partials.icon', ['name' => 'x', 'size' => 15]) STOP CAMERA</button>
                </div>
            </div>
        </section>

        <section class="attendance-panel">
            <div class="eyebrow">Scan or paste</div>
            <h2>Attendance QR</h2>
            <p class="attendance-hint">Scanning never records attendance by itself. Always preview the participant, then confirm. The same server checks apply to camera scans and pasted tokens.</p>

            <label for="attendance-token">QR token</label>
            <textarea id="attendance-token" name="token" rows="4" maxlength="200" placeholder="TCEA1...." autocomplete="off" @disabled(! $windowOpen)></textarea>
            <p class="field-error" id="attendance-token-format" hidden>This does not look like a THE CAMPUS EDIT attendance token (TCEA1…).</p>

            <div class="attendance-scan-actions">
                <button type="button" class="btn btn-with-icon" id="attendance-preview-btn" @disabled(! $windowOpen)>@include('partials.icon', ['name' => 'eye', 'size' => 14]) PREVIEW PARTICIPANT</button>
            </div>

            <div id="attendance-preview" class="attendance-preview" hidden>
                <div class="eyebrow">Participant preview</div>
                <dl class="attendance-facts">
                    <div><dt>Name</dt><dd id="preview-name">—</dd></div>
                    <div><dt>Reference</dt><dd id="preview-code">—</dd></div>
                    <div><dt>Token expires</dt><dd id="preview-expires">—</dd></div>
                </dl>
                <p class="attendance-hint">Check the name against their student card, then confirm to record the check-in.</p>
                <div class="attendance-scan-actions">
                    <button type="button" class="btn btn-coral btn-with-icon" id="attendance-confirm-btn">@include('partials.icon', ['name' => 'check', 'size' => 15]) CONFIRM ATTENDANCE</button>
                    <button type="button" class="btn btn-ghost btn-with-icon" id="attendance-clear-btn">@include('partials.icon', ['name' => 'x', 'size' => 14]) CLEAR</button>
                </div>
            </div>

            <div id="attendance-scan-feedback" class="attendance-notice" hidden role="status"></div>

            <noscript>
                <form method="POST" action="{{ route('manage.events.attendance.scan.confirm', $event) }}" class="attendance-noscript-form">
                    @csrf
                    <label for="token-noscript">QR token</label>
                    <textarea id="token-noscript" name="token" rows="4" maxlength="200" required></textarea>
                    <label class="attendance-check">
                        <input type="checkbox" name="confirm" value="1" required>
                        I have checked the participant's identity.
                    </label>
                    <button type="submit" class="btn btn-coral btn-with-icon">@include('partials.icon', ['name' => 'check', 'size' => 15]) CONFIRM ATTENDANCE</button>
                </form>
            </noscript>
        </section>
    </div>

@endsection

@push('scripts')
    {{-- Local Apache-2.0 jsQR 1.4.0 (vendored). No CDN. See docs/licenses/jsqr-1.4.0/ATTRIBUTION.md --}}
    <script src="{{ asset('js/vendor/jsQR-1.4.0.js') }}" defer></script>
    <script src="{{ asset('js/attendance-scan.js') }}" defer></script>
@endpush
