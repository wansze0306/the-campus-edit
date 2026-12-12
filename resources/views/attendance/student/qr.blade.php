{{-- Module: Attendance Management (Module 3) | Author: Lee Wen Bin --}}
@extends('layouts.public')

@section('title', 'Attendance QR — '.$event->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/attendance.css') }}">
@endpush

@section('content')
<div class="container registration-page attendance-student-page"
     data-refresh-url="{{ route('registrations.attendance-qr.refresh', $registration) }}"
     data-ttl="{{ $ttlSeconds }}"
     @if ($expiresAt) data-expires-unix="{{ $expiresAt->getTimestamp() }}" data-server-now-unix="{{ now('UTC')->getTimestamp() }}" @endif>

    <a href="{{ route('registrations.show', $registration) }}" class="text-link event-public-back">&larr; BACK TO REGISTRATION</a>

    @if (session('error'))
        <p class="registration-message is-error" role="alert">{{ session('error') }}</p>
    @endif

    <article class="attendance-student-card">
        <div class="attendance-student-main">
            @if ($event->bannerUrl())
                <figure class="attendance-student-banner">
                    <img src="{{ $event->bannerUrl() }}" alt="Banner for {{ $event->title }}">
                </figure>
            @endif
            <div class="eyebrow">Attendance check-in</div>
            <h1>{{ $event->title }}</h1>
            <p class="attendance-hint">
                {{ $event->start_at->campus()->format('l, d M Y · g:i A') }} – {{ $event->end_at->campus()->format($event->end_at->campus()->isSameDay($event->start_at->campus()) ? 'g:i A' : 'd M Y, g:i A') }} (MYT)
                · {{ $event->venue?->name }}
            </p>
            <dl class="attendance-facts">
                <div><dt>Reference</dt><dd><code>{{ $registration->registration_code }}</code></dd></div>
                <div><dt>Attendance</dt><dd>
                    @if ($alreadyCheckedIn)
                        <span class="attendance-badge is-in">Checked in</span>
                        <small class="td-muted">{{ $registration->currentAttendance->checked_in_at->campus()->format('d M Y, g:i A') }} MYT · {{ $registration->currentAttendance->methodLabel() }}</small>
                    @elseif ($registration->isActive())
                        <span class="attendance-badge">Not checked in</span>
                    @else
                        <span class="attendance-badge is-cancelled">Cancelled</span>
                    @endif
                </dd></div>
            </dl>
            <p class="attendance-hint">This QR is only for attendance. It is not your registration confirmation QR, and it never contains your name or email. The code refreshes every {{ $ttlSeconds }} seconds.</p>
        </div>

        <aside class="attendance-student-qr" aria-label="Attendance QR code">
            @if ($qrSvg)
                <div class="eyebrow">Show this to the organiser</div>
                <figure class="attendance-qr-figure" id="attendance-qr-figure">
                    <div id="attendance-qr-svg" role="img" aria-label="Attendance QR code">{!! $qrSvg !!}</div>
                    <figcaption>
                        <span id="attendance-countdown" class="attendance-countdown" aria-live="polite">Expires in {{ $ttlSeconds }}s</span>
                        <span class="td-muted">Expires at <span id="attendance-expires-label">{{ $expiresAt->campus()->format('g:i:s A') }} MYT</span></span>
                    </figcaption>
                </figure>
                <form method="POST" action="{{ route('registrations.attendance-qr.refresh', $registration) }}" id="attendance-qr-refresh-form">
                    @csrf
                    <button type="submit" class="btn btn-ghost" id="attendance-qr-refresh">REFRESH CODE</button>
                </form>
                <p class="attendance-hint" id="attendance-qr-status" role="status">Token ready. It will refresh automatically before it expires.</p>
                <details class="attendance-token-fallback">
                    <summary>Show token text (manual fallback)</summary>
                    <code id="attendance-payload" class="attendance-payload">{{ $payload }}</code>
                </details>
            @else
                <div class="attendance-notice {{ $alreadyCheckedIn ? '' : 'is-error' }}" role="status">
                    {{ $issueError ?? 'An attendance QR code is not available right now.' }}
                </div>
                @unless ($alreadyCheckedIn)
                    <form method="POST" action="{{ route('registrations.attendance-qr.refresh', $registration) }}">
                        @csrf
                        <button type="submit" class="btn">TRY AGAIN</button>
                    </form>
                @endunless
            @endif
        </aside>
    </article>
</div>
@endsection

@if ($qrSvg)
@push('scripts')
    <script src="{{ asset('js/attendance-qr.js') }}" defer></script>
@endpush
@endif
