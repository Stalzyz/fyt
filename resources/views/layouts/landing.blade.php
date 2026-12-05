@php
    $settings = settings();
    $paymentSettings = subscriptionPaymentSettings();
    $currencySymbol = $paymentSettings['CURRENCY_SYMBOL'] ?? '$';
    \App::setLocale('english');

    $appName = !empty($settings['app_name']) ? $settings['app_name'] : 'GYMIT';
    $seoTitle = !empty($settings['meta_seo_title'])
        ? $settings['meta_seo_title']
        : 'GYMIT — The Operating System for Modern Fitness Businesses';
    $seoDesc = !empty($settings['meta_seo_description'])
        ? $settings['meta_seo_description']
        : 'Manage smarter. Grow faster. Scale your fitness business with GYMIT — the complete Gym Management Operating System.';
    $seoKeywords = !empty($settings['meta_seo_keyword'])
        ? $settings['meta_seo_keyword']
        : 'gym management software, fitness business operating system, gym CRM, membership management, WhatsApp gym automation, multi-outlet gym software';

    $gymitFaqs = [
        [
            'q' => 'What is GYMIT?',
            'a' => 'GYMIT is a gym management platform that helps fitness businesses manage members, memberships, attendance, payments, staff, enquiries and communication from one centralised system.',
        ],
        [
            'q' => 'Can I manage multiple gym branches?',
            'a' => 'Yes. GYMIT is designed to support multiple outlets under one organisation, with centralised management and outlet-level access controls.',
        ],
        [
            'q' => 'Can I manage membership renewals?',
            'a' => 'Yes. You can manage membership plans, activation, expiry, renewal, freezes and membership history.',
        ],
        [
            'q' => 'Does GYMIT support WhatsApp automation?',
            'a' => 'GYMIT is designed to integrate with WhatsApp Cloud API to support approved template messaging and automated member communication. Availability depends on account configuration and Meta requirements.',
        ],
        [
            'q' => 'Can I send automated emails?',
            'a' => 'Yes. The platform supports email templates and event-driven communication workflows, subject to email provider configuration.',
        ],
        [
            'q' => 'Can my trainers access the platform?',
            'a' => 'Staff and trainers can receive role-based access according to the permissions assigned by the gym administrator.',
        ],
        [
            'q' => 'Can members access their own information?',
            'a' => 'The Member Portal is designed to provide members with access to their own membership and fitness information, based on the features enabled by the gym.',
        ],
        [
            'q' => "Can I customise the platform with my gym's logo?",
            'a' => 'Organisation branding can be customised where supported by the active subscription plan and platform settings.',
        ],
        [
            'q' => "Is my gym's data separate from other gyms?",
            'a' => "GYMIT uses a multi-tenant architecture designed to isolate each organisation's business data and access.",
        ],
    ];

    $tierBlueprints = [
        [
            'name' => 'Starter',
            'audience' => 'For independent gyms',
            'featured' => false,
            'highlights' => [
                'Single-outlet workspace',
                'Member & membership management',
                'Attendance & invoice tracking',
                'Role-based staff access',
            ],
        ],
        [
            'name' => 'Growth',
            'audience' => 'For expanding fitness businesses',
            'featured' => true,
            'highlights' => [
                'CRM & enquiry follow-up workflows',
                'WhatsApp & email automation centre',
                'Workouts, diet plans & class scheduling',
                'Member portal experience',
            ],
        ],
        [
            'name' => 'Business',
            'audience' => 'For gyms with multiple outlets',
            'featured' => false,
            'highlights' => [
                'Multi-outlet control centre',
                'Outlet-wise revenue & attendance reporting',
                'Inventory & retail sales tracking',
                'Brand identity customisation',
            ],
        ],
        [
            'name' => 'Enterprise',
            'audience' => 'For larger fitness operations',
            'featured' => false,
            'highlights' => [
                'Custom capacity & outlet limits',
                'Advanced access & audit history',
                'Dedicated onboarding support',
                'Tailored commercial configuration',
            ],
        ],
    ];

    $legalLinks = [];
    if (!empty($menus)) {
        foreach ($menus as $menuPage) {
            $legalLinks[strtolower($menuPage->title)] = route('page', $menuPage->slug);
        }
    }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="author" content="GYMIT">
    <title>{{ $seoTitle }}</title>
    <meta name="title" content="{{ $seoTitle }}">
    <meta name="keywords" content="{{ $seoKeywords }}">
    <meta name="description" content="{{ $seoDesc }}">

    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    @if (!empty($settings['meta_seo_image']))
        <meta property="og:image" content="{{ asset(Storage::url('upload/seo')) . '/' . $settings['meta_seo_image'] }}">
    @endif

    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="{{ url('/') }}">
    <meta property="twitter:title" content="{{ $seoTitle }}">
    <meta property="twitter:description" content="{{ $seoDesc }}">

    @php $landingFavicon = gymFaviconUrl(); @endphp
    <link rel="icon" href="{{ $landingFavicon }}" />
    <link rel="shortcut icon" href="{{ $landingFavicon }}" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/gymit-landing.css') }}?v={{ @filemtime(public_path('assets/css/gymit-landing.css')) }}">
