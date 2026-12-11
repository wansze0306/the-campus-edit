{{-- Module: Event Registration (Module 2) | Author: Gan Li Hui --}}
{{-- Self-contained confirmation file for the owner: inline styles and QR only, no scripts or external files. --}}
@php
    $event = $registration->event;
    $start = $event->start_at->campus();
    $end = $event->end_at->campus();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Registration {{ $registration->registration_code }} — THE CAMPUS EDIT</title>
    <style>
        body { margin: 0; padding: 40px 20px; background: #F8F6F2; color: #2B2B2B; font-family: "DM Sans", Arial, sans-serif; }
        main { max-width: 760px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E5E1D8; display: grid; grid-template-columns: 1.4fr 1fr; }
        .main { padding: 36px; }
        .code { padding: 36px 24px; text-align: center; background: #FBF9F6; border-left: 1px dashed #CDBBA3; }
        .brand { font-size: 11px; font-weight: 700; letter-spacing: 2px; }
        .eyebrow { font-size: 9px; font-weight: 700; letter-spacing: 1.5px; color: #8A8A85; text-transform: uppercase; }
        h1 { font-family: Georgia, "Times New Roman", serif; font-size: 34px; line-height: 1.05; margin: 14px 0 22px; }
        dl { margin: 0; display: grid; gap: 10px; }
        dl div { display: grid; grid-template-columns: 110px 1fr; gap: 12px; padding-bottom: 10px; border-bottom: 1px solid #E5E1D8; font-size: 13px; }
        dt { font-size: 9px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: #8A8A85; padding-top: 3px; }
        dd { margin: 0; }
        .ref { font-size: 20px; letter-spacing: 1.5px; margin: 10px 0 16px; }
        svg { width: 220px; height: 220px; max-width: 100%; background: #FFFFFF; padding: 8px; border: 1px solid #E5E1D8; }
        .note { font-size: 11px; line-height: 1.7; color: #8A8A85; margin-top: 18px; }
        @media (max-width: 640px) { main { grid-template-columns: 1fr; } .code { border-left: none; border-top: 1px dashed #CDBBA3; } }
    </style>
</head>
<body>
<main>
    <section class="main">
        <div class="brand">THE CAMPUS EDIT</div>
        <p class="eyebrow">Registration confirmation</p>
        <h1>{{ $event->title }}</h1>
        <dl>
            <div><dt>Participant</dt><dd>{{ $registration->user->name }}</dd></div>
            <div><dt>Reference</dt><dd>{{ $registration->registration_code }}</dd></div>
            <div><dt>Status</dt><dd>Confirmed</dd></div>
            <div><dt>Registered</dt><dd>{{ $registration->registered_at->campus()->format('d M Y, g:i A') }}</dd></div>
            <div><dt>Date</dt><dd>{{ $start->format('l, d M Y') }}</dd></div>
            <div><dt>Time</dt><dd>{{ $start->format('g:i A') }} – {{ $end->format('g:i A') }}</dd></div>
            <div><dt>Venue</dt><dd>{{ $event->venue->name }}, {{ $event->venue->location }}</dd></div>
            <div><dt>Organiser</dt><dd>{{ $event->organiserName() }}</dd></div>
        </dl>
        <p class="note">All times are in {{ \App\Support\CampusTime::LABEL }}. Check the event page for any changes before attending.</p>
    </section>
    <aside class="code">
        <div class="eyebrow">Your code</div>
        <p class="ref">{{ $registration->registration_code }}</p>
        {!! $qrSvg !!}
        <p class="note">The QR code opens the public confirmation page, which shows initials and the event only. It is not an attendance check-in.</p>
    </aside>
</main>
</body>
</html>
