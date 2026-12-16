@php
    $ogImage = gymOgImageUrl();
    $canonicalUrl = url()->current();
    $faviconUrl = gymFaviconUrl();
    $waHref = 'https://wa.me/919843199556?text=' . rawurlencode('Hi Bengrid, I would like a demo of Bengrid Gym Management Software');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="author" content="Bengrid by Grekam Tech">
    <title>@yield('seo_title', 'Bengrid – Gym Management Software & App in India')</title>
    <meta name="title" content="@yield('seo_title', 'Bengrid – Gym Management Software & App in India')">
    <meta name="description" content="@yield('seo_description', 'Manage gym members, memberships, payments, attendance, enquiries and renewals with Bengrid Gym Management Software.')">
    <meta name="keywords" content="@yield('seo_keywords', 'gym management software India, gym management app, gym billing software, gym attendance software, Bengrid')">
    <link rel="canonical" href="{{ $canonicalUrl }}">

    <meta property="og:site_name" content="Bengrid">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:title" content="@yield('seo_title', 'Bengrid – Gym Management Software & App in India')">
    <meta property="og:description" content="@yield('seo_description', 'Manage gym members, memberships, payments, attendance, enquiries and renewals with Bengrid Gym Management Software.')">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:secure_url" content="{{ $ogImage }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1024">
    <meta property="og:image:height" content="546">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ $canonicalUrl }}">
    <meta name="twitter:title" content="@yield('seo_title', 'Bengrid – Gym Management Software & App in India')">
    <meta name="twitter:description" content="@yield('seo_description', 'Manage gym members, memberships, payments, attendance, enquiries and renewals with Bengrid Gym Management Software.')">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <link rel="icon" href="{{ $faviconUrl }}" />
    <link rel="shortcut icon" href="{{ $faviconUrl }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    @stack('schema')
    <style>
        :root {
            --bg: #141517;
            --surface: #1e2024;
            --surface-2: #272a30;
            --border: rgba(255,255,255,0.09);
            --primary: #f7ac2b;
            --primary-ink: #141517;
            --text: #f8f9fa;
            --muted: #a1a7b3;
            --success: #22c985;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            line-height: 1.65;
            -webkit-font-smoothing: antialiased;
        }
        a { color: var(--primary); text-decoration: none; }
        a:hover { text-decoration: underline; }
        .wrap { max-width: 1080px; margin: 0 auto; padding: 0 20px; }
        header.seo-nav {
            position: sticky; top: 0; z-index: 50;
            background: rgba(20,21,23,0.9); backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--border);
        }
        .seo-nav__inner {
            display: flex; align-items: center; justify-content: space-between;
            gap: 16px; min-height: 68px; flex-wrap: wrap; padding: 10px 0;
        }
        .seo-nav__brand img { height: 32px; width: auto; display: block; }
        .seo-nav__links { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; font-size: 14px; }
        .seo-nav__links a { color: var(--muted); font-weight: 500; }
        .seo-nav__links a:hover { color: var(--text); text-decoration: none; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 11px 20px; border-radius: 10px; font-weight: 700; font-size: 14px;
            border: 1px solid transparent; cursor: pointer; text-decoration: none !important;
        }
        .btn-primary { background: var(--primary); color: var(--primary-ink); }
        .btn-outline { background: transparent; color: var(--text); border-color: var(--border); }
        .btn-outline:hover { border-color: var(--primary); color: var(--primary); }
        .seo-crumb { font-size: 13px; color: var(--muted); padding: 22px 0 8px; display: flex; gap: 8px; flex-wrap: wrap; }
        .seo-crumb a { color: var(--muted); }
        .seo-hero { padding: 28px 0 42px; }
        .seo-eyebrow {
            display: inline-block; padding: 5px 13px; border-radius: 999px;
            background: rgba(247,172,43,0.14); border: 1px solid rgba(247,172,43,0.34);
            color: var(--primary); font-size: 12px; font-weight: 700; letter-spacing: 0.08em;
            text-transform: uppercase; margin-bottom: 16px;
        }
        h1 {
            font-family: 'Space Grotesk', 'Inter', sans-serif;
            font-size: clamp(30px, 5vw, 48px); line-height: 1.12; letter-spacing: -0.03em;
            margin-bottom: 16px;
        }
        h2 { font-size: clamp(22px, 3.2vw, 30px); letter-spacing: -0.02em; margin-bottom: 14px; }
        h3 { font-size: 18px; margin-bottom: 8px; }
        .seo-lead { font-size: 17px; color: var(--muted); max-width: 760px; margin-bottom: 24px; }
        .seo-cta-row { display: flex; gap: 12px; flex-wrap: wrap; }
        .seo-answer-box {
            margin: 28px 0; padding: 22px 24px; border-radius: 16px;
            background: linear-gradient(135deg, rgba(247,172,43,0.09), rgba(30,32,36,0.95));
            border: 1px solid rgba(247,172,43,0.32);
        }
        .seo-answer-box__label { font-size: 11px; font-weight: 800; letter-spacing: 0.1em; color: var(--primary); text-transform: uppercase; margin-bottom: 6px; }
        .seo-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(270px, 1fr)); gap: 18px; margin: 24px 0 44px; }
        .seo-card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 16px; padding: 22px;
        }
        .seo-card p { color: var(--muted); font-size: 14.5px; }
        .seo-faq { margin: 40px 0; }
        .seo-faq details {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 14px; padding: 16px 20px; margin-bottom: 12px;
        }
        .seo-faq summary { font-weight: 700; cursor: pointer; font-size: 15.5px; }
        .seo-faq details p { color: var(--muted); margin-top: 10px; font-size: 14.5px; }
        .seo-table-wrap { overflow-x: auto; margin: 18px 0 28px; border: 1px solid var(--border); border-radius: 14px; }
        table.seo-table { width: 100%; border-collapse: collapse; min-width: 560px; background: var(--surface); }
        table.seo-table th, table.seo-table td { padding: 14px 16px; text-align: left; border-bottom: 1px solid var(--border); font-size: 14.5px; }
        table.seo-table th { color: var(--primary); font-size: 12.5px; text-transform: uppercase; letter-spacing: 0.06em; background: var(--surface-2); }
        table.seo-table td { color: var(--muted); }
        table.seo-table td:first-child { color: var(--text); font-weight: 600; }
        .seo-cta-banner {
            margin: 48px 0; padding: 34px 28px; border-radius: 20px;
            background: var(--surface); border: 1px solid rgba(247,172,43,0.34);
            display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap;
        }
        footer.seo-footer {
            border-top: 1px solid var(--border); padding: 36px 0 48px; margin-top: 48px;
            color: var(--muted); font-size: 13.5px;
        }
        .seo-footer__links { display: flex; flex-wrap: wrap; gap: 14px 22px; margin: 14px 0 20px; }
        .seo-footer__links a { color: var(--muted); }
        .seo-footer__links a:hover { color: var(--primary); }
    </style>
