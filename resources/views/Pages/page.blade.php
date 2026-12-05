@php
    $settings = settings();
    $appName = !empty($settings['app_name']) ? $settings['app_name'] : 'Bengrid';
    $faviconUrl = gymFaviconUrl();
    $logoUrl = asset('assets/images/brand/bengrid-logo.png') . '?v=' . (@filemtime(public_path('assets/images/brand/bengrid-logo.png')) ?: 1);
    $menus = \App\Models\Page::where('enabled', 1)->get();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="author" content="{{ $appName }}">
    <title>{{ $page->title }} &mdash; {{ $appName }}</title>
    <meta name="description" content="{{ $page->title }} for {{ $appName }}. Contact admin@grekam.in for any legal or privacy enquiries.">

    <link rel="icon" href="{{ $faviconUrl }}" />
    <link rel="shortcut icon" href="{{ $faviconUrl }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/gymit-landing.css') }}?v={{ @filemtime(public_path('assets/css/gymit-landing.css')) }}">
    <style>
        .gm-legal-hero {
            padding: calc(var(--nav-height) + 64px) 0 48px;
            background:
                radial-gradient(ellipse 65% 50% at 50% -15%, rgba(247, 172, 43, 0.14), transparent 65%),
                var(--bg-base);
            border-bottom: 1px solid var(--border);
        }
        .gm-legal-hero__inner {
            max-width: 860px;
            margin: 0 auto;
        }
        .gm-legal-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 16px;
            margin-top: 14px;
            font-family: var(--font-mono);
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        .gm-legal-main {
            padding: 56px 0 88px;
            background: var(--bg-base);
        }
        .gm-legal-card {
            max-width: 860px;
            margin: 0 auto;
            background: var(--bg-surface);
            border: 1px solid var(--border-strong);
            border-radius: var(--radius-lg);
            padding: 44px 48px;
            box-shadow: var(--shadow-card);
        }
        .gm-legal-prose {
            color: var(--text-secondary);
            font-size: 0.98rem;
            line-height: 1.78;
        }
        .gm-legal-prose h1,
        .gm-legal-prose h2,
        .gm-legal-prose h3,
        .gm-legal-prose h4 {
            font-family: var(--font-display);
            color: #FFFFFF;
            font-weight: 700;
            margin-top: 2rem;
            margin-bottom: 0.75rem;
            line-height: 1.25;
        }
        .gm-legal-prose h2 { font-size: 1.45rem; }
        .gm-legal-prose h3 { font-size: 1.18rem; }
        .gm-legal-prose p {
            margin: 0 0 1.1rem;
            color: var(--text-secondary) !important;
            background: transparent !important;
        }
        .gm-legal-prose span,
        .gm-legal-prose li,
        .gm-legal-prose div {
            color: inherit !important;
            background: transparent !important;
        }
        .gm-legal-prose strong,
        .gm-legal-prose b {
            color: #FFFFFF !important;
        }
        .gm-legal-prose ul,
        .gm-legal-prose ol {
            padding-left: 1.4rem;
            margin: 0 0 1.25rem;
        }
        .gm-legal-prose li {
            margin-bottom: 0.45rem;
        }
        .gm-legal-prose a {
            color: var(--accent) !important;
            text-decoration: underline;
            text-underline-offset: 3px;
        }
        .gm-legal-prose hr {
            border: none;
            border-top: 1px solid var(--border);
            margin: 2rem 0;
        }
        .gm-legal-contact {
            max-width: 860px;
            margin: 28px auto 0;
            background: linear-gradient(135deg, rgba(247, 172, 43, 0.10), rgba(32, 34, 38, 0.95));
            border: 1px solid rgba(247, 172, 43, 0.32);
            border-radius: var(--radius-md);
            padding: 26px 32px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
        }
        .gm-legal-contact h3 {
            font-family: var(--font-display);
            font-size: 1.15rem;
            margin: 0 0 4px;
            color: #FFFFFF;
        }
        .gm-legal-contact p {
            margin: 0;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }
        @media (max-width: 768px) {
            .gm-legal-card {
                padding: 26px 20px;
            }
            .gm-legal-contact {
                padding: 22px 20px;
            }
        }
    </style>