</head>
<body class="gymit-landing">

    {{-- =====================================================================
         01. HEADER / NAVIGATION
         ===================================================================== --}}
    <header class="gm-nav" id="gmNav">
        <div class="gm-container gm-nav__inner">
            <a href="#home" class="gm-logo" aria-label="GYMIT Home">
                <span class="gm-logo__mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6.5 6.5h11v11h-11z" opacity="0.22" fill="currentColor" stroke="none"/>
                        <path d="M4 12h4l2.5-6 3 12 2.5-6H20"/>
                    </svg>
                </span>
                <span>GYMIT</span>
                <span class="gm-logo__tag">OS</span>
            </a>

            <nav aria-label="Primary navigation">
                <ul class="gm-nav__links">
                    <li><a href="#home">Home</a></li>
                    <li><a href="#features">Features</a></li>
                    <li><a href="#solutions">Solutions</a></li>
                    <li><a href="#integrations">Integrations</a></li>
                    <li><a href="#pricing">Pricing</a></li>
                    <li><a href="#resources">Resources</a></li>
                    <li><a href="#contact">Contact</a></li>
                </ul>
            </nav>

            <div class="gm-nav__actions">
                <a href="{{ route('login') }}" class="gm-btn gm-btn--ghost gm-btn--sm">Login</a>
                <a href="{{ route('register') }}" class="gm-btn gm-btn--primary gm-btn--sm">Get Started</a>
            </div>

            <button type="button" class="gm-nav__toggle" id="gmNavToggle" aria-label="Toggle navigation menu" aria-expanded="false">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <line x1="3" y1="7" x2="21" y2="7"/>
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="17" x2="21" y2="17"/>
                </svg>
            </button>
        </div>
    </header>

    <div class="gm-mobile-menu" id="gmMobileMenu">
        <div class="gm-mobile-menu__links">
            <a href="#home">Home</a>
            <a href="#features">Features</a>
            <a href="#solutions">Solutions</a>
            <a href="#integrations">Integrations</a>
            <a href="#pricing">Pricing</a>
            <a href="#resources">Resources</a>
            <a href="#contact">Contact</a>
        </div>
        <div class="gm-mobile-menu__actions">
            <a href="{{ route('login') }}" class="gm-btn gm-btn--secondary">Login</a>
            <a href="{{ route('register') }}" class="gm-btn gm-btn--primary">Get Started</a>
            <a href="https://wa.me/919843199556?text=Hi%20GYMIT%2C%20I%20would%20like%20to%20know%20more%20about%20GYMIT%20OS" target="_blank" rel="noopener noreferrer" class="gm-btn gm-btn--whatsapp">
                WhatsApp: +91 98431 99556
            </a>
        </div>
    </div>

    <main>
        {{-- =====================================================================
             02. HERO SECTION
             ===================================================================== --}}
        <section class="gm-section gm-section--hero" id="home">
            <div class="gm-grid-bg" aria-hidden="true"></div>
            <div class="gm-container">
                <div class="gm-hero__top">
                    <div class="gm-hero__kicker">
                        <span class="gm-hero__kicker-code">01 / INTRODUCING GYMIT</span>
                        <span class="gm-hero__kicker-sep"></span>
                        <span class="gm-hero__kicker-label">THE COMPLETE GYM MANAGEMENT PLATFORM</span>
                    </div>

                    <h1 class="gm-h1">
                        Your Gym. Your Members.<br>
                        Your Business. <span class="gm-accent-text">All Under Control.</span>
                    </h1>

                    <p class="gm-hero__sub">
                        Running a fitness business shouldn't mean juggling spreadsheets, chasing payments and managing endless paperwork.
                    </p>
                    <p class="gm-hero__sub">
                        GYMIT brings your entire gym operation into one powerful platform &mdash; from member management and attendance to payments, trainers, CRM and automated communication. Everything you need to run a smarter, more organised and more profitable fitness business.
                    </p>

                    <div class="gm-hero__manifesto">
                        RUN YOUR GYM. GROW YOUR BUSINESS. <span>ONE PLATFORM. TOTAL CONTROL.</span>
                    </div>

                    <div class="gm-btn-group gm-hero__ctas">
                        <a href="{{ route('register') }}" class="gm-btn gm-btn--primary gm-btn--lg">
                            Get Started Today
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                        <button type="button" class="gm-btn gm-btn--secondary gm-btn--lg" data-open-demo>
                            Book a Free Demo
                        </button>
                    </div>

                    <p class="gm-hero__trust">
                        Built for independent gyms, fitness studios, personal training centres and growing gym chains.
                    </p>

                    <div class="gm-hero__pillars">
                        <span class="gm-pill gm-pill--accent">Gym Management</span>
                        <span class="gm-pill">Business Automation</span>
                        <span class="gm-pill">Multi-Outlet Management</span>
                    </div>
                </div>

                {{-- Hero Visual Composition: Central Dashboard + Floating Widgets --}}
                <div class="gm-hero-stage">
                    <div class="gm-hero-stage__glow" aria-hidden="true"></div>

                    <div class="gm-browser-frame">
                        <div class="gm-browser-bar">
                            <div class="gm-browser-dots"><span></span><span></span><span></span></div>
                            <div class="gm-browser-url">app.gymit.os / command-centre</div>
                            <div class="gm-browser-badge">Operating System Live</div>
                        </div>

                        <div class="gm-dash-shell">
                            <aside class="gm-dash-sidebar" aria-label="Dashboard preview navigation">
                                <div class="gm-dash-brand">
                                    <span class="gm-dash-brand-dot">G</span>
                                    <span>GYMIT OS</span>
                                </div>
                                <div class="gm-dash-nav-item is-active"><span>Dashboard</span><span class="gm-dash-nav-count">HQ</span></div>
                                <div class="gm-dash-nav-item"><span>Members</span><span class="gm-dash-nav-count">1,042</span></div>
                                <div class="gm-dash-nav-item"><span>Memberships</span><span class="gm-dash-nav-count">4</span></div>
                                <div class="gm-dash-nav-item"><span>Attendance</span><span class="gm-dash-nav-count">148</span></div>
                                <div class="gm-dash-nav-item"><span>Payments &amp; Dues</span><span class="gm-dash-nav-count">7</span></div>
                                <div class="gm-dash-nav-item"><span>Sales CRM</span><span class="gm-dash-nav-count">19</span></div>
                                <div class="gm-dash-nav-item"><span>Automation</span><span class="gm-dash-nav-count">On</span></div>
                                <div class="gm-dash-nav-item"><span>Multi-Outlet</span><span class="gm-dash-nav-count">3</span></div>
                            </aside>

                            <div class="gm-dash-main">
                                <div class="gm-dash-header">
                                    <div>
                                        <div class="gm-dash-title">Organisation Overview &mdash; All Outlets</div>
                                        <div class="gm-dash-subtitle">Real-time membership, attendance, revenue &amp; renewal telemetry</div>
                                    </div>
                                    <span class="gm-badge-pill gm-badge-pill--green">3 Outlets Synced</span>
                                </div>

                                <div class="gm-dash-kpis">
                                    <div class="gm-kpi-card">
                                        <div class="gm-kpi-label">Active Members</div>
                                        <div class="gm-kpi-val">1,042</div>
                                        <div class="gm-kpi-delta">+14.2% this month</div>
                                    </div>
                                    <div class="gm-kpi-card">
                                        <div class="gm-kpi-label">Today's Check-Ins</div>
                                        <div class="gm-kpi-val">148</div>
                                        <div class="gm-kpi-delta">42 on floor now</div>
                                    </div>
                                    <div class="gm-kpi-card">
                                        <div class="gm-kpi-label">Renewal Rate</div>
                                        <div class="gm-kpi-val">89.4%</div>
                                        <div class="gm-kpi-delta">+6.1% automated</div>
                                    </div>
                                    <div class="gm-kpi-card">
                                        <div class="gm-kpi-label">Upcoming Renewals</div>
                                        <div class="gm-kpi-val">18</div>
                                        <div class="gm-kpi-delta gm-kpi-delta--warn">Reminders queued</div>
                                    </div>
                                </div>

                                <div class="gm-dash-grid">
                                    <div class="gm-dash-panel">
                                        <div class="gm-dash-panel__head">
                                            <span>Revenue Analytics</span>
                                            <span class="gm-dash-panel__meta">+24.8% YoY</span>
                                        </div>
                                        <div class="gm-bar-chart" aria-label="Monthly revenue growth bars">
                                            <div class="gm-bar-col"><div class="gm-bar-fill" style="height: 44%;"></div><span class="gm-bar-lbl">JUL</span></div>
                                            <div class="gm-bar-col"><div class="gm-bar-fill" style="height: 56%;"></div><span class="gm-bar-lbl">AUG</span></div>
                                            <div class="gm-bar-col"><div class="gm-bar-fill" style="height: 62%;"></div><span class="gm-bar-lbl">SEP</span></div>
                                            <div class="gm-bar-col"><div class="gm-bar-fill" style="height: 74%;"></div><span class="gm-bar-lbl">OCT</span></div>
                                            <div class="gm-bar-col"><div class="gm-bar-fill" style="height: 83%;"></div><span class="gm-bar-lbl">NOV</span></div>
                                            <div class="gm-bar-col"><div class="gm-bar-fill is-peak" style="height: 98%;"></div><span class="gm-bar-lbl">DEC</span></div>
                                        </div>
                                    </div>

                                    <div class="gm-dash-panel">
                                        <div class="gm-dash-panel__head">
                                            <span>Upcoming Renewals</span>
                                            <span class="gm-dash-panel__meta">Next 7 Days</span>
                                        </div>
                                        <div class="gm-mini-list">
                                            <div class="gm-mini-row">
                                                <div class="gm-mini-row__left">
                                                    <div class="gm-avatar">NK</div>
                                                    <div>
                                                        <div class="gm-mini-name">Neha Kapoor</div>
                                                        <div class="gm-mini-sub">Quarterly &middot; 2d left</div>
                                                    </div>
                                                </div>
                                                <span class="gm-badge-pill gm-badge-pill--amber">WhatsApp Sent</span>
                                            </div>
                                            <div class="gm-mini-row">
                                                <div class="gm-mini-row__left">
                                                    <div class="gm-avatar">RK</div>
                                                    <div>
                                                        <div class="gm-mini-name">Rohan Kulkarni</div>
                                                        <div class="gm-mini-sub">Annual Pro &middot; 4d left</div>
                                                    </div>
                                                </div>
                                                <span class="gm-badge-pill gm-badge-pill--green">Ready</span>
                                            </div>
                                            <div class="gm-mini-row">
                                                <div class="gm-mini-row__left">
                                                    <div class="gm-avatar">AL</div>
                                                    <div>
                                                        <div class="gm-mini-name">Ananya Lin</div>
                                                        <div class="gm-mini-sub">PT Bundle &middot; 6d left</div>
                                                    </div>
                                                </div>
                                                <span class="gm-badge-pill gm-badge-pill--blue">Email Sent</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Floating Widgets --}}
                    <div class="gm-float-stack">
                        <div class="gm-float-widget gm-float-widget--attendance">
                            <div class="gm-float-title">
                                <span>Live Attendance</span>
                                <span class="gm-pulse-dot"></span>
                            </div>
                            <div class="gm-mini-row" style="margin-bottom: 7px;">
                                <span class="gm-mini-name">Aarav R.</span>
                                <span class="gm-badge-pill gm-badge-pill--green">06:42 AM</span>
                            </div>
                            <div class="gm-mini-row">
                                <span class="gm-mini-name">Maya S.</span>
                                <span class="gm-badge-pill gm-badge-pill--green">06:45 AM</span>
                            </div>
                        </div>

                        <div class="gm-float-widget gm-float-widget--member">
                            <div class="gm-float-title">
                                <span>Member Profile Card</span>
                                <span style="color:var(--accent);">Active</span>
                            </div>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <div class="gm-avatar" style="width:36px; height:36px;">AR</div>
                                <div>
                                    <div class="gm-mini-name">Aarav Rao</div>
                                    <div class="gm-mini-sub">Annual Strength &middot; 14d Streak</div>
                                </div>
                            </div>
                        </div>

                        <div class="gm-float-widget gm-float-widget--revenue">
                            <div class="gm-float-title">
                                <span>Collection Velocity</span>
                                <span style="color:var(--accent);">94.2%</span>
                            </div>
                            <div style="font-family:var(--font-display); font-weight:700; font-size:1.1rem;">Automated Billing</div>
                            <div class="gm-ui-progress"><span style="width: 94%;"></span></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =====================================================================
             03. TRUST / VALUE PROPOSITION
             ===================================================================== --}}
        <section class="gm-section gm-section--alt" id="why-gymit">
            <div class="gm-container">
                <div class="gm-section-header gm-section-header--center gm-reveal">
                    <div class="gm-eyebrow">02 / WHY GYMIT</div>
                    <h2 class="gm-h2">More Than Gym Software.<br>Your Entire Business, Connected.</h2>
                    <p class="gm-lead">
                        Your gym runs on multiple moving parts. GYMIT brings them together so your team can work efficiently and your business can operate with greater visibility.
                    </p>
                </div>

                {{-- Three Core Outcomes --}}
                <div class="gm-outcomes-grid gm-reveal">
                    <div class="gm-outcome-card">
                        <div class="gm-outcome-tag">Outcome 01 &middot; Operate</div>
                        <h3>Manage your gym</h3>
                        <p>Members, memberships, attendance, payments and staff &mdash; organised in one command centre.</p>
                    </div>
                    <div class="gm-outcome-card">
                        <div class="gm-outcome-tag">Outcome 02 &middot; Convert</div>
                        <h3>Grow your gym</h3>
                        <p>Enquiries, CRM, WhatsApp, email and workflow automation working around the clock.</p>
                    </div>
                    <div class="gm-outcome-card">
                        <div class="gm-outcome-tag">Outcome 03 &middot; Expand</div>
                        <h3>Scale your business</h3>
                        <p>Multiple outlets, centralised management, business analytics and a branded member experience.</p>
                    </div>
                </div>

                {{-- 4 Numbered Value Pillars --}}
                <div class="gm-value-grid gm-reveal">
                    <div class="gm-value-card">
                        <span class="gm-value-num">01</span>
                        <h3 class="gm-h3">One Central Dashboard</h3>
                        <p>See what's happening across your gym without switching between multiple tools.</p>
                    </div>
                    <div class="gm-value-card">
                        <span class="gm-value-num">02</span>
                        <h3 class="gm-h3">Less Manual Work</h3>
                        <p>Automate reminders, follow-ups, notifications and repetitive administrative tasks.</p>
                    </div>
                    <div class="gm-value-card">
                        <span class="gm-value-num">03</span>
                        <h3 class="gm-h3">Better Member Experience</h3>
                        <p>Keep members informed, engaged and connected with your gym.</p>
                    </div>
                    <div class="gm-value-card">
                        <span class="gm-value-num">04</span>
                        <h3 class="gm-h3">Built to Scale</h3>
                        <p>Manage multiple outlets and teams from one organisation workspace.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- =====================================================================
             04. MAIN PLATFORM OVERVIEW
             ===================================================================== --}}
        <section class="gm-section" id="features">
            <div class="gm-container">
                <div class="gm-section-header gm-section-header--center gm-reveal">
                    <div class="gm-eyebrow">03 / THE PLATFORM</div>
                    <h2 class="gm-h2">Every Part of Your Gym. Working Together.</h2>
                    <p class="gm-lead">
                        From the first enquiry to membership renewal, GYMIT connects your entire member journey and daily operations. <strong>One platform. Six essential business areas.</strong>
                    </p>
                </div>

                <div class="gm-platform-grid gm-reveal">
                    <a href="#member-management" class="gm-platform-card">
                        <div class="gm-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </div>
                        <h3 class="gm-h3">Member Management</h3>
                        <p>Organise member profiles, membership details, history and activities.</p>
                        <span class="gm-card-link">Explore module &rarr;</span>
                    </a>

                    <a href="#memberships" class="gm-platform-card">
                        <div class="gm-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        </div>
                        <h3 class="gm-h3">Membership Management</h3>
                        <p>Create plans, manage renewals, freezes and expiry dates.</p>
                        <span class="gm-card-link">Explore module &rarr;</span>
                    </a>

                    <a href="#attendance" class="gm-platform-card">
                        <div class="gm-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        </div>
                        <h3 class="gm-h3">Attendance Management</h3>
                        <p>Track daily check-ins and monitor member visits.</p>
                        <span class="gm-card-link">Explore module &rarr;</span>
                    </a>

                    <a href="#finance" class="gm-platform-card">
                        <div class="gm-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        </div>
                        <h3 class="gm-h3">Payments &amp; Finance</h3>
                        <p>Track payments, invoices, expenses and outstanding balances.</p>
                        <span class="gm-card-link">Explore module &rarr;</span>
                    </a>

                    <a href="#crm" class="gm-platform-card">
                        <div class="gm-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                        </div>
                        <h3 class="gm-h3">CRM &amp; Lead Management</h3>
                        <p>Capture enquiries, assign leads and manage follow-ups.</p>
                        <span class="gm-card-link">Explore module &rarr;</span>
                    </a>

                    <a href="#team" class="gm-platform-card">
                        <div class="gm-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        </div>
                        <h3 class="gm-h3">Staff &amp; Trainer Management</h3>
                        <p>Organise staff, trainer assignments and team responsibilities.</p>
                        <span class="gm-card-link">Explore module &rarr;</span>
                    </a>
                </div>
            </div>
        </section>

        {{-- =====================================================================
             05–12. CORE OPERATIONAL & FITNESS MODULES
             ===================================================================== --}}
        @include('landing.sections-core')

        {{-- =====================================================================
             13–21. AUTOMATION, MEMBER PORTAL, SCALE, BI, BRANDING & SECURITY
             ===================================================================== --}}
        @include('landing.sections-growth-scale')

        {{-- =====================================================================
             22. WHO IS GYMIT FOR? (BUILT FOR FITNESS BUSINESSES)
             ===================================================================== --}}
        <section class="gm-section gm-section--alt" id="solutions">
            <div class="gm-container">
                <div class="gm-section-header gm-section-header--center gm-reveal">
                    <div class="gm-eyebrow">21 / BUILT FOR FITNESS BUSINESSES</div>
                    <h2 class="gm-h2">Whatever Your Fitness Business Looks Like, GYMIT Fits In.</h2>
                    <p class="gm-lead">Designed to adapt to how you run your floor, schedule your coaches and grow your community.</p>
                </div>

                <div class="gm-audience-grid gm-reveal">
                    {{-- 1. Independent Gyms (Cinematic Photo) --}}
                    <div class="gm-audience-card">
                        <img src="{{ asset('assets/images/landing/gym-independent.jpg') }}" alt="Modern independent strength gym interior" loading="lazy">
                        <div class="gm-audience-card__overlay">
                            <span class="gm-pill gm-pill--accent" style="margin-bottom: 12px;">Single-Location Strength &amp; Fitness</span>
                            <h3>Independent Gyms</h3>
                            <p>Manage members, payments, attendance and daily activities in one place.</p>
                        </div>
                    </div>

                    {{-- 2. Fitness Studios (Dark Architectural Studio Visual) --}}
                    <div class="gm-audience-card" style="background: radial-gradient(circle at 80% 20%, rgba(57,230,0,0.16), transparent 55%), linear-gradient(145deg, #191F2B 0%, #10131B 100%);">
                        <div style="position:absolute; top:24px; left:24px; right:24px; z-index:1; display:grid; grid-template-columns:repeat(3,1fr); gap:10px; opacity:0.9;">
                            <div class="gm-ui-tile" style="background:rgba(16,19,27,0.82);">
                                <div class="gm-ui-tile__label">HIIT 07:00</div>
                                <div class="gm-ui-tile__val gm-accent-text">18/20</div>
                            </div>
                            <div class="gm-ui-tile" style="background:rgba(16,19,27,0.82);">
                                <div class="gm-ui-tile__label">Pilates 09:30</div>
                                <div class="gm-ui-tile__val">14/14</div>
                            </div>
                            <div class="gm-ui-tile" style="background:rgba(16,19,27,0.82);">
                                <div class="gm-ui-tile__label">Boxing 18:00</div>
                                <div class="gm-ui-tile__val gm-accent-text">22/24</div>
                            </div>
                        </div>
                        <div class="gm-audience-card__overlay">
                            <span class="gm-pill" style="margin-bottom: 12px;">Class-Driven &amp; Boutique</span>
                            <h3>Fitness Studios</h3>
                            <p>Organise class schedules, bookings, trainers and memberships.</p>
                        </div>
                    </div>

                    {{-- 3. Gym Chains (Multi-Outlet Telemetry Visual) --}}
                    <div class="gm-audience-card" style="background: radial-gradient(circle at 20% 20%, rgba(56,189,248,0.14), transparent 55%), radial-gradient(circle at 85% 30%, rgba(57,230,0,0.14), transparent 55%), linear-gradient(145deg, #191F2B 0%, #10131B 100%);">
                        <div style="position:absolute; top:24px; left:24px; right:24px; z-index:1; display:flex; flex-direction:column; gap:9px;">
                            <div class="gm-mini-row" style="background:rgba(16,19,27,0.86);">
                                <span class="gm-mini-name">Outlet 01 &middot; Flagship</span>
                                <span class="gm-badge-pill gm-badge-pill--green">482 Members</span>
                            </div>
                            <div class="gm-mini-row" style="background:rgba(16,19,27,0.86);">
                                <span class="gm-mini-name">Outlet 02 &middot; Westside</span>
                                <span class="gm-badge-pill gm-badge-pill--blue">346 Members</span>
                            </div>
                            <div class="gm-mini-row" style="background:rgba(16,19,27,0.86);">
                                <span class="gm-mini-name">Outlet 03 &middot; Northpark</span>
                                <span class="gm-badge-pill gm-badge-pill--green">214 Members</span>
                            </div>
                        </div>
                        <div class="gm-audience-card__overlay">
                            <span class="gm-pill" style="margin-bottom: 12px;">Multi-Branch Operations</span>
                            <h3>Gym Chains</h3>
                            <p>Oversee multiple locations with centralised business control.</p>
                        </div>
                    </div>

                    {{-- 4. Personal Training Centres (Cinematic Photo) --}}
                    <div class="gm-audience-card">
                        <img src="{{ asset('assets/images/landing/gym-cta-bg.jpg') }}" alt="Personal training performance space" loading="lazy" style="object-position: right center;">
                        <div class="gm-audience-card__overlay">
                            <span class="gm-pill gm-pill--accent" style="margin-bottom: 12px;">1-on-1 Coaching &amp; Performance</span>
                            <h3>Personal Training Centres</h3>
                            <p>Manage clients, training sessions, plans and progress.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =====================================================================
             23. HOW GYMIT WORKS (4 STEPS)
             ===================================================================== --}}
        <section class="gm-section" id="how-it-works">
            <div class="gm-container">
                <div class="gm-section-header gm-section-header--center gm-reveal">
                    <div class="gm-eyebrow">22 / GET STARTED</div>
                    <h2 class="gm-h2">Get Your Gym Organised in Four Simple Steps.</h2>
                </div>

                <div class="gm-steps-grid gm-reveal">
                    <div class="gm-step-card">
                        <div class="gm-step-num">01</div>
                        <h3 class="gm-h3">Create Your Organisation</h3>
                        <p>Register your gym and set up your business workspace.</p>
                    </div>
                    <div class="gm-step-card">
                        <div class="gm-step-num">02</div>
                        <h3 class="gm-h3">Configure Your Gym</h3>
                        <p>Add your outlets, membership plans, staff and business details.</p>
                    </div>
                    <div class="gm-step-card">
                        <div class="gm-step-num">03</div>
                        <h3 class="gm-h3">Bring Your Members In</h3>
                        <p>Add existing members, capture new enquiries and organise your records.</p>
                    </div>
                    <div class="gm-step-card">
                        <div class="gm-step-num">04</div>
                        <h3 class="gm-h3">Manage and Grow</h3>
                        <p>Track your operations, automate communication and monitor business performance.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- =====================================================================
             24. PRICING SECTION (DYNAMIC FROM GYMIT SUBSCRIPTION SYSTEM)
             ===================================================================== --}}
        @if (($settings['pricing_feature'] ?? 'on') === 'on')
            <section class="gm-section gm-section--alt" id="pricing">
                <div class="gm-container">
                    <div class="gm-section-header gm-section-header--center gm-reveal">
                        <div class="gm-eyebrow">23 / SIMPLE PRICING</div>
                        <h2 class="gm-h2">Choose the Plan That Grows With Your Gym.</h2>
                        <p class="gm-lead">
                            Everything you need to manage your fitness business, with plans designed around your operational requirements.
                        </p>
                    </div>

                    @if (!empty($subscriptions) && $subscriptions->count() > 0)
                        <div class="gm-pricing-grid gm-reveal">
                            @foreach ($subscriptions as $subIndex => $subscription)
                                @php
                                    $isFeatured = $subscriptions->count() >= 3 ? ($subIndex === 1) : ($subIndex === 0);
                                    $userLimitLabel = (int) $subscription->user_limit === 0 ? 'Unlimited' : number_format((int) $subscription->user_limit);
                                    $trainerLimitLabel = (int) $subscription->trainer_limit === 0 ? 'Unlimited' : number_format((int) $subscription->trainer_limit);
                                    $traineeLimitLabel = (int) $subscription->trainee_limit === 0 ? 'Unlimited' : number_format((int) $subscription->trainee_limit);
                                    $hasCoupons = method_exists($subscription, 'couponCheck') ? $subscription->couponCheck() > 0 : false;
                                @endphp
                                <div class="gm-price-card {{ $isFeatured ? 'gm-price-card--featured' : '' }}">
                                    @if ($isFeatured)
                                        <span class="gm-price-tag">Recommended</span>
                                    @endif
                                    <h3 class="gm-price-name">{{ $subscription->title }}</h3>
                                    <p class="gm-price-desc">Configured GYMIT subscription tier &middot; {{ $subscription->interval }} billing</p>

                                    <div class="gm-price-amount">
                                        <span class="gm-price-currency">{{ $currencySymbol }}</span>
                                        <span class="gm-price-value">{{ rtrim(rtrim(number_format((float) $subscription->package_amount, 2), '0'), '.') }}</span>
                                        <span class="gm-price-interval">/ {{ $subscription->interval }}</span>
                                    </div>

                                    <ul class="gm-price-features">
                                        <li>
                                            <span class="gm-check-icon"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>
                                            <span><strong>{{ $userLimitLabel }}</strong> Staff / User Limit</span>
                                        </li>
                                        <li>
                                            <span class="gm-check-icon"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>
                                            <span><strong>{{ $trainerLimitLabel }}</strong> Coach / Trainer Limit</span>
                                        </li>
                                        <li>
                                            <span class="gm-check-icon"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>
                                            <span><strong>{{ $traineeLimitLabel }}</strong> Member Limit</span>
                                        </li>
                                        <li class="{{ $subscription->enabled_logged_history ? '' : 'is-disabled' }}">
                                            <span class="gm-check-icon"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>
                                            <span>{{ $subscription->enabled_logged_history ? 'Activity & Login History Included' : 'Login History Not Included' }}</span>
                                        </li>
                                        <li class="{{ $hasCoupons ? '' : 'is-disabled' }}">
                                            <span class="gm-check-icon"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>
                                            <span>{{ $hasCoupons ? 'Promotional Coupons Eligible' : 'Standard Rate Plan' }}</span>
                                        </li>
                                    </ul>

                                    <a href="{{ route('register') }}" class="gm-btn {{ $isFeatured ? 'gm-btn--primary' : 'gm-btn--secondary' }}" style="width: 100%;">
                                        Get Started
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        {{-- No hardcoded placeholder prices: render tier structure synced to subscription system --}}
                        <div class="gm-pricing-grid gm-reveal">
                            @foreach ($tierBlueprints as $tier)
                                <div class="gm-price-card {{ $tier['featured'] ? 'gm-price-card--featured' : '' }}">
                                    @if ($tier['featured'])
                                        <span class="gm-price-tag">Most Popular</span>
                                    @endif
                                    <h3 class="gm-price-name">{{ $tier['name'] }}</h3>
                                    <p class="gm-price-desc">{{ $tier['audience'] }}</p>

                                    <div class="gm-price-amount">
                                        <span class="gm-price-interval" style="font-size: 0.92rem; color: var(--text-secondary);">Plan limits &amp; billing configured in GYMIT</span>
                                    </div>

                                    <ul class="gm-price-features">
                                        @foreach ($tier['highlights'] as $item)
                                            <li>
                                                <span class="gm-check-icon"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>
                                                <span>{{ $item }}</span>
                                            </li>
                                        @endforeach
                                    </ul>

                                    <button type="button" class="gm-btn {{ $tier['featured'] ? 'gm-btn--primary' : 'gm-btn--secondary' }}" style="width: 100%;" data-open-demo>
                                        Explore Pricing
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <p class="gm-pricing-note">
                        Plan limits, billing cycles and optional add-ons are pulled live from your GYMIT subscription configuration.
                        <a href="{{ route('register') }}" style="color: var(--accent); font-weight: 600; margin-left: 6px;">Create your workspace &rarr;</a>
                    </p>
                </div>
            </section>
        @endif

        {{-- =====================================================================
             25. FAQ SECTION
             ===================================================================== --}}
        <section class="gm-section" id="resources">
            <div class="gm-container">
                <div class="gm-section-header gm-section-header--center gm-reveal">
                    <div class="gm-eyebrow">24 / FREQUENTLY ASKED QUESTIONS</div>
                    <h2 class="gm-h2">Answers Before You Launch.</h2>
                    <p class="gm-lead">Everything fitness owners ask before moving their operations to GYMIT.</p>
                </div>

                <div class="gm-faq-list gm-reveal" id="faqs">
                    @foreach ($gymitFaqs as $faqIndex => $faqItem)
                        <div class="gm-faq-item {{ $faqIndex === 0 ? 'is-open' : '' }}">
                            <button type="button" class="gm-faq-trigger" aria-expanded="{{ $faqIndex === 0 ? 'true' : 'false' }}">
                                <span>{{ $faqItem['q'] }}</span>
                                <span class="gm-faq-icon" aria-hidden="true">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                </span>
                            </button>
                            <div class="gm-faq-panel">{{ $faqItem['a'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- =====================================================================
             26. FINAL CTA
             ===================================================================== --}}
        <section class="gm-section gm-section--compact" id="contact">
            <div class="gm-container">
                <div class="gm-cta-banner gm-reveal">
                    <img src="{{ asset('assets/images/landing/gym-cta-bg.jpg') }}" alt="" class="gm-cta-banner__bg" aria-hidden="true">
                    <div class="gm-cta-banner__scrim" aria-hidden="true"></div>
                    <div class="gm-cta-banner__inner">
                        <div class="gm-eyebrow" style="justify-content: center;">25 / START YOUR JOURNEY</div>
                        <h2 class="gm-h2">Stop Managing Everything Separately.<br>Start Running Your Gym Smarter.</h2>
                        <p class="gm-lead" style="color: var(--text-secondary);">
                            Bring your members, memberships, payments, staff and communication together with GYMIT. Your gym deserves a smarter way to operate.
                        </p>
                        <div class="gm-btn-group" style="justify-content: center; margin-top: 28px;">
                            <a href="{{ route('register') }}" class="gm-btn gm-btn--primary gm-btn--lg">Get Started</a>
                            <button type="button" class="gm-btn gm-btn--secondary gm-btn--lg" data-open-demo>Book a Demo</button>
                            <a href="https://wa.me/919843199556?text=Hi%20GYMIT%2C%20I%20would%20like%20a%20demo%20of%20GYMIT%20OS" target="_blank" rel="noopener noreferrer" class="gm-btn gm-btn--whatsapp gm-btn--lg">
                                Chat on WhatsApp
                            </a>
                        </div>
                        <div class="gm-contact-strip">
                            <a href="tel:+919843199556" class="gm-contact-chip">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                <span>Call: +91 98431 99556</span>
                            </a>
                            <a href="https://wa.me/919843199556?text=Hi%20GYMIT%2C%20I%20would%20like%20to%20know%20more%20about%20GYMIT%20OS" target="_blank" rel="noopener noreferrer" class="gm-contact-chip gm-contact-chip--wa">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                <span>WhatsApp: +91 98431 99556</span>
                            </a>
                        </div>
                        <div class="gm-cta-banner__tagline">
                            GYMIT &mdash; The operating system for modern fitness businesses.
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- =====================================================================
         27. FOOTER
         ===================================================================== --}}
    <footer class="gm-footer">
        <div class="gm-container">
            <div class="gm-footer__grid">
                <div>
                    <a href="#home" class="gm-logo">
                        <span class="gm-logo__mark" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 12h4l2.5-6 3 12 2.5-6H20"/>
                            </svg>
                        </span>
                        <span>GYMIT</span>
                    </a>
                    <p class="gm-footer__desc">
                        The complete gym management platform built to simplify operations, connect members and help fitness businesses grow.
                    </p>
                    <div class="gm-footer__tagline">Run smarter. Grow stronger. Go further.</div>
                    <div class="gm-footer__contact">
                        <a href="tel:+919843199556">Call: +91 98431 99556</a>
                        <a href="https://wa.me/919843199556?text=Hi%20GYMIT%2C%20I%20would%20like%20to%20know%20more%20about%20GYMIT%20OS" target="_blank" rel="noopener noreferrer">WhatsApp: +91 98431 99556</a>
                    </div>
                </div>

                <div class="gm-footer__col">
                    <h5>Platform</h5>
                    <ul>
                        <li><a href="#home">Dashboard</a></li>
                        <li><a href="#member-management">Member Management</a></li>
                        <li><a href="#memberships">Membership Management</a></li>
                        <li><a href="#attendance">Attendance</a></li>
                        <li><a href="#finance">Payments</a></li>
                        <li><a href="#crm">CRM</a></li>
                        <li><a href="#workflows">Automation</a></li>
                        <li><a href="#member-portal">Member Portal</a></li>
                    </ul>
                </div>

                <div class="gm-footer__col">
                    <h5>Solutions</h5>
                    <ul>
                        <li><a href="#solutions">Fitness Gyms</a></li>
                        <li><a href="#solutions">Fitness Studios</a></li>
                        <li><a href="#solutions">Personal Training Centres</a></li>
                        <li><a href="#multi-outlet">Multi-Outlet Gyms</a></li>
                    </ul>
                </div>

                <div class="gm-footer__col">
                    <h5>Company</h5>
                    <ul>
                        <li><a href="#why-gymit">About GYMIT</a></li>
                        <li><a href="#contact">Contact</a></li>
                        <li><a href="#" data-open-demo>Book a Demo</a></li>
                        <li><a href="#pricing">Pricing</a></li>
                    </ul>
                </div>

                <div class="gm-footer__col">
                    <h5>Legal</h5>
                    <ul>
                        <li><a href="{{ $legalLinks['privacy policy'] ?? '#security' }}">Privacy Policy</a></li>
                        <li><a href="{{ $legalLinks['terms & conditions'] ?? ($legalLinks['terms and conditions'] ?? '#security') }}">Terms &amp; Conditions</a></li>
                        <li><a href="{{ $legalLinks['cookie policy'] ?? '#security' }}">Cookie Policy</a></li>
                        <li><a href="{{ $legalLinks['data protection'] ?? '#security' }}">Data Protection</a></li>
                    </ul>
                </div>
            </div>

            <div class="gm-footer__bottom">
                <div>
                    &copy; {{ date('Y') }} GYMIT. All rights reserved. &middot;
                    A product of <a href="https://www.grekam.in" target="_blank" rel="noopener noreferrer" class="gm-grekam-link">Grekam</a>
                </div>
                <div>
                    Feature and integration availability (including WhatsApp Cloud API, payment gateways, custom domains and optional device check-in) depends on active subscription tier and workspace configuration.
                </div>
            </div>
        </div>
    </footer>

    {{-- Floating WhatsApp Quick Contact Button --}}
    <a href="https://wa.me/919843199556?text=Hi%20GYMIT%2C%20I%20would%20like%20to%20know%20more%20about%20GYMIT%20OS"
       target="_blank"
       rel="noopener noreferrer"
       class="gm-wa-fab"
       aria-label="Chat with GYMIT on WhatsApp (+91 98431 99556)">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
        </svg>
        <span>WhatsApp</span>
    </a>

    {{-- =====================================================================
         INTERACTIVE BOOK A FREE DEMO MODAL
         ===================================================================== --}}
    <div class="gm-modal-backdrop" id="gmDemoModal" role="dialog" aria-modal="true" aria-labelledby="gmDemoModalTitle">
        <div class="gm-modal">
            <div class="gm-modal__head">
                <div>
                    <div class="gm-eyebrow" style="margin-bottom: 6px;">BOOK A FREE DEMO</div>
                    <h3 class="gm-h3" id="gmDemoModalTitle" style="font-size: 1.35rem; margin: 0;">See GYMIT Run Your Gym</h3>
                </div>
                <button type="button" class="gm-modal__close" data-close-demo aria-label="Close modal">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <form id="gmDemoForm"
                  class="gm-modal__form"
                  data-grekam-api="https://garage.grekam.in/api/public/demo-lead"
                  data-tenant-id="ws_default_admin"
                  data-workspace-id="cmuwlv81q0001l5cnzek4kzme">
                <div class="gm-modal__body">
                    <p class="gm-lead gm-modal__intro">Walk through members, memberships, billing, WhatsApp automation and multi-outlet control tailored to your fitness business.</p>
                    <div class="gm-form-row">
                        <div class="gm-form-group">
                            <label for="gmDemoName">Your Name <span style="color:#F06464;">*</span></label>
                            <input type="text" id="gmDemoName" name="name" class="gm-input" placeholder="e.g. Arjun Mehta" autocomplete="name" required>
                        </div>
                        <div class="gm-form-group">
                            <label for="gmDemoGym">Gym / Studio Name <span style="color:#F06464;">*</span></label>
                            <input type="text" id="gmDemoGym" name="company" class="gm-input" placeholder="e.g. Ironhouse Fitness" autocomplete="organization" required>
                        </div>
                    </div>
                    <div class="gm-form-row">
                        <div class="gm-form-group">
                            <label for="gmDemoPhone">WhatsApp / Phone <span style="color:#F06464;">*</span></label>
                            <input type="tel" id="gmDemoPhone" name="phone" class="gm-input" placeholder="+91 98431 99556" autocomplete="tel" required>
                        </div>
                        <div class="gm-form-group">
                            <label for="gmDemoEmail">Work Email <span style="color:#F06464;">*</span></label>
                            <input type="email" id="gmDemoEmail" name="email" class="gm-input" placeholder="you@yourgym.com" autocomplete="email" required>
                        </div>
                    </div>
                    <div class="gm-form-group">
                        <label for="gmDemoOutlets">Number of Outlets</label>
                        <select id="gmDemoOutlets" name="outlets" class="gm-input">
                            <option value="1">1 Outlet (Independent Gym / Studio)</option>
                            <option value="2-5">2 &ndash; 5 Outlets</option>
                            <option value="6+">6+ Outlets (Gym Chain / Enterprise)</option>
                        </select>
                    </div>
                    <div class="gm-form-group" style="margin-bottom: 4px;">
                        <label for="gmDemoNotes">Requirements / Notes (Optional)</label>
                        <input type="text" id="gmDemoNotes" name="notes" class="gm-input" placeholder="e.g. WhatsApp automation, member migration">
                    </div>
                </div>
                <div class="gm-modal__footer">
                    <div id="gmDemoError" style="display:none; padding:10px 12px; margin-bottom:10px; border-radius:8px; background:rgba(240,100,100,0.14); border:1px solid rgba(240,100,100,0.35); color:#FCA5A5; font-size:0.84rem;" role="alert"></div>
                    <button type="submit" id="gmDemoSubmitBtn" class="gm-btn gm-btn--primary gm-modal__submit">Request Free Demo</button>
                </div>
            </form>

            <div class="gm-modal-success" id="gmDemoSuccess">
                <div class="gm-icon-box" style="margin: 0 auto 14px; width: 52px; height: 52px;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                </div>
                <h4 class="gm-h3">Demo Request Received</h4>
                <p class="gm-lead" style="font-size: 0.92rem;">Thanks for your interest in GYMIT. Your enquiry has been sent to our onboarding team and we will reach out shortly.</p>
                <div class="gm-btn-group" style="justify-content: center; margin-top: 18px;">
                    <a href="{{ route('register') }}" class="gm-btn gm-btn--primary gm-btn--sm">Create Workspace Now</a>
                    <button type="button" class="gm-btn gm-btn--secondary gm-btn--sm" data-close-demo>Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://garage.grekam.in/api/public/embed/packages.js" data-tenant-id="ws_default_admin" data-workspace-id="cmuwlv81q0001l5cnzek4kzme" defer></script>
    <script src="{{ asset('assets/js/gymit-landing.js') }}?v={{ @filemtime(public_path('assets/js/gymit-landing.js')) }}"></script>
</body>
</html>