</head>
<body>
    <header class="seo-nav">
        <div class="wrap seo-nav__inner">
            <a href="{{ url('/') }}" class="seo-nav__brand" aria-label="Bengrid Home">
                <img src="{{ asset('assets/images/brand/bengrid-logo.png') }}" alt="Bengrid Gym Management Software" />
            </a>
            <nav class="seo-nav__links" aria-label="Primary">
                <a href="{{ url('/gym-management-software') }}">Software</a>
                <a href="{{ url('/gym-billing-software') }}">Billing</a>
                <a href="{{ url('/gym-attendance-software') }}">QR Check-In</a>
                <a href="{{ url('/gym-management-app') }}">Mobile App</a>
                <a href="{{ url('/resources') }}">Guides</a>
                <a href="{{ route('login') }}">Sign In</a>
                <a href="{{ route('register') }}" class="btn btn-primary" style="padding:8px 16px;">Start Free</a>
            </nav>
        </div>
    </header>

    <main class="wrap">
        @yield('content')

        <section class="seo-cta-banner" aria-label="Get started with Bengrid">
            <div>
                <h2 style="margin-bottom:6px;">Ready to Simplify Your Gym Operations?</h2>
                <p style="color:var(--muted); max-width:560px;">Launch your gym workspace in 60 seconds — with one-time payment options, zero biometric hardware, and direct WhatsApp onboarding from Grekam Tech.</p>
            </div>
            <div class="seo-cta-row">
                <a href="{{ route('register') }}" class="btn btn-primary">Create Your Gym Workspace</a>
                <a href="{{ $waHref }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline">WhatsApp Demo: +91 98431 99556</a>
            </div>
        </section>
    </main>

    <footer class="seo-footer">
        <div class="wrap">
            <strong style="color:var(--text);">Bengrid — Gym Management Software &amp; App in India</strong>
            <div class="seo-footer__links">
                <a href="{{ url('/') }}">Home</a>
                <a href="{{ url('/gym-management-software') }}">Gym Management Software</a>
                <a href="{{ url('/gym-membership-software') }}">Membership Software</a>
                <a href="{{ url('/gym-billing-software') }}">Gym Billing Software</a>
                <a href="{{ url('/gym-attendance-software') }}">QR Attendance System</a>
                <a href="{{ url('/gym-management-app') }}">Gym Management App</a>
                <a href="{{ url('/gym-software-tamil-nadu') }}">Tamil Nadu Gyms</a>
                <a href="{{ url('/resources') }}">Guides &amp; Resources</a>
            </div>
            <p>&copy; {{ date('Y') }} Bengrid &middot; Built by <a href="https://www.grekam.in" target="_blank" rel="noopener noreferrer">Grekam Tech</a> (Coimbatore, Tamil Nadu, India) &middot; <a href="mailto:admin@grekam.in">admin@grekam.in</a></p>
        </div>
    </footer>
</body>
</html>
