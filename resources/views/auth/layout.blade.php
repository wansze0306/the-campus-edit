{{-- Module: User Management (Module 4) | Author: Rafael Hon Zhong Hang --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title') — THE CAMPUS EDIT</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --paper: #F4F4F2;
            --dark: #444440;
            --muted: #85857F;
            --line: #DADAD6;
            --coral: #E98978;
        }

        body {
            background: var(--paper);
            color: var(--dark);
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .auth-shell {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
            padding: 18px;
            gap: 18px;
        }

        /* LEFT EDITORIAL PANEL */

        .auth-visual {
            position: relative;
            min-height: calc(100vh - 36px);
            overflow: hidden;
            background:
                linear-gradient(
                    to top,
                    rgba(25,25,23,.78),
                    rgba(25,25,23,.05) 85%
                ),
                url('https://images.unsplash.com/photo-1523580494863-6f3031224c94?w=1400')
                center/cover;

            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 35px;
            color: white;
        }

        .visual-top {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            letter-spacing: 2px;
        }

        .visual-content {
            max-width: 570px;
        }

        .visual-content .eyebrow {
            font-size: 10px;
            letter-spacing: 2px;
            margin-bottom: 25px;
            color: #E3DDD3;
        }

        .visual-content h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(45px, 5vw, 76px);
            line-height: 1.04;
            font-weight: 500;
            letter-spacing: -2px;
        }

        .visual-content h1 em {
            color: #E9C9B9;
        }

        .visual-content p {
            margin-top: 22px;
            max-width: 390px;
            color: #E1DFDA;
            font-size: 13px;
            line-height: 1.9;
        }

        .visual-bottom {
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            letter-spacing: 1.5px;
            color: #E1DFDA;
        }

        /* RIGHT FORM PANEL */

        .auth-main {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 45px 7%;
            position: relative;
        }

        .auth-top {
            position: absolute;
            top: 30px;
            left: 7%;
            right: 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .auth-brand {
            font-size: 15px;
            font-weight: 800;
            letter-spacing: -.7px;
        }

        .back-home {
            font-size: 11px;
            color: var(--muted);
            border-bottom: 1px solid #B8B8B2;
            padding-bottom: 4px;
        }

        .auth-card {
            width: 100%;
            max-width: 520px;
            padding-top: 35px;
        }

        .auth-role-guide {
            margin-top: 36px;
            padding-top: 28px;
            border-top: 1px solid var(--line);
        }

        .auth-role-guide-eyebrow {
            font-size: 10px;
            letter-spacing: 2px;
            color: var(--muted);
            font-weight: 600;
        }

        .auth-role-guide-intro h3 {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 600;
            letter-spacing: -.5px;
            margin: 10px 0 8px;
        }

        .auth-role-guide-intro p {
            font-size: 11px;
            line-height: 1.7;
            color: var(--muted);
        }

        .auth-role-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 18px;
        }

        .auth-role-card {
            padding: 14px 14px 16px;
            border: 1px solid var(--line);
            background: #FAFAF8;
        }

        .auth-role-card.role-student .auth-role-icon { background: #F4F1EA; }
        .auth-role-card.role-club_representative .auth-role-icon { background: #EEF2EA; color: #44573A; }
        .auth-role-card.role-external_organisation .auth-role-icon { background: #F0F0EC; }
        .auth-role-card.role-administrator .auth-role-icon { background: #F8ECEA; color: #8C433A; }

        .auth-role-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            margin-bottom: 10px;
            border: 1px solid var(--line);
            color: var(--dark);
        }

        .auth-role-card h4 {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .4px;
            margin-bottom: 6px;
        }

        .auth-role-card p {
            font-size: 10px;
            line-height: 1.6;
            color: var(--muted);
        }

        .ui-icon {
            display: inline-block;
            vertical-align: -0.2em;
            flex-shrink: 0;
        }

        .auth-eyebrow {
            font-size: 10px;
            letter-spacing: 2px;
            color: var(--muted);
            font-weight: 600;
        }

        .auth-card h2 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(38px, 4vw, 51px);
            font-weight: 600;
            letter-spacing: -1.5px;
            margin-top: 17px;
            line-height: 1.1;
        }

        .auth-card h2 span {
            color: var(--coral);
        }

        .auth-subtitle {
            margin-top: 13px;
            font-size: 12px;
            line-height: 1.8;
            color: var(--muted);
        }

        /* STATUS AND ERRORS */

        .auth-alert {
            margin-top: 22px;
            padding: 12px 14px;
            background: #E5EBE1;
            color: #52664A;
            font-size: 11px;
            line-height: 1.6;
        }

        .auth-error-box {
            margin-top: 20px;
            padding: 12px 14px;
            background: #F7E6E2;
            color: #994D42;
            font-size: 11px;
            line-height: 1.7;
        }

        /* FORM */

        .auth-form {
            margin-top: 32px;
        }

        .form-group {
            margin-bottom: 21px;
        }

        .form-group label {
            display: block;
            margin-bottom: 9px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .form-group input {
            width: 100%;
            height: 49px;
            padding: 0 15px;
            border: 1px solid #D4D4CE;
            background: #FAFAF8;
            outline: none;
            font-family: inherit;
            font-size: 12px;
            color: var(--dark);
            transition: border .25s, box-shadow .25s;
        }

        .form-group input:focus {
            border-color: #77776F;
            box-shadow: 0 0 0 3px rgba(120,120,110,.08);
        }

        .form-group input::placeholder {
            color: #ADADA6;
        }

        .field-error {
            color: #B45A4E;
            font-size: 10px;
            margin-top: 7px;
        }

        /* PASSWORD VISIBILITY */

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 65px;
        }

        .password-toggle {
            position: absolute;
            right: 13px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: var(--muted);
            font-size: 10px;
            font-weight: 700;
        }

        /* REMEMBER ME */

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 5px 0 25px;
        }

        .remember-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            color: var(--muted);
            cursor: pointer;
        }

        .remember-label input {
            accent-color: var(--dark);
        }

        /* BUTTON */

        .auth-submit {
            width: 100%;
            height: 52px;
            border: none;
            background: var(--dark);
            color: white;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            transition: background .3s, transform .3s;
        }

        .auth-submit:hover {
            background: #777065;
            transform: translateY(-3px);
        }

        .auth-switch {
            margin-top: 27px;
            text-align: center;
            color: var(--muted);
            font-size: 11px;
        }

        .auth-switch a {
            color: var(--dark);
            font-weight: 700;
            border-bottom: 1px solid var(--dark);
            padding-bottom: 3px;
        }

        .auth-footer {
            margin-top: 38px;
            padding-top: 18px;
            border-top: 1px solid var(--line);
            text-align: center;
            font-size: 9px;
            color: #999991;
            letter-spacing: .5px;
        }

        /* MOBILE */

        @media(max-width: 850px) {

            .auth-shell {
                grid-template-columns: 1fr;
                padding: 10px;
            }

            .auth-visual {
                min-height: 300px;
                padding: 25px;
            }

            .visual-content h1 {
                font-size: 43px;
            }

            .visual-content p {
                font-size: 11px;
            }

            .auth-main {
                min-height: 650px;
                padding: 100px 7% 50px;
            }

            .auth-top {
                top: 25px;
            }

            .auth-card {
                max-width: 520px;
            }

            .auth-role-grid {
                grid-template-columns: 1fr;
            }
        }

        @media(max-width: 480px) {
            .auth-role-grid {
                grid-template-columns: 1fr;
            }
        }

        @media(prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: .01ms !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>

<body>

<div class="auth-shell">

    <!-- EDITORIAL LEFT PANEL -->

    <section class="auth-visual">

        <div class="visual-top">
            <span>THE CAMPUS EDIT.</span>
            <span>TAR UMT / 2026</span>
        </div>

        <div class="visual-content">

            <div class="eyebrow">
                DISCOVER / PARTICIPATE / CONNECT
            </div>

            <h1>
                Every moment<br>
                begins with<br>
                <em>an experience.</em>
            </h1>

            <p>
                Your campus is full of opportunities.
                Find your people, discover new interests
                and make every university experience count.
            </p>

        </div>

        <div class="visual-bottom">
            <span>YOUR CAMPUS. YOUR STORY.</span>
            <span>ISSUE 001</span>
        </div>

    </section>


    <!-- RIGHT AUTHENTICATION PANEL -->

    <main class="auth-main">

        <div class="auth-top">

            <a href="{{ route('home') }}" class="auth-brand">
                THE CAMPUS EDIT.
            </a>

            <a href="{{ route('home') }}" class="back-home">
                ← BACK TO HOME
            </a>

        </div>

        <div class="auth-card">
            @yield('content')
        </div>

    </main>

</div>

<script>
    // Show / Hide Password

    document.querySelectorAll('.password-toggle').forEach(button => {

        button.addEventListener('click', function () {

            const input = document.getElementById(
                this.dataset.target
            );

            if (!input) return;

            const isPassword = input.type === 'password';

            input.type = isPassword ? 'text' : 'password';

            this.textContent = isPassword ? 'HIDE' : 'SHOW';

        });

    });
</script>

</body>
</html>