</head>
<body class="gymit-landing">

    <header class="gm-nav is-scrolled" id="gmNav">
        <div class="gm-container gm-nav__inner">
            <a href="{{ route('home') }}" class="gm-logo" aria-label="{{ $appName }} Home">
                <img src="{{ $logoUrl }}" alt="{{ $appName }}" class="gm-logo__img" />
            </a>

            <nav aria-label="Primary navigation">
                <ul class="gm-nav__links">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><a href="{{ route('home') }}#features">Features</a></li>
                    <li><a href="{{ route('home') }}#solutions">Solutions</a></li>
                    <li><a href="{{ route('home') }}#pricing">Pricing</a></li>
                    @foreach ($menus as $menu)
                        <li>
                            <a href="{{ route('page', $menu->slug) }}"
                               style="{{ $menu->slug === $page->slug ? 'color: var(--accent);' : '' }}">
                                {{ $menu->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="gm-nav__actions">
                <a href="{{ route('login') }}" class="gm-btn gm-btn--ghost gm-btn--sm">Login</a>
                <a href="{{ route('register') }}" class="gm-btn gm-btn--primary gm-btn--sm">Get Started</a>
            </div>
        </div>
    </header>

    <section class="gm-legal-hero">
        <div class="gm-container">
            <div class="gm-legal-hero__inner">
                <div class="gm-eyebrow">LEGAL &amp; COMPLIANCE &middot; {{ strtoupper($appName) }}</div>
                <h1 class="gm-h2" style="margin-bottom: 0;">{{ $page->title }}</h1>
                <div class="gm-legal-meta">
                    <span>Last updated: {{ dateFormat($page->updated_at) }}</span>
                    <span>&middot;</span>
                    <span>Contact: <a href="mailto:admin@grekam.in" style="color: var(--accent);">admin@grekam.in</a></span>
                </div>
            </div>
        </div>
    </section>

    <main class="gm-legal-main">
        <div class="gm-container">
            <article class="gm-legal-card">
                <div class="gm-legal-prose">
                    {!! $page->content !!}
                </div>
            </article>

            <div class="gm-legal-contact">
                <div>
                    <h3>Questions about our {{ $page->title }}?</h3>
                    <p>Reach our legal and compliance team directly at <a href="mailto:admin@grekam.in" class="gm-grekam-link">admin@grekam.in</a>.</p>
                </div>
                <div class="gm-btn-group">
                    <a href="mailto:admin@grekam.in" class="gm-btn gm-btn--primary gm-btn--sm">Email admin@grekam.in</a>
                    <a href="{{ route('home') }}" class="gm-btn gm-btn--secondary gm-btn--sm">Back to Home</a>
                </div>
            </div>
        </div>
    </main>

    <footer class="gm-footer" style="padding: 36px 0;">
        <div class="gm-container">
            <div class="gm-footer__bottom" style="padding-top: 0;">
                <div>
                    &copy; {{ date('Y') }} {{ $appName }}. All rights reserved. &middot;
                    A product of <a href="https://www.grekam.in" target="_blank" rel="noopener noreferrer" class="gm-grekam-link">Grekam</a>
                </div>
                <div style="display:flex; gap:18px; flex-wrap:wrap;">
                    <a href="mailto:admin@grekam.in" class="gm-grekam-link">admin@grekam.in</a>
                    <a href="https://wa.me/919843199556" target="_blank" rel="noopener noreferrer" style="color: var(--text-secondary);">WhatsApp: +91 98431 99556</a>
                </div>
            </div>
        </div>
    </footer>

</body>
</html>
