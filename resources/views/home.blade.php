<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Discover campus events, connect with people and explore university life at TAR UMT.">
    <title>THE CAMPUS EDIT - TAR UMT</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600;1,700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --paper: #F4F4F2;
            --white: #FFFFFF;
            --light-grey: #E7E7E3;
            --mid-grey: #B8B8B2;
            --dark-grey: #444440;
            --muted: #85857F;
            --coral: #E98978;
            --lavender: #D9CEE9;
            --sage: #D3DCCB;
            --yellow: #E8CD83;
            --serif: 'Playfair Display', serif;
            --sans: 'DM Sans', sans-serif;
            --numbers: 'Space Grotesk', sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body { background: var(--paper); color: var(--dark-grey); font-family: var(--sans); overflow-x: hidden; }
        a { color: inherit; text-decoration: none; }
        button { font-family: inherit; cursor: pointer; }
        img { display: block; max-width: 100%; }
        [hidden] { display: none !important; }

        .container { width: min(1380px, 88%); margin: 0 auto; }
        .eyebrow { font-size: 10px; letter-spacing: 2.5px; color: var(--muted); font-weight: 600; }
        .section { padding: 100px 0; border-top: 1px solid #DADAD6; }
        .section-heading { display: flex; justify-content: space-between; align-items: end; gap: 25px; margin-bottom: 38px; }
        .section-heading h2 { font-family: var(--serif); font-size: clamp(38px, 5vw, 58px); font-weight: 600; letter-spacing: -2px; margin-top: 12px; }
        .section-description { color: var(--muted); font-size: 13px; line-height: 1.8; max-width: 360px; }
        .text-link { display: inline-block; font-size: 11px; font-weight: 700; letter-spacing: .5px; border-bottom: 1px solid currentColor; padding-bottom: 6px; transition: color .3s; }
        .text-link:hover { color: #B97865; }

        /* Navigation */
        .site-header { position: relative; z-index: 50; }
        .navigation { height: 82px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #DADAD6; }
        .logo { font-size: 19px; font-weight: 800; letter-spacing: -1px; }
        .nav-links { display: flex; align-items: center; gap: 32px; }
        .nav-links a { font-size: 12px; color: #777770; transition: color .25s; }
        .nav-links a:hover { color: #222; }
        .nav-action { border: 1px solid var(--dark-grey); padding: 12px 20px; font-size: 10px; font-weight: 700; letter-spacing: 1px; transition: all .3s; }
        .nav-action:hover { background: var(--dark-grey); color: white; }
        .nav-account { display: flex; align-items: center; gap: 24px; }
        .nav-account > a:not(.nav-action), .nav-text-button { font-size: 12px; color: #777770; transition: color .25s; }
        .nav-account > a:not(.nav-action):hover, .nav-text-button:hover { color: #222; }
        .nav-text-button { border: none; background: none; padding: 0; font-family: inherit; }
        .nav-account .label-short { display: none; }
        .logo, .nav-links a, .nav-account a, .nav-text-button, .nav-action { white-space: nowrap; }
        .ui-icon { display: inline-block; vertical-align: -0.2em; flex-shrink: 0; }
        .role-nav-identity { display: inline-flex; align-items: center; gap: 10px; min-width: 0; }
        .role-nav-identity .role-nav-name { font-size: 11px; color: var(--muted); max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .role-badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; font-family: var(--numbers); font-size: 9px; letter-spacing: 1px; text-transform: uppercase; background: #E8E4DC; color: var(--dark-grey); white-space: nowrap; }
        .role-badge.role-student { background: #E8E4DC; }
        .role-badge.role-administrator { background: #F3E3E0; color: #8C433A; }
        .role-badge.role-club_representative { background: var(--sage); color: #44573A; }
        .role-badge.role-external_organisation { background: var(--light-grey); }
        .nav-logout { display: flex; }
        .nav-toggle {
            display: none;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border: 1px solid #C9C9C3;
            background: transparent;
            color: var(--dark-grey);
            padding: 0;
        }
        .nav-toggle:focus-visible { outline: 2px solid var(--coral); outline-offset: 3px; }
        .nav-toggle-bars,
        .nav-toggle-bars::before,
        .nav-toggle-bars::after {
            display: block;
            width: 18px;
            height: 2px;
            background: currentColor;
            position: relative;
            transition: transform .2s ease, opacity .2s ease;
        }
        .nav-toggle-bars::before,
        .nav-toggle-bars::after { content: ''; position: absolute; left: 0; }
        .nav-toggle-bars::before { top: -6px; }
        .nav-toggle-bars::after { top: 6px; }
        .nav-toggle[aria-expanded="true"] .nav-toggle-bars { background: transparent; }
        .nav-toggle[aria-expanded="true"] .nav-toggle-bars::before { top: 0; transform: rotate(45deg); }
        .nav-toggle[aria-expanded="true"] .nav-toggle-bars::after { top: 0; transform: rotate(-45deg); }
        .mobile-nav {
            display: none;
            border-bottom: 1px solid #DADAD6;
            background: var(--paper);
            padding: 8px 0 18px;
        }
        .mobile-nav.is-open { display: block; }
        .mobile-nav-inner { display: grid; gap: 4px; }
        .mobile-nav a,
        .mobile-nav .nav-text-button {
            display: block;
            padding: 12px 0;
            font-size: 14px;
            color: var(--dark-grey);
            border-bottom: 1px solid #E7E7E3;
            text-align: left;
            width: 100%;
        }
        .mobile-nav a:focus-visible,
        .mobile-nav .nav-text-button:focus-visible { outline: 2px solid var(--coral); outline-offset: 3px; }
        .mobile-nav .nav-text-button { border-left: 0; border-right: 0; border-top: 0; background: transparent; }
        body.mobile-nav-open { overflow: hidden; }

        /* Hero */
        .hero { min-height: 640px; padding: 70px 0 80px; display: grid; grid-template-columns: .82fr 1.18fr; align-items: center; gap: 35px; }
        .hero-copy { position: relative; z-index: 5; }
        .hero-meta { display: flex; gap: 12px; align-items: center; margin-bottom: 32px; }
        .hero-meta span { font-size: 10px; letter-spacing: 2px; color: var(--muted); }
        .hero-copy h1 { font-size: clamp(52px, 6.5vw, 88px); line-height: .99; letter-spacing: -5px; font-weight: 700; animation: heroReveal 1s cubic-bezier(.2,.8,.2,1) both; }
        .hero-copy h1 em { font-family: var(--serif); font-weight: 600; color: #89877F; letter-spacing: -3px; }
        .hero-description { margin-top: 28px; max-width: 390px; color: #777772; font-size: 13px; line-height: 1.9; animation: heroReveal 1s .2s both; }
        .hero-actions { display: flex; align-items: center; gap: 22px; margin-top: 32px; animation: heroReveal 1s .35s both; }
        .hero-primary { display: inline-flex; align-items: center; gap: 12px; background: var(--dark-grey); color: white; padding: 15px 20px; font-size: 11px; font-weight: 700; letter-spacing: .7px; transition: transform .3s, background .3s; }
        .hero-primary:hover { background: #766F64; transform: translateY(-4px); }
        .hero-secondary { font-size: 11px; border-bottom: 1px solid #999; padding-bottom: 5px; }
        .hero-note { margin-top: 55px; display: flex; align-items: center; gap: 12px; color: var(--muted); font-size: 10px; letter-spacing: 1px; }
        .hero-note-dot { width: 7px; height: 7px; border-radius: 50%; background: #899C80; box-shadow: 0 0 0 5px rgba(137,156,128,.12); }
        @keyframes heroReveal { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }

        /* 3D Infinite Poster Wall */
        .hero-visual { min-width: 0; position: relative; }
        .poster-wall-window { height: 510px; width: 100%; overflow: hidden; position: relative; perspective: 1350px; perspective-origin: 50% 50%; -webkit-mask-image: linear-gradient(to right, transparent 0%, black 9%, black 91%, transparent 100%); mask-image: linear-gradient(to right, transparent 0%, black 9%, black 91%, transparent 100%); }
        .poster-track { display: flex; width: max-content; height: 100%; align-items: center; transform-style: preserve-3d; animation: posterInfinite 48s linear infinite; will-change: transform; }
        .poster-set { display: flex; flex: 0 0 auto; width: max-content; height: 100%; align-items: center; transform-style: preserve-3d; }
        .poster-card { width: 270px; height: 365px; flex: 0 0 270px; margin-left: -92px; position: relative; overflow: hidden; border: 1px solid rgba(255,255,255,.7); box-shadow: 0 22px 48px rgba(35,35,30,.19), 0 4px 12px rgba(35,35,30,.08); background: #E6E5E0; transform: translate3d(var(--mouse-x, 0px), calc(var(--lift, 0px) + var(--mouse-y, 0px)), var(--depth, 0px)) rotateY(-19deg) rotateZ(var(--tilt, 0deg)) scale(.96); transform-origin: center; transform-style: preserve-3d; backface-visibility: hidden; transition: transform .55s cubic-bezier(.2,.8,.2,1), box-shadow .55s ease; }
        .poster-set .poster-card:first-child { margin-left: 0; }
        .poster-card:nth-child(7n+1) { --lift: 75px; --tilt: -8deg; --depth: 45px; z-index: 7; }
        .poster-card:nth-child(7n+2) { --lift: 35px; --tilt: -5deg; --depth: 30px; z-index: 6; }
        .poster-card:nth-child(7n+3) { --lift: -15px; --tilt: -2deg; --depth: 15px; z-index: 5; }
        .poster-card:nth-child(7n+4) { --lift: -55px; --tilt: 2deg; --depth: 0px; z-index: 4; }
        .poster-card:nth-child(7n+5) { --lift: -15px; --tilt: 5deg; --depth: -15px; z-index: 3; }
        .poster-card:nth-child(7n+6) { --lift: 35px; --tilt: 8deg; --depth: -30px; z-index: 2; }
        .poster-card:nth-child(7n+7) { --lift: 5px; --tilt: 4deg; --depth: 10px; z-index: 4; }
        .poster-card:hover { z-index: 30 !important; transform: translate3d(var(--mouse-x, 0px), calc(var(--lift, 0px) - 18px + var(--mouse-y, 0px)), calc(var(--depth, 0px) + 35px)) rotateY(-5deg) rotateZ(0deg) scale(1.04); box-shadow: 0 32px 60px rgba(35,35,30,.28); }
        a.poster-card { display: block; color: inherit; text-decoration: none; cursor: pointer; }
        a.poster-card:focus-visible,
        .poster-trigger:focus-visible { outline: 3px solid var(--coral); outline-offset: 5px; }
        .poster-trigger { cursor: pointer; }
        .poster-view-hint { position: absolute; z-index: 4; right: 14px; bottom: 18px; display: inline-flex; align-items: center; gap: 6px; padding: 7px 10px; background: rgba(250,249,246,.94); color: #454541; font-size: 8px; font-weight: 700; letter-spacing: 1.2px; opacity: 0; transform: translateY(6px); transition: opacity .25s, transform .25s; pointer-events: none; }
        .poster-trigger:hover .poster-view-hint,
        .poster-trigger:focus-visible .poster-view-hint { opacity: 1; transform: translateY(0); }
        .poster-photo img { width: 100%; height: 100%; object-fit: cover; position: absolute; inset: 0; transition: transform .7s ease; }
        .poster-photo:hover img { transform: scale(1.08); }
        .poster-photo::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to bottom, rgba(0,0,0,.12) 0%, transparent 35%, rgba(0,0,0,.76) 100%); pointer-events: none; }
        .poster-label { position: absolute; z-index: 3; top: 16px; left: 16px; background: rgba(250,249,246,.94); color: #454541; padding: 8px 10px; font-size: 9px; letter-spacing: 1.1px; font-weight: 600; }
        .poster-caption { position: absolute; z-index: 3; bottom: 23px; left: 20px; right: 16px; color: white; }
        .poster-caption span { font-size: 9px; letter-spacing: 1.5px; }
        .poster-caption h3 { font-family: var(--serif); font-size: 34px; line-height: 1.02; margin-top: 10px; }
        .poster-graphic { padding: 19px; display: flex; flex-direction: column; justify-content: space-between; }
        .poster-lavender { background: #D9CEE9; color: #453A53; }
        .poster-coral { background: #E99A85; color: #4C3731; }
        .poster-sage { background: #D3DCCB; color: #3D493B; }
        .poster-yellow { background: #E8CD83; color: #51452D; }
        .poster-graphic .poster-label { position: relative; top: auto; left: auto; align-self: flex-start; }
        .graphic-decoration { position: absolute; right: 8px; top: 75px; font-family: var(--sans); font-size: 145px; font-weight: 700; line-height: 1; opacity: .19; pointer-events: none; }
        .graphic-content { position: relative; z-index: 2; }
        .graphic-content span { font-size: 9px; letter-spacing: 2px; }
        .graphic-content h3 { font-family: var(--serif); font-size: 48px; line-height: .93; letter-spacing: -2px; margin-top: 13px; }
        .poster-bottom { font-size: 9px; letter-spacing: 1.3px; border-top: 1px solid currentColor; padding-top: 11px; }
        @keyframes posterInfinite { from { transform: translateX(0); } to { transform: translateX(-50%); } }
        .poster-wall-window:hover .poster-track { animation-play-state: paused; }
        body.spotlight-open .poster-track { animation-play-state: paused !important; }
        .poster-wall-caption { display: flex; justify-content: space-between; gap: 12px; margin-top: 14px; color: var(--muted); font-size: 9px; letter-spacing: 1px; }
        .poster-wall-index { position: absolute; top: 8px; right: 4px; z-index: 10; font-family: var(--numbers); font-size: 10px; color: var(--muted); }

        /* Editorial Motion Strip */
        .editorial-strip { padding: 22px 0; background: #E8E7E2; border-top: 1px solid #D5D4CE; border-bottom: 1px solid #D5D4CE; overflow: hidden; }
        .strip-heading { padding: 0 6%; display: flex; justify-content: space-between; margin-bottom: 17px; }
        .strip-heading span { font-size: 9px; letter-spacing: 2px; color: #77766F; font-weight: 600; }
        .marquee { display: flex; overflow: hidden; white-space: nowrap; }
        .marquee-track { display: flex; flex-shrink: 0; width: max-content; animation: marqueeFlow 38s linear infinite; }
        .marquee:hover .marquee-track { animation-play-state: paused; }
        .marquee-item { display: inline-flex; align-items: center; gap: 26px; padding-right: 26px; font-family: var(--serif); font-size: clamp(30px, 4vw, 49px); font-style: italic; color: #454541; letter-spacing: -1px; }
        .marquee-symbol { font-family: var(--sans); font-size: 25px; font-style: normal; color: var(--coral); }
        @keyframes marqueeFlow { from { transform: translateX(0); } to { transform: translateX(-50%); } }

        /* Featured Events */
        .events-section { padding: 110px 0; }
        .gallery-controls { display: flex; gap: 9px; }
        .gallery-view-all { display: flex; justify-content: center; margin-top: 40px; }
        .gallery-button { width: 43px; height: 43px; border: 1px solid #C9C9C3; background: transparent; color: var(--dark-grey); font-size: 19px; transition: all .3s; }
        .gallery-button:hover { background: var(--dark-grey); color: white; }
        .event-gallery { display: flex; gap: 22px; overflow-x: auto; scroll-behavior: smooth; scroll-snap-type: x mandatory; padding: 5px 2px 24px; scrollbar-width: thin; scrollbar-color: #AAA9A3 transparent; cursor: grab; }
        .event-gallery.dragging { cursor: grabbing; scroll-snap-type: none; scroll-behavior: auto; }
        .event-card { flex: 0 0 300px; scroll-snap-align: start; }
        .event-card:nth-child(even) { margin-top: 38px; }
        .event-visual { height: 365px; position: relative; overflow: hidden; background: var(--light-grey); display: block; color: inherit; text-decoration: none; }
        .event-visual.event-preview-trigger { cursor: pointer; }
        .event-visual.media-link { cursor: pointer; }
        .event-visual img { width: 100%; height: 100%; object-fit: cover; transition: transform .7s ease; }
        .event-card:hover .event-visual img { transform: scale(1.07); }
        .event-visual::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to bottom, transparent 35%, rgba(0,0,0,.65)); pointer-events: none; }
        .event-visual:focus-visible { outline: 3px solid var(--coral); outline-offset: 4px; }
        .event-card .media-link-overlay {
            left: 16px;
            bottom: 18px;
            opacity: 0;
            pointer-events: none;
        }
        .event-card:hover .media-link-overlay,
        .event-visual:focus-visible .media-link-overlay { opacity: 1; transform: translateY(0); }
        .event-info h4 a { color: inherit; text-decoration: none; }
        .event-info h4 a:hover { color: var(--coral); }
        .event-info h4 a:focus-visible { outline: 2px solid var(--coral); outline-offset: 3px; }
        .event-card-number { position: absolute; z-index: 2; top: 16px; left: 16px; padding: 8px 11px; background: var(--paper); font-size: 9px; letter-spacing: 1px; }
        .event-visual h3 { position: absolute; z-index: 2; bottom: 24px; left: 20px; right: 20px; color: white; font-family: var(--serif); font-size: 38px; line-height: 1; }
        .event-info { padding-top: 16px; }
        .event-info-top { display: flex; justify-content: space-between; font-size: 9px; letter-spacing: 1.2px; color: var(--muted); }
        .event-info h4 { font-size: 15px; margin-top: 10px; }
        .event-info p { color: var(--muted); font-size: 11px; margin-top: 7px; }
        .event-link { display: inline-block; margin-top: 13px; font-size: 10px; font-weight: 700; border-bottom: 1px solid #999; padding-bottom: 5px; }
        .gallery-progress { height: 2px; width: 100%; background: #E1E1DC; margin-top: 13px; }
        .gallery-progress-bar { width: 0; height: 100%; background: var(--dark-grey); transition: width .15s; }
        .gallery-footer { display: flex; justify-content: space-between; margin-top: 19px; color: var(--muted); font-size: 9px; letter-spacing: 1px; }

        /* Timeline */
        .timeline-section { background: #EAE9E5; }
        .timeline-layout { display: grid; grid-template-columns: .8fr 1.2fr; gap: 80px; }
        .timeline-intro h2 { font-family: var(--serif); font-size: clamp(42px, 5vw, 62px); line-height: 1.05; margin-top: 18px; }
        .timeline-intro p { color: #77766F; font-size: 13px; line-height: 1.9; max-width: 320px; margin-top: 20px; }
        .timeline-filters { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 28px; }
        .filter-button { border: 1px solid #C8C7C0; background: transparent; padding: 9px 13px; color: #77766F; font-size: 10px; transition: all .25s; }
        .filter-button.active, .filter-button:hover { background: var(--dark-grey); border-color: var(--dark-grey); color: white; }
        .timeline-list { border-top: 1px solid #C8C7C0; }
        .timeline-item { display: grid; grid-template-columns: 75px 1fr auto auto; gap: 18px; align-items: center; padding: 24px 0; border-bottom: 1px solid #C8C7C0; transition: padding .3s; color: inherit; text-decoration: none; }
        a.timeline-item { cursor: pointer; }
        a.timeline-item:hover { padding-left: 10px; }
        a.timeline-item:focus-visible { outline: 2px solid var(--coral); outline-offset: 4px; }
        .timeline-item .timeline-arrow { color: var(--muted); opacity: .5; transition: opacity .2s, transform .2s, color .2s; }
        a.timeline-item:hover .timeline-arrow { opacity: 1; color: var(--coral); transform: translateX(4px); }
        .timeline-date { font-family: var(--serif); font-size: 34px; }
        .timeline-date small { display: block; font-family: var(--sans); font-size: 9px; letter-spacing: 1px; color: var(--muted); }
        .timeline-details h3 { font-size: 14px; }
        .timeline-details p { font-size: 11px; color: var(--muted); margin-top: 7px; }
        .timeline-status { border: 1px solid #BDBCB5; padding: 8px 10px; font-size: 9px; letter-spacing: .5px; }
        .timeline-item[hidden] { display: none; }

        /* Campus Moments */
        .moments-intro { display: flex; justify-content: space-between; align-items: end; gap: 25px; margin-bottom: 40px; }
        .moments-intro h2 { font-family: var(--serif); font-size: clamp(40px, 5vw, 58px); line-height: 1.05; margin-top: 13px; }
        .moments-grid { display: grid; grid-template-columns: 1.1fr .8fr 1fr; grid-template-rows: 220px 220px; gap: 16px; }
        .moment { position: relative; overflow: hidden; background: #DADAD6; }
        .moment:first-child { grid-row: span 2; }
        .moment:nth-child(4) { grid-column: span 2; }
        .moment img { width: 100%; height: 100%; object-fit: cover; transition: transform .7s ease; }
        .moment:hover img { transform: scale(1.08); }
        .moment::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to top, rgba(0,0,0,.55), transparent 65%); }
        .moment-caption { position: absolute; z-index: 2; bottom: 17px; left: 18px; color: white; }
        .moment-caption span { font-size: 9px; letter-spacing: 1.5px; }
        .moment-caption h3 { font-family: var(--serif); font-size: 24px; margin-top: 5px; }

        /* Closing */
        .closing-section { background: #454541; color: var(--paper); padding: 100px 0; overflow: hidden; position: relative; }
        .closing-section::before { content: 'EDIT'; position: absolute; right: -20px; bottom: -100px; font-size: clamp(180px, 30vw, 420px); font-weight: 800; letter-spacing: -25px; color: rgba(255,255,255,.035); pointer-events: none; }
        .closing-content { position: relative; z-index: 2; }
        .closing-content h2 { font-family: var(--serif); font-size: clamp(48px, 7vw, 88px); line-height: 1.02; margin-top: 25px; }
        .closing-content h2 em { color: #C9BDAE; }
        .closing-content p { color: #C4C3BC; font-size: 13px; line-height: 1.8; margin-top: 25px; max-width: 410px; }
        .closing-button { display: inline-block; margin-top: 30px; padding: 15px 20px; background: var(--paper); color: var(--dark-grey); font-size: 10px; font-weight: 700; letter-spacing: 1px; transition: all .3s; }
        .closing-button:hover { background: var(--coral); color: white; transform: translateY(-4px); }

        /* Footer */
        .footer { padding: 32px 0; background: #454541; border-top: 1px solid #66665F; color: #F4F4F2; }
        .footer-content { display: flex; justify-content: space-between; align-items: center; gap: 20px; }
        .footer p { font-size: 10px; color: #C4C3BC; line-height: 1.8; }
        .footer-links { display: flex; gap: 20px; font-size: 10px; color: #C4C3BC; }
        .footer-links a:hover { color: white; }

        /* Spotlight Modal */
        .spotlight-modal { position: fixed; inset: 0; z-index: 9999; display: grid; place-items: center; padding: 24px; opacity: 0; visibility: hidden; pointer-events: none; transition: opacity .35s ease, visibility .35s ease; }
        .spotlight-modal.is-open { opacity: 1; visibility: visible; pointer-events: auto; }
        .spotlight-backdrop { position: absolute; inset: 0; background: rgba(30,30,28,.72); backdrop-filter: blur(9px); -webkit-backdrop-filter: blur(9px); }
        .spotlight-dialog { position: relative; z-index: 2; width: min(940px, 100%); max-height: 90vh; display: grid; grid-template-columns: .9fr 1.1fr; background: var(--paper); box-shadow: 0 35px 100px rgba(0,0,0,.3); overflow: auto; transform: translateY(25px) scale(.97); transition: transform .45s cubic-bezier(.2,.8,.2,1); }
        .spotlight-modal.is-open .spotlight-dialog { transform: translateY(0) scale(1); }
        .spotlight-close { position: absolute; top: 14px; right: 14px; z-index: 5; width: 38px; height: 38px; border: 1px solid #D0CFC9; background: rgba(244,244,242,.94); font-size: 24px; color: var(--dark-grey); transition: all .25s; }
        .spotlight-close:hover { background: var(--dark-grey); color: white; }
        .spotlight-art { min-height: 500px; position: relative; overflow: hidden; background: #D9CEE9; }
        .spotlight-art img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .spotlight-art--lavender { background: #D9CEE9; }
        .spotlight-art--coral { background: #E99A85; }
        .spotlight-art--sage { background: #D3DCCB; }
        .spotlight-art--yellow { background: #E8CD83; }
        .spotlight-art-graphic { position: absolute; inset: 0; display: flex; flex-direction: column; justify-content: space-between; padding: 35px; color: #453A53; }
        .spotlight-art-graphic strong { font-family: var(--serif); font-size: clamp(42px, 5vw, 65px); line-height: .98; letter-spacing: -2px; overflow-wrap: anywhere; }
        .spotlight-art-graphic span, .spotlight-art-graphic small { font-size: 10px; letter-spacing: 2px; }
        .spotlight-art--coral .spotlight-art-graphic { color: #4C3731; }
        .spotlight-art--sage .spotlight-art-graphic { color: #3D493B; }
        .spotlight-art--yellow .spotlight-art-graphic { color: #51452D; }
        .spotlight-art--lavender .spotlight-art-graphic { color: #453A53; }
        .spotlight-art-label { position: absolute; top: 20px; left: 20px; padding: 9px 12px; background: rgba(250,249,246,.94); color: #454541; font-size: 9px; letter-spacing: 1.5px; }
        .spotlight-copy { padding: clamp(30px, 4vw, 55px); display: flex; flex-direction: column; justify-content: center; }
        .spotlight-category { display: inline-block; align-self: flex-start; margin-top: 35px; padding: 7px 11px; border: 1px solid #C8C7C0; font-size: 9px; letter-spacing: 1.5px; }
        .spotlight-copy h2 { font-family: var(--serif); font-size: clamp(30px, 4vw, 44px); line-height: 1.08; letter-spacing: -1.5px; margin-top: 18px; }
        .spotlight-description { color: var(--muted); font-size: 12px; line-height: 1.9; margin-top: 17px; }
        .spotlight-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 22px 15px; margin-top: 30px; padding: 23px 0; border-top: 1px solid #DADAD6; border-bottom: 1px solid #DADAD6; }
        .spotlight-meta div { display: flex; flex-direction: column; gap: 8px; }
        .spotlight-meta span { font-size: 9px; color: var(--muted); letter-spacing: 1.5px; }
        .spotlight-meta strong { font-family: var(--numbers); font-size: 12px; font-weight: 600; }
        .spotlight-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-top: 27px; }
        .spotlight-primary { display: inline-block; padding: 14px 17px; background: var(--dark-grey); color: white; font-size: 10px; font-weight: 700; letter-spacing: .8px; transition: all .3s; }
        .spotlight-primary:hover { background: #82796E; transform: translateY(-3px); }
        .spotlight-secondary { border: 1px solid #C9C8C1; background: transparent; padding: 13px 15px; font-size: 9px; letter-spacing: .7px; color: var(--dark-grey); }
        .spotlight-secondary:hover { background: #E6E5DF; }
        .spotlight-note { margin-top: 20px; font-size: 9px; line-height: 1.6; color: #92918B; }
        body.spotlight-open { overflow: hidden; }
        body.spotlight-open .poster-track { animation-play-state: paused !important; }

        /* Scroll reveal */
        .reveal { opacity: 0; transform: translateY(30px); transition: opacity .8s ease, transform .8s cubic-bezier(.2,.8,.2,1); }
        .reveal.visible { opacity: 1; transform: translateY(0); }

        /* Responsive */
        @media (max-width: 1000px) {
            .hero { grid-template-columns: 1fr; gap: 30px; }
            .hero-visual { width: 100%; }
            .poster-wall-window { height: 430px; }
            .timeline-layout { grid-template-columns: 1fr; gap: 45px; }
            .moments-grid { grid-template-rows: 190px 190px; }
            .nav-links { gap: 22px; }
            .nav-account { gap: 18px; }
            .nav-account .label-full { display: none; }
            .nav-account .label-short { display: inline; }
        }

        @media (max-width: 760px) {
            .spotlight-modal { padding: 12px; }
            .spotlight-dialog { grid-template-columns: 1fr; max-height: 92vh; }
            .spotlight-art { min-height: 260px; }
            .spotlight-copy { padding: 25px; }
            .spotlight-category { margin-top: 22px; }
            .spotlight-copy h2 { font-size: 34px; }
            .spotlight-actions { align-items: stretch; flex-direction: column; }
            .spotlight-primary, .spotlight-secondary { text-align: center; }
        }

        @media (max-width: 700px) {
            .container { width: 90%; }
            .navigation { height: 70px; gap: 12px; }
            .logo { font-size: 16px; }
            .nav-links { display: none; }
            .nav-toggle { display: inline-flex; margin-left: auto; }
            .nav-account { gap: 14px; }
            .nav-account > a:not(.nav-action), .nav-text-button { font-size: 11px; }
            .nav-account .nav-logout { display: none; }
            .nav-action { padding: 10px 14px; }
            .hero { padding: 65px 0 55px; min-height: auto; }
            .hero-copy h1 { font-size: clamp(52px, 12vw, 72px); letter-spacing: -3px; }
            .hero-description { font-size: 12px; }
            .poster-wall-window { height: 360px; }
            .poster-card { width: 215px; height: 295px; flex-basis: 215px; margin-left: -78px; }
            .poster-caption h3 { font-size: 27px; }
            .graphic-content h3 { font-size: 38px; }
            .poster-wall-caption { font-size: 7px; }
            .section { padding: 75px 0; }
            .section-heading { align-items: center; }
            .section-heading h2 { font-size: 38px; }
            .event-card { flex-basis: 265px; }
            .event-visual { height: 320px; }
            .timeline-item { grid-template-columns: 55px 1fr auto; gap: 10px; }
            .timeline-date { font-size: 28px; }
            .timeline-details h3 { font-size: 12px; }
            .moments-grid { grid-template-columns: 1fr 1fr; grid-template-rows: 260px 180px 180px; }
            .moment:first-child { grid-column: span 2; grid-row: auto; }
            .moment:nth-child(4) { grid-column: span 2; }
            .footer-content { flex-direction: column; align-items: flex-start; }
            .footer-links { flex-wrap: wrap; }
        }

        @media (max-width: 400px) {
            .navigation { gap: 12px; }
            .logo { font-size: 14px; letter-spacing: -.6px; }
            .nav-account { gap: 10px; }
            .nav-action { padding: 8px 10px; font-size: 9px; letter-spacing: .5px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
            .poster-track { animation: none; }
            .reveal { opacity: 1; transform: none; }
        }
    </style>
</head>

<body>
    <header class="site-header">
        <div class="container">
            <nav class="navigation" aria-label="Primary">
                <a href="{{ route('home') }}" class="logo">THE CAMPUS EDIT.</a>
                <div class="nav-links" id="desktop-nav-links">
                    <a href="#discover">Discover</a>
                    <a href="{{ route('events.index') }}">Events</a>
                    <a href="#timeline">Timeline</a>
                    <a href="#moments">Campus Life</a>
                    @auth
                        @can('viewAny', App\Models\Registration::class)
                            <a href="{{ route('attendance.mine') }}">My Attendance</a>
                        @endcan
                    @endauth
                </div>
                <button
                    type="button"
                    class="nav-toggle"
                    id="nav-toggle"
                    aria-expanded="false"
                    aria-controls="mobile-nav"
                    aria-label="Open menu"
                >
                    <span class="nav-toggle-bars" aria-hidden="true"></span>
                </button>
                <div class="nav-account">
                    @auth
                        @include('partials.role-nav-identity')
                        @can('viewAny', App\Models\Event::class)
                            <a href="{{ route('manage.dashboard') }}" aria-label="Manage Events"><span class="label-full">Manage Events</span><span class="label-short">Manage</span></a>
                        @endcan
                        @can('viewAny', App\Models\User::class)
                            <a href="{{ route('admin.users.index') }}" aria-label="User Management"><span class="label-full">User Management</span><span class="label-short">Users</span></a>
                        @endcan
                        {{-- Students only; added by Module 2 - Event Registration (Gan Li Hui). --}}
                        @can('viewAny', App\Models\Registration::class)
                            <a href="{{ route('registrations.index') }}" aria-label="My Registrations"><span class="label-full">My Registrations</span><span class="label-short">Registrations</span></a>
                        @endcan
                        <a href="{{ route('profile.edit') }}" aria-label="My Profile"><span class="label-full">My Profile</span><span class="label-short">Profile</span></a>
                        <form method="POST" action="{{ route('logout') }}" class="nav-logout">
                            @csrf
                            <button type="submit" class="nav-text-button">Log Out</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}">Sign In</a>
                        <a href="{{ route('events.index') }}" class="nav-action">EXPLORE EVENTS &nearr;</a>
                    @endauth
                </div>
            </nav>
            <div class="mobile-nav" id="mobile-nav" hidden>
                <div class="mobile-nav-inner container" style="width: 100%; padding: 0;">
                    <a href="#discover">Discover</a>
                    <a href="{{ route('events.index') }}">Events</a>
                    <a href="#timeline">Timeline</a>
                    <a href="#moments">Campus Life</a>
                    @auth
                        @include('partials.role-nav-identity')
                        @can('viewAny', App\Models\Registration::class)
                            <a href="{{ route('attendance.mine') }}">My Attendance</a>
                            <a href="{{ route('registrations.index') }}">My Registrations</a>
                        @endcan
                        @can('viewAny', App\Models\Event::class)
                            <a href="{{ route('manage.dashboard') }}">Manage Events</a>
                        @endcan
                        @can('viewAny', App\Models\User::class)
                            <a href="{{ route('admin.users.index') }}">User Management</a>
                        @endcan
                        <a href="{{ route('profile.edit') }}">My Profile</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="nav-text-button">Log Out</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}">Sign In</a>
                        <a href="{{ route('register') }}">Create an account</a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <main>
        <!-- Hero and 3D Poster Wall -->
        <section class="container hero" id="discover">
            <div class="hero-copy">
                <div class="hero-meta">
                    <span>TAR UMT</span><span>/</span><span>CAMPUS LIFE</span><span>/</span><span>ISSUE 001</span>
                </div>
                <h1>More than<br>just <em>campus</em><br>life.</h1>
                <p class="hero-description">Discover new experiences, connect with people and explore everything happening around your university campus.</p>
                <div class="hero-actions">
                    <a href="{{ route('events.index') }}" class="hero-primary">EXPLORE EVENTS <span>&nearr;</span></a>
                    <a href="#moments" class="hero-secondary">OUR CAMPUS STORY</a>
                </div>
                <div class="hero-note"><span class="hero-note-dot"></span><span>YOUR CAMPUS. YOUR EXPERIENCE.</span></div>
            </div>

            <div class="hero-visual">
                <div class="poster-wall-index">VISUAL COLLECTION / 001</div>
                <div class="poster-wall-window" id="poster-wall">
                    <div class="poster-track" id="poster-track">
                        @php
                            // The seven original poster designs. Published events fill the slots;
                            // the artwork, taglines and headlines are the editorial design itself.
                            $posterSlots = [
                                ['type' => 'photo', 'image' => 'https://images.unsplash.com/photo-1523580494863-6f3031224c94', 'alt' => 'University students participating in campus activities', 'label' => 'CAMPUS', 'kicker' => 'DISCOVER YOUR WORLD', 'tagline' => 'Ideas in motion.'],
                                ['type' => 'graphic', 'style' => 'lavender', 'label' => 'CREATIVE', 'decoration' => '&#10022;', 'kicker' => 'MAKE SOMETHING', 'headline' => 'New<br>Ideas<br>Only.', 'bottom' => 'CREATE / CONNECT / GROW'],
                                ['type' => 'photo', 'image' => 'https://images.unsplash.com/photo-1511578314322-379afb476865', 'alt' => 'People attending a creative event', 'label' => 'CULTURE', 'kicker' => 'BE PART OF IT', 'tagline' => 'Together we grow.'],
                                ['type' => 'graphic', 'style' => 'coral', 'label' => 'FESTIVAL', 'decoration' => '&#9711;', 'kicker' => 'CELEBRATE LIFE', 'headline' => 'Make<br>Your<br>Moment.', 'bottom' => 'CAMPUS FESTIVAL'],
                                ['type' => 'photo', 'image' => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87', 'alt' => 'Audience attending a seminar', 'label' => 'LEARNING', 'kicker' => 'EXPLORE NEW PERSPECTIVES', 'tagline' => 'Think beyond.'],
                                ['type' => 'graphic', 'style' => 'sage', 'label' => 'EXPERIENCE', 'decoration' => '&#10022;', 'kicker' => 'YOUR NEXT CHAPTER', 'headline' => 'Move.<br>Meet.<br>Make.', 'bottom' => 'THE CAMPUS EDIT'],
                                ['type' => 'graphic', 'style' => 'yellow', 'label' => 'IDEAS', 'decoration' => '&#10022;', 'kicker' => 'BE CURIOUS', 'headline' => 'Think<br>Different.', 'bottom' => 'LEARN SOMETHING NEW'],
                            ];
                            $posterEvents ??= collect();
                        @endphp
                        <div class="poster-set" id="poster-set">
                            @foreach ($posterSlots as $index => $slot)
                                @php
                                    $poster = $posterEvents[$index] ?? null;
                                    // An event banner turns a graphic slot into a photo poster.
                                    $isPhoto = $slot['type'] === 'photo' || ! empty($poster['banner']);
                                    $artwork = $poster['banner'] ?? (isset($slot['image']) ? $slot['image'].'?w=700' : null);
                                    $label = $poster
                                        ? strtoupper($poster['category']).' / '.$poster['day'].' '.$poster['month']
                                        : $slot['label'].' / '.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
                                    $kicker = $poster ? strtoupper($poster['title']) : $slot['kicker'];
                                @endphp
                                @if ($isPhoto)
                                    @if ($poster)
                            <a href="{{ $poster['url'] }}" class="poster-card poster-photo poster-trigger" aria-label="Open {{ $poster['title'] }}" data-title="{{ $poster['title'] }}">
                                <img src="{{ $artwork }}" alt="Poster for {{ $poster['title'] }}" draggable="false">
                                <span class="poster-label">{{ $label }}</span>
                                <div class="poster-caption"><span>{{ $kicker }}</span><h3>{{ $slot['tagline'] ?? strip_tags(str_replace('<br>', ' ', $slot['headline'])) }}</h3></div>
                                <span class="poster-view-hint" aria-hidden="true">VIEW EVENT →</span>
                            </a>
                                    @else
                            <article class="poster-card poster-photo">
                                <img src="{{ $artwork }}" alt="{{ $slot['alt'] }}" draggable="false">
                                <span class="poster-label">{{ $label }}</span>
                                <div class="poster-caption"><span>{{ $kicker }}</span><h3>{{ $slot['tagline'] ?? strip_tags(str_replace('<br>', ' ', $slot['headline'])) }}</h3></div>
                            </article>
                                    @endif
                                @else
                                    @if ($poster)
                            <a href="{{ $poster['url'] }}" @class(['poster-card', 'poster-graphic', 'poster-'.$slot['style'], 'poster-trigger']) aria-label="Open {{ $poster['title'] }}" data-title="{{ $poster['title'] }}">
                                <span class="poster-label">{{ $label }}</span><div class="graphic-decoration" aria-hidden="true">{!! $slot['decoration'] !!}</div>
                                <div class="graphic-content"><span>{{ $kicker }}</span><h3>{!! $slot['headline'] !!}</h3></div>
                                <span class="poster-bottom">{{ strtoupper($poster['date']).' / '.$poster['time'] }}</span>
                                <span class="poster-view-hint" aria-hidden="true">VIEW EVENT →</span>
                            </a>
                                    @else
                            <article @class(['poster-card', 'poster-graphic', 'poster-'.$slot['style']])>
                                <span class="poster-label">{{ $label }}</span><div class="graphic-decoration" aria-hidden="true">{!! $slot['decoration'] !!}</div>
                                <div class="graphic-content"><span>{{ $kicker }}</span><h3>{!! $slot['headline'] !!}</h3></div>
                                <span class="poster-bottom">{{ $slot['bottom'] }}</span>
                            </article>
                                    @endif
                                @endif
                            @endforeach
                        </div>
                        <!-- JavaScript creates the identical second set for a seamless loop. -->
                    </div>
                </div>
                <div class="poster-wall-caption"><span>THE CAMPUS EDIT / VISUAL COLLECTION</span><span>EXPLORE - EXPERIENCE - CONNECT &nearr;</span></div>
            </div>
        </section>

        <!-- Editorial Motion Strip -->
        <section class="editorial-strip">
            <div class="strip-heading"><span>A UNIVERSITY IN MOTION</span><span>THE CAMPUS EDIT / 001</span></div>
            <div class="marquee">
                <div class="marquee-track">
                    <span class="marquee-item">Discover <span class="marquee-symbol">&#10022;</span></span>
                    <span class="marquee-item">Create <span class="marquee-symbol">&#10022;</span></span>
                    <span class="marquee-item">Connect <span class="marquee-symbol">&#10022;</span></span>
                    <span class="marquee-item">Experience <span class="marquee-symbol">&#10022;</span></span>
                    <span class="marquee-item">Participate <span class="marquee-symbol">&#10022;</span></span>
                    <span class="marquee-item" aria-hidden="true">Discover <span class="marquee-symbol">&#10022;</span></span>
                    <span class="marquee-item" aria-hidden="true">Create <span class="marquee-symbol">&#10022;</span></span>
                    <span class="marquee-item" aria-hidden="true">Connect <span class="marquee-symbol">&#10022;</span></span>
                    <span class="marquee-item" aria-hidden="true">Experience <span class="marquee-symbol">&#10022;</span></span>
                    <span class="marquee-item" aria-hidden="true">Participate <span class="marquee-symbol">&#10022;</span></span>
                </div>
            </div>
        </section>

        <!-- Featured Events -->
        <section class="container events-section section" id="events">
            <div class="section-heading">
                <div>
                    <div class="eyebrow">01 / THE COLLECTION</div>
                    <h2>Find your next thing.</h2>
                    <p class="section-description">A collection of experiences waiting to happen.</p>
                </div>
                <div class="gallery-controls">
                    <button class="gallery-button" id="gallery-prev" type="button" aria-label="Previous events">&larr;</button>
                    <button class="gallery-button" id="gallery-next" type="button" aria-label="Next events">&rarr;</button>
                </div>
            </div>

            @php
                $galleryEvents ??= collect();
                $timelineEvents ??= collect();
                $timelineFilters ??= collect();
            @endphp
            <div class="event-gallery" id="event-gallery">
                @if ($galleryEvents->isNotEmpty())
                {{-- Published events from Event Management (Module 1), in the original card design --}}
                @foreach ($galleryEvents as $item)
                <article class="event-card">
                    <a href="{{ $item['url'] }}" class="event-visual media-link" aria-label="View {{ $item['title'] }}">
                        <img src="{{ $item['thumbnail'] }}" alt="Banner for {{ $item['title'] }}" loading="lazy">
                        <span class="event-card-number">{{ $item['number'] }} / {{ strtoupper($item['category']) }}</span><h3>{{ $item['tagline'] }}</h3>
                        <span class="media-link-overlay" aria-hidden="true">VIEW EVENT →</span>
                    </a>
                    <div class="event-info"><div class="event-info-top"><span>{{ strtoupper($item['category']) }}</span><span>{{ $item['day'] }} {{ $item['month'] }}</span></div><h4><a href="{{ $item['url'] }}">{{ $item['title'] }}</a></h4><p>{{ $item['time'] }} - {{ $item['venue'] }}</p><a href="{{ $item['url'] }}" class="event-link">VIEW EVENT &nearr;</a></div>
                </article>
                @endforeach
                @else
                <article class="event-card">
                    <div class="event-visual event-preview-trigger" role="button" tabindex="0" aria-label="Preview Career Development Workshop" data-title="Career Development Workshop" data-category="Workshop" data-date="28 Nov 2026" data-time="10:00 AM" data-venue="Main Campus" data-description="Explore career pathways, build professional confidence and discover practical ways to prepare for your future." data-image="https://images.unsplash.com/photo-1523580494863-6f3031224c94?w=900">
                        <img src="https://images.unsplash.com/photo-1523580494863-6f3031224c94?w=800" alt="University workshop" loading="lazy">
                        <span class="event-card-number">01 / WORKSHOP</span><h3>Ideas in motion.</h3>
                    </div>
                    <div class="event-info"><div class="event-info-top"><span>WORKSHOP</span><span>28 NOV</span></div><h4>Career Development Workshop</h4><p>10:00 AM - Main Campus</p><a href="#events" class="event-link">PREVIEW EVENT &nearr;</a></div>
                </article>

                <article class="event-card">
                    <div class="event-visual event-preview-trigger" role="button" tabindex="0" aria-label="Preview The Creative Week" data-title="The Creative Week" data-category="Creative" data-date="02 Dec 2026" data-time="2:00 PM" data-venue="Student Centre" data-description="A celebration of creativity, imagination and student expression through interactive campus experiences." data-image="https://images.unsplash.com/photo-1517486808906-6ca8b3f04846?w=900">
                        <img src="https://images.unsplash.com/photo-1517486808906-6ca8b3f04846?w=800" alt="Students enjoying campus activities" loading="lazy">
                        <span class="event-card-number">02 / CAMPUS</span><h3>Create. Connect.</h3>
                    </div>
                    <div class="event-info"><div class="event-info-top"><span>CREATIVE</span><span>02 DEC</span></div><h4>The Creative Week</h4><p>2:00 PM - Student Centre</p><a href="#events" class="event-link">PREVIEW EVENT &nearr;</a></div>
                </article>

                <article class="event-card">
                    <div class="event-visual event-preview-trigger" role="button" tabindex="0" aria-label="Preview Campus Creative Festival" data-title="Campus Creative Festival" data-category="Festival" data-date="05 Dec 2026" data-time="9:00 AM" data-venue="University Hall" data-description="Discover student creativity, connect with the campus community and enjoy a day of shared experiences." data-image="https://images.unsplash.com/photo-1511578314322-379afb476865?w=900">
                        <img src="https://images.unsplash.com/photo-1511578314322-379afb476865?w=800" alt="Creative campus festival" loading="lazy">
                        <span class="event-card-number">03 / FESTIVAL</span><h3>Together we grow.</h3>
                    </div>
                    <div class="event-info"><div class="event-info-top"><span>FESTIVAL</span><span>05 DEC</span></div><h4>Campus Creative Festival</h4><p>9:00 AM - University Hall</p><a href="#events" class="event-link">PREVIEW EVENT &nearr;</a></div>
                </article>

                <article class="event-card">
                    <div class="event-visual event-preview-trigger" role="button" tabindex="0" aria-label="Preview Innovation and Technology Forum" data-title="Innovation &amp; Technology Forum" data-category="Seminar" data-date="09 Dec 2026" data-time="11:00 AM" data-venue="Lecture Hall" data-description="Explore new perspectives on technology, innovation and the ideas shaping tomorrow." data-image="https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=900">
                        <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=800" alt="Technology forum audience" loading="lazy">
                        <span class="event-card-number">04 / SEMINAR</span><h3>Think beyond.</h3>
                    </div>
                    <div class="event-info"><div class="event-info-top"><span>SEMINAR</span><span>09 DEC</span></div><h4>Innovation &amp; Technology Forum</h4><p>11:00 AM - Lecture Hall</p><a href="#events" class="event-link">PREVIEW EVENT &nearr;</a></div>
                </article>
                @endif
            </div>

            <div class="gallery-progress"><div class="gallery-progress-bar" id="gallery-progress-bar"></div></div>
            <div class="gallery-footer"><span>THE CAMPUS EDIT / EVENT COLLECTION</span><span>SCROLL TO EXPLORE &rarr;</span></div>
            <div class="gallery-view-all"><a href="{{ route('events.index') }}" class="hero-primary">VIEW ALL EVENTS <span>&nearr;</span></a></div>
        </section>

        <!-- Interactive Timeline -->
        <section class="timeline-section section" id="timeline">
            <div class="container timeline-layout">
                <div class="timeline-intro">
                    <div class="eyebrow">02 / WHAT'S NEXT</div>
                    <h2>Campus<br>Timeline.</h2>
                    <p>Keep up with the latest activities, events and experiences happening around campus.</p>
                    <div class="timeline-filters">
                        <button class="filter-button active" type="button" data-filter="all">ALL EVENTS</button>
                        @if ($timelineEvents->isNotEmpty())
                        @foreach ($timelineFilters as $slug => $name)
                        <button class="filter-button" type="button" data-filter="{{ $slug }}">{{ strtoupper($name) }}</button>
                        @endforeach
                        @else
                        <button class="filter-button" type="button" data-filter="workshop">WORKSHOP</button>
                        <button class="filter-button" type="button" data-filter="festival">FESTIVAL</button>
                        @endif
                    </div>
                </div>
                <div class="timeline-list">
                    @if ($timelineEvents->isNotEmpty())
                    @foreach ($timelineEvents as $item)
                    <a href="{{ $item['url'] }}" class="timeline-item" data-category="{{ $item['categorySlug'] }}" aria-label="View {{ $item['title'] }}"><div class="timeline-date">{{ $item['day'] }}<small>{{ $item['month'] }}</small></div><div class="timeline-details"><h3>{{ $item['title'] }}</h3><p>{{ $item['time'] }} - {{ $item['venue'] }}</p></div><span class="timeline-status">UPCOMING</span><span class="timeline-arrow" aria-hidden="true">→</span></a>
                    @endforeach
                    @else
                    <article class="timeline-item" data-category="workshop"><div class="timeline-date">28<small>NOV</small></div><div class="timeline-details"><h3>Career Development Workshop</h3><p>10:00 AM - Main Campus</p></div><span class="timeline-status">UPCOMING</span></article>
                    <article class="timeline-item" data-category="festival"><div class="timeline-date">02<small>DEC</small></div><div class="timeline-details"><h3>The Creative Week</h3><p>2:00 PM - Student Centre</p></div><span class="timeline-status">UPCOMING</span></article>
                    <article class="timeline-item" data-category="festival"><div class="timeline-date">05<small>DEC</small></div><div class="timeline-details"><h3>Campus Creative Festival</h3><p>9:00 AM - University Hall</p></div><span class="timeline-status">UPCOMING</span></article>
                    <article class="timeline-item" data-category="workshop"><div class="timeline-date">09<small>DEC</small></div><div class="timeline-details"><h3>Innovation &amp; Technology Forum</h3><p>11:00 AM - Lecture Hall</p></div><span class="timeline-status">UPCOMING</span></article>
                    @endif
                </div>
            </div>
        </section>

        <!-- Campus Moments -->
        <section class="container section" id="moments">
            <div class="moments-intro">
                <div><div class="eyebrow">03 / BEHIND THE CAMPUS</div><h2>A little glimpse<br>of campus life.</h2></div>
                <p class="section-description">Every event creates a story. Every experience brings people together.</p>
            </div>
            <div class="moments-grid">
                <article class="moment"><img src="https://images.unsplash.com/photo-1523580494863-6f3031224c94?w=900" alt="Students attending a university event" loading="lazy"><div class="moment-caption"><span>01 / LEARNING</span><h3>Ideas come together.</h3></div></article>
                <article class="moment"><img src="https://images.unsplash.com/photo-1517486808906-6ca8b3f04846?w=700" alt="Students connecting" loading="lazy"><div class="moment-caption"><span>02 / PEOPLE</span><h3>Find your people.</h3></div></article>
                <article class="moment"><img src="https://images.unsplash.com/photo-1511578314322-379afb476865?w=700" alt="Campus celebration" loading="lazy"><div class="moment-caption"><span>03 / CULTURE</span><h3>Celebrate together.</h3></div></article>
                <article class="moment"><img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=1000" alt="University conference" loading="lazy"><div class="moment-caption"><span>04 / EXPERIENCE</span><h3>Make every moment count.</h3></div></article>
            </div>
        </section>

        <!-- Closing -->
        <section class="closing-section">
            <div class="container closing-content">
                <div class="eyebrow" style="color:#C4C3BC;">THE CAMPUS EDIT / YOUR STORY</div>
                <h2>Your next chapter<br><em>starts here.</em></h2>
                <p>Find an event. Meet new people. Discover new interests and create experiences worth remembering.</p>
                <a href="{{ route('events.index') }}" class="closing-button">EXPLORE CAMPUS EVENTS &nearr;</a>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container footer-content">
            <div>
                <div class="logo">THE CAMPUS EDIT.</div>
                <p>Campus Event Management and Registration System<br>Tunku Abdul Rahman University of Management and Technology</p>
                <p style="margin-top:10px;">&copy; 2026 THE CAMPUS EDIT. All rights reserved.</p>
            </div>
            <div class="footer-links"><a href="#discover">Discover</a><a href="{{ route('events.index') }}">Events</a><a href="#timeline">Timeline</a><a href="#moments">Campus Life</a></div>
        </div>
    </footer>

    <!-- Featured Event Spotlight Modal -->
    <div class="spotlight-modal" id="spotlight-modal" aria-hidden="true">
        <div class="spotlight-backdrop" data-close-spotlight></div>
        <section class="spotlight-dialog" role="dialog" aria-modal="true" aria-labelledby="spotlight-title" tabindex="-1">
            <button class="spotlight-close" type="button" aria-label="Close preview" data-close-spotlight>&times;</button>

            <div class="spotlight-art" id="spotlight-art">
                <img id="spotlight-image" alt="" hidden>
                <div class="spotlight-art-graphic" id="spotlight-art-graphic" hidden>
                    <span>THE CAMPUS EDIT / FEATURED</span>
                    <strong id="spotlight-graphic-title">Event Title</strong>
                    <small id="spotlight-graphic-category">CAMPUS EXPERIENCE</small>
                </div>
                <span class="spotlight-art-label" id="spotlight-art-label">FEATURED EVENT</span>
            </div>

            <div class="spotlight-copy">
                <div class="eyebrow">THE CAMPUS EDIT / EVENT SPOTLIGHT</div>
                <div class="spotlight-category" id="spotlight-category">WORKSHOP</div>
                <h2 id="spotlight-title">Event Title</h2>
                <p class="spotlight-description" id="spotlight-description">Event description goes here.</p>

                <div class="spotlight-meta">
                    <div><span>DATE</span><strong id="spotlight-date">28 Nov 2026</strong></div>
                    <div><span>TIME</span><strong id="spotlight-time">10:00 AM</strong></div>
                    <div><span>VENUE</span><strong id="spotlight-venue">Main Campus</strong></div>
                    <div><span>CATEGORY</span><strong id="spotlight-category-detail">Workshop</strong></div>
                </div>

                <div class="spotlight-actions">
                    <a href="{{ route('events.index') }}" class="spotlight-primary" id="spotlight-view-event" hidden>VIEW THIS EVENT &nearr;</a>
                    <a href="{{ route('events.index') }}" class="spotlight-primary" id="spotlight-explore">EXPLORE MORE EVENTS &nearr;</a>
                    <button type="button" class="spotlight-secondary" data-close-spotlight>BACK TO POSTERS</button>
                </div>
                <p class="spotlight-note">Event details are subject to change. Please check with the organiser before attending.</p>
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            /* 1. Create the duplicate poster set for seamless looping. */
            const posterTrack = document.getElementById('poster-track');
            const originalPosterSet = document.getElementById('poster-set');

            if (posterTrack && originalPosterSet && !posterTrack.querySelector('.poster-set[aria-hidden="true"]')) {
                const duplicateSet = originalPosterSet.cloneNode(true);
                duplicateSet.removeAttribute('id');
                duplicateSet.setAttribute('aria-hidden', 'true');

                /* Duplicate loop posters stay visible but leave the tab order. */
                duplicateSet.querySelectorAll('a.poster-trigger, .poster-trigger').forEach(function (card) {
                    card.setAttribute('tabindex', '-1');
                    card.removeAttribute('role');
                    card.classList.remove('poster-trigger');
                    if (card.tagName === 'A') {
                        card.setAttribute('tabindex', '-1');
                        card.setAttribute('aria-hidden', 'true');
                    }
                });

                posterTrack.appendChild(duplicateSet);
            }

            /* 2. Spotlight modal: populate and open from poster data attributes. */
            const spotlightModal = document.getElementById('spotlight-modal');
            const spotlightDialog = spotlightModal?.querySelector('.spotlight-dialog');
            const spotlightCloseButton = spotlightModal?.querySelector('.spotlight-close');
            const spotlightImage = document.getElementById('spotlight-image');
            const spotlightGraphic = document.getElementById('spotlight-art-graphic');
            const spotlightArt = document.getElementById('spotlight-art');
            let lastFocusedElement = null;

            function setText(id, value) {
                const element = document.getElementById(id);
                if (element) element.textContent = value || '';
            }

            function openSpotlight(card) {
                if (!spotlightModal || !card) return;

                const data = card.dataset;
                lastFocusedElement = card;

                setText('spotlight-title', data.title);
                setText('spotlight-category', (data.category || 'Event').toUpperCase());
                setText('spotlight-category-detail', data.category || 'Event');
                setText('spotlight-date', data.date);
                setText('spotlight-time', data.time);
                setText('spotlight-venue', data.venue);
                setText('spotlight-description', data.description);
                setText('spotlight-art-label', (data.category || 'EVENT').toUpperCase() + ' / FEATURED');

                spotlightArt.className = 'spotlight-art';

                if (data.image) {
                    spotlightImage.src = data.image;
                    spotlightImage.alt = (data.title || 'Event') + ' event poster';
                    spotlightImage.hidden = false;
                    spotlightGraphic.hidden = true;
                } else {
                    spotlightImage.hidden = true;
                    spotlightImage.removeAttribute('src');
                    spotlightGraphic.hidden = false;

                    const allowedStyles = ['lavender', 'coral', 'sage', 'yellow'];
                    const selectedStyle = allowedStyles.includes(data.style) ? data.style : 'lavender';
                    spotlightArt.classList.add('spotlight-art--' + selectedStyle);

                    setText('spotlight-graphic-title', data.title);
                    setText('spotlight-graphic-category', (data.category || 'EVENT').toUpperCase() + ' / THE CAMPUS EDIT');
                }

                const viewEvent = document.getElementById('spotlight-view-event');
                if (viewEvent) {
                    if (data.url) {
                        viewEvent.href = data.url;
                        viewEvent.hidden = false;
                    } else {
                        viewEvent.hidden = true;
                        viewEvent.href = '{{ route('events.index') }}';
                    }
                }

                spotlightModal.classList.add('is-open');
                spotlightModal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('spotlight-open');

                requestAnimationFrame(function () {
                    spotlightCloseButton?.focus();
                });
            }

            function closeSpotlight() {
                if (!spotlightModal || !spotlightModal.classList.contains('is-open')) return;

                spotlightModal.classList.remove('is-open');
                spotlightModal.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('spotlight-open');

                if (lastFocusedElement && document.contains(lastFocusedElement)) {
                    lastFocusedElement.focus();
                }
                lastFocusedElement = null;
            }

            /* Poster Wall: published posters are native <a href> links (no JS navigation). */

            /* Decorative / fallback gallery cards may still open Spotlight. */
            const eventGallery = document.getElementById('event-gallery');

            eventGallery?.addEventListener('click', function (event) {
                if (event.target.closest('a')) return;
                const card = event.target.closest('.event-preview-trigger');
                if (!card) return;
                openSpotlight(card);
            });

            eventGallery?.addEventListener('keydown', function (event) {
                const card = event.target.closest('.event-preview-trigger');
                if (!card) return;

                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openSpotlight(card);
                }
            });

            /* Close controls and backdrop. */
            spotlightModal?.querySelectorAll('[data-close-spotlight]').forEach(function (element) {
                element.addEventListener('click', closeSpotlight);
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') closeSpotlight();

                /* Keep keyboard focus inside the open dialog. */
                if (event.key === 'Tab' && spotlightModal?.classList.contains('is-open')) {
                    const focusable = Array.from(spotlightDialog.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'));
                    if (!focusable.length) return;

                    const first = focusable[0];
                    const last = focusable[focusable.length - 1];

                    if (event.shiftKey && document.activeElement === first) {
                        event.preventDefault();
                        last.focus();
                    } else if (!event.shiftKey && document.activeElement === last) {
                        event.preventDefault();
                        first.focus();
                    }
                }
            });

            document.getElementById('spotlight-explore')?.addEventListener('click', closeSpotlight);

            /* 3. Mouse parallax on the poster wall. */
            const posterWall = document.getElementById('poster-wall');
            const allPosterCards = posterTrack?.querySelectorAll('.poster-card') || [];

            if (posterWall && window.matchMedia('(pointer: fine)').matches) {
                posterWall.addEventListener('pointermove', function (event) {
                    const rect = posterWall.getBoundingClientRect();
                    const x = (event.clientX - rect.left) / rect.width - 0.5;
                    const y = (event.clientY - rect.top) / rect.height - 0.5;

                    allPosterCards.forEach(function (card, index) {
                        const depth = ((index % 7) + 1) * 1.8;
                        card.style.setProperty('--mouse-x', (x * depth * 2) + 'px');
                        card.style.setProperty('--mouse-y', (y * depth * 2) + 'px');
                    });
                });

                posterWall.addEventListener('pointerleave', function () {
                    allPosterCards.forEach(function (card) {
                        card.style.setProperty('--mouse-x', '0px');
                        card.style.setProperty('--mouse-y', '0px');
                    });
                });
            }

            /* 4. Scroll reveal. */
            const revealElements = document.querySelectorAll('.section-heading, .event-card, .timeline-item, .moments-intro, .moment');

            if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                const revealObserver = new IntersectionObserver(function (entries, observer) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('visible');
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.12 });

                revealElements.forEach(function (element) {
                    element.classList.add('reveal');
                    revealObserver.observe(element);
                });
            } else {
                revealElements.forEach(function (element) {
                    element.classList.add('visible');
                });
            }

            /* 5. Featured Events horizontal gallery controls and progress. */
            const nextButton = document.getElementById('gallery-next');
            const prevButton = document.getElementById('gallery-prev');
            const progressBar = document.getElementById('gallery-progress-bar');

            if (eventGallery) {
                nextButton?.addEventListener('click', function () {
                    eventGallery.scrollBy({ left: 325, behavior: 'smooth' });
                });

                prevButton?.addEventListener('click', function () {
                    eventGallery.scrollBy({ left: -325, behavior: 'smooth' });
                });

                function updateGalleryProgress() {
                    if (!progressBar) return;
                    const maxScroll = eventGallery.scrollWidth - eventGallery.clientWidth;
                    const progress = maxScroll > 0 ? (eventGallery.scrollLeft / maxScroll) * 100 : 100;
                    progressBar.style.width = progress + '%';
                }

                eventGallery.addEventListener('scroll', updateGalleryProgress);
                window.addEventListener('resize', updateGalleryProgress);
                updateGalleryProgress();
            }

            /*
             * 6. Drag-to-scroll for the Featured Events gallery.
             * Do not capture the pointer or start scrolling on pointerdown.
             * A normal click on an <a> must navigate; only a real drag (past a
             * small threshold) scrolls and then suppresses the synthetic click.
             */
            let dragArmed = false;
            let isDragging = false;
            let dragStartX = 0;
            let dragStartScroll = 0;
            let dragMoved = false;
            let suppressNextClick = false;
            let activePointerId = null;
            const galleryDragThreshold = 8;

            eventGallery?.addEventListener('pointerdown', function (event) {
                if (event.pointerType !== 'mouse' || event.button !== 0) return;
                if (event.target.closest('button, input, textarea, select, label')) return;

                dragArmed = true;
                isDragging = false;
                dragMoved = false;
                dragStartX = event.clientX;
                dragStartScroll = eventGallery.scrollLeft;
                activePointerId = event.pointerId;
            });

            eventGallery?.addEventListener('pointermove', function (event) {
                if (!dragArmed || event.pointerId !== activePointerId) return;

                const distance = event.clientX - dragStartX;

                if (!isDragging && Math.abs(distance) > galleryDragThreshold) {
                    isDragging = true;
                    dragMoved = true;
                    eventGallery.classList.add('dragging');
                    try {
                        eventGallery.setPointerCapture(event.pointerId);
                    } catch (error) {
                        /* Capture can fail if the pointer was already released. */
                    }
                }

                if (!isDragging) return;

                event.preventDefault();
                eventGallery.scrollLeft = dragStartScroll - distance;
            });

            function stopGalleryDrag(event) {
                if (!dragArmed) return;

                const pointerId = event && event.pointerId != null ? event.pointerId : activePointerId;

                dragArmed = false;
                activePointerId = null;

                if (isDragging) {
                    isDragging = false;
                    eventGallery.classList.remove('dragging');
                    if (pointerId != null && eventGallery.hasPointerCapture(pointerId)) {
                        eventGallery.releasePointerCapture(pointerId);
                    }
                }

                if (dragMoved) {
                    suppressNextClick = true;
                    window.setTimeout(function () { suppressNextClick = false; }, 0);
                }
            }

            eventGallery?.addEventListener('pointerup', stopGalleryDrag);
            eventGallery?.addEventListener('pointercancel', stopGalleryDrag);
            eventGallery?.addEventListener('lostpointercapture', function () {
                if (!dragArmed && !isDragging) return;
                dragArmed = false;
                isDragging = false;
                activePointerId = null;
                eventGallery.classList.remove('dragging');
                if (dragMoved) {
                    suppressNextClick = true;
                    window.setTimeout(function () { suppressNextClick = false; }, 0);
                }
            });

            eventGallery?.addEventListener('click', function (event) {
                if (!suppressNextClick) return;
                event.preventDefault();
                event.stopPropagation();
                suppressNextClick = false;
            }, true);

            /* 7. Timeline category filters. */
            const filterButtons = document.querySelectorAll('.filter-button');
            const timelineItems = document.querySelectorAll('.timeline-item');

            filterButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    const selectedFilter = button.dataset.filter;

                    filterButtons.forEach(function (item) {
                        item.classList.remove('active');
                    });
                    button.classList.add('active');

                    timelineItems.forEach(function (item) {
                        const category = item.dataset.category;
                        item.hidden = selectedFilter !== 'all' && category !== selectedFilter;
                    });
                });
            });

            /* 8. Homepage mobile navigation. */
            const navToggle = document.getElementById('nav-toggle');
            const mobileNav = document.getElementById('mobile-nav');

            function setMobileNavOpen(open) {
                if (!navToggle || !mobileNav) return;
                navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                navToggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
                mobileNav.hidden = !open;
                mobileNav.classList.toggle('is-open', open);
                document.body.classList.toggle('mobile-nav-open', open);
            }

            navToggle?.addEventListener('click', function () {
                const open = navToggle.getAttribute('aria-expanded') !== 'true';
                setMobileNavOpen(open);
            });

            mobileNav?.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    setMobileNavOpen(false);
                });
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    setMobileNavOpen(false);
                }
            });

            window.addEventListener('resize', function () {
                if (window.matchMedia('(min-width: 701px)').matches) {
                    setMobileNavOpen(false);
                }
            });

        });
    </script>
</body>
</html>
