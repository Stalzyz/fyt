@php
    $settings = settings();
    $paymentSettings = subscriptionPaymentSettings();
    $currencySymbol = $paymentSettings['CURRENCY_SYMBOL'] ?? '$';
    \App::setLocale('english');

    $appName = !empty($settings['app_name']) ? $settings['app_name'] : 'Bengrid';
    $seoTitle = !empty($settings['meta_seo_title'])
        ? $settings['meta_seo_title']
        : 'Bengrid – Gym Management Software & App in India';
    $seoDesc = !empty($settings['meta_seo_description'])
        ? $settings['meta_seo_description']
        : 'Manage gym members, memberships, payments, attendance, enquiries and renewals with Bengrid Gym Management Software. Simplify your gym operations with one-time payment options.';
    $seoKeywords = !empty($settings['meta_seo_keyword'])
        ? $settings['meta_seo_keyword']
        : 'gym management software India, gym management app, gym membership management software, gym billing software, gym attendance management system, gym software with one-time payment, Bengrid';

    $gymitFaqs = [
        [
            'q' => 'What is Bengrid?',
            'a' => 'Bengrid is a gym management platform that helps fitness businesses manage members, memberships, attendance, payments, staff, enquiries and communication from one centralised system.',
        ],
        [
            'q' => 'Can I manage multiple gym branches?',
            'a' => 'Yes. Bengrid is designed to support multiple outlets under one organisation, with centralised management and outlet-level access controls.',
        ],
        [
            'q' => 'Can I manage membership renewals?',
            'a' => 'Yes. You can manage membership plans, activation, expiry, renewal, freezes and membership history.',
        ],
        [
            'q' => 'Does Bengrid support WhatsApp automation?',
            'a' => 'Bengrid is designed to integrate with WhatsApp Cloud API to support approved template messaging and automated member communication. Availability depends on account configuration and Meta requirements.',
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
            'a' => "Bengrid uses a multi-tenant architecture designed to isolate each organisation's business data and access.",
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
    <meta name="author" content="Bengrid">
    <title>{{ $seoTitle }}</title>
    <meta name="title" content="{{ $seoTitle }}">
    <meta name="keywords" content="{{ $seoKeywords }}">
    <meta name="description" content="{{ $seoDesc }}">

    @php
        $ogImage = gymOgImageUrl();
        $canonicalUrl = url()->current();
    @endphp
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:site_name" content="Bengrid">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:secure_url" content="{{ $ogImage }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1024">
    <meta property="og:image:height" content="546">
    <meta property="og:image:alt" content="Bengrid — Gym Management System (One-Time Payment)">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ $canonicalUrl }}">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDesc }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    @php
        $orgSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => 'Bengrid by Grekam Tech',
            'url' => url('/'),
            'logo' => asset('assets/images/brand/bengrid-logo.png'),
            'email' => 'admin@grekam.in',
            'telephone' => '+91-98431-99556',
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => 'Coimbatore',
                'addressRegion' => 'Tamil Nadu',
                'addressCountry' => 'IN',
            ],
            'parentOrganization' => [
                '@type' => 'Organization',
                'name' => 'Grekam Tech',
                'url' => 'https://www.grekam.in',
            ],
        ];
        $webSiteSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'Bengrid',
            'url' => url('/'),
            'description' => $seoDesc,
        ];
        $softwareSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'SoftwareApplication',
            'name' => 'Bengrid Gym Management Software',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web, Android, iOS',
            'url' => url('/'),
            'image' => $ogImage,
            'description' => $seoDesc,
            'publisher' => ['@type' => 'Organization', 'name' => 'Grekam Tech', 'url' => 'https://www.grekam.in'],
        ];
        $faqSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => [
                '@type' => 'Question',
                'name' => $f['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
            ], $gymitFaqs),
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <script type="application/ld+json">{!! json_encode($webSiteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <script type="application/ld+json">{!! json_encode($softwareSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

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
            <a href="#home" class="gm-logo" aria-label="Bengrid Home">
                <img src="{{ asset('assets/images/brand/bengrid-logo.png') }}?v={{ @filemtime(public_path('assets/images/brand/bengrid-logo.png')) }}" alt="Bengrid" class="gm-logo__img" />
            </a>

            <nav aria-label="Primary navigation">
                <ul class="gm-nav__links">
                    <li><a href="#home">Home</a></li>
                    <li><a href="#features">Features</a></li>
                    <li><a href="#solutions">Solutions</a></li>
                    <li><a href="#integrations">Integrations</a></li>
                    <li><a href="#pricing">Pricing</a></li>
                    <li><a href="{{ route('review.studio.index') }}">Review Studio</a></li>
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
            <a href="{{ route('review.studio.index') }}">Review Studio</a>
            <a href="#resources">Resources</a>
            <a href="#contact">Contact</a>
        </div>
        <div class="gm-mobile-menu__actions">
            <a href="{{ route('login') }}" class="gm-btn gm-btn--secondary">Login</a>
            <a href="{{ route('register') }}" class="gm-btn gm-btn--primary">Get Started</a>
            <a href="https://wa.me/919843199556?text=Hi%20Bengrid%2C%20I%20would%20like%20to%20know%20more%20about%20Bengrid" target="_blank" rel="noopener noreferrer" class="gm-btn gm-btn--whatsapp">
                WhatsApp: +91 98431 99556
            </a>
        </div>
    </div>

    <main>
        {{-- =====================================================================
             01. HERO — OPTION 2: KINETIC CURTAIN REVEAL FULL-BLEED SLIDESHOW
             ===================================================================== --}}
        <section class="gm-curtain-hero" id="gmCurtainHero">
            <span id="home" style="position:absolute;top:0;left:0;" aria-hidden="true"></span>
            <div class="gm-curtain-stage">
                <div class="gm-curtain-slide"
                     data-img="{{ asset('assets/images/landing/hero-amber-gym.jpg') }}"
                     data-label="Operations & Command"
                     data-kicker="01 / BENGRID OPERATING SYSTEM"
                     data-title="Your Gym.<br><span class='gm-accent-text'>In Complete Control.</span>"
                     data-sub="Members, memberships, QR attendance, billing and WhatsApp automation—built into one focused workspace.">
                    <img src="{{ asset('assets/images/landing/hero-amber-gym.jpg') }}" alt="Modern dark architectural gym interior with warm amber lighting">
                </div>

                <div class="gm-curtain-slide"
                     data-img="{{ asset('assets/images/landing/hero-deadlift.jpg') }}"
                     data-label="Training & Member Portal"
                     data-kicker="02 / MEMBER & COACH EXPERIENCE"
                     data-title="Built for the Floor.<br><span class='gm-accent-text'>Not Spreadsheets.</span>"
                     data-sub="Dedicated Member and Coach portals for workouts, diet plans, class bookings and attendance history.">
                    <img src="{{ asset('assets/images/landing/hero-deadlift.jpg') }}" alt="Athlete preparing for barbell deadlift in moody gym spotlight" loading="lazy">
                </div>

                <div class="gm-curtain-slide"
                     data-img="{{ asset('assets/images/landing/hero-mezzanine.jpg') }}"
                     data-label="Multi-Outlet Scale"
                     data-kicker="03 / MULTI-OUTLET ARCHITECTURE"
                     data-title="One Platform.<br><span class='gm-accent-text'>Every Branch Synced.</span>"
                     data-sub="Run a single studio or a multi-city chain with role-based permissions, live revenue tracking and executive PDF invoices.">
                    <img src="{{ asset('assets/images/landing/hero-mezzanine.jpg') }}" alt="Two-level modern fitness facility with steel mezzanine" loading="lazy">
                </div>

                <div class="gm-curtain-slide"
                     data-img="{{ asset('assets/images/landing/hero-dumbbell.jpg') }}"
                     data-label="Renewal Automation"
                     data-kicker="04 / AUTOMATED RETENTION"
                     data-title="Renewals on<br><span class='gm-accent-text'>Autopilot.</span>"
                     data-sub="Trigger WhatsApp and branded email reminders before memberships expire—so revenue never slips through the cracks.">
                    <img src="{{ asset('assets/images/landing/hero-dumbbell.jpg') }}" alt="Chalk-dusted iron dumbbell on dramatic dark background" loading="lazy">
                </div>

                <div class="gm-curtain-scrim" aria-hidden="true"></div>
            </div>

            <div class="gm-curtain-content">
                    <div class="gm-container">
                        <div class="gm-curtain-grid">
                            <div>
                                <div class="gm-curtain-mask">
                                    <div class="gm-curtain-kicker" id="gmHeroSlideKicker">01 / BENGRID OPERATING SYSTEM</div>
                                </div>
                                <div class="gm-curtain-mask">
                                    <h1 class="gm-curtain-title" id="gmHeroSlideTitle">Your Gym.<br><span class="gm-accent-text">In Complete Control.</span></h1>
                                </div>
                                <div class="gm-curtain-mask">
                                    <p class="gm-curtain-sub" id="gmHeroSlideSub">Members, memberships, QR attendance, billing and WhatsApp automation—built into one focused workspace.</p>
                                </div>

                                <div class="gm-btn-group gm-hero__ctas" style="justify-content: flex-start;">
                                    <a href="{{ route('register') }}" class="gm-btn gm-btn--primary gm-btn--lg">
                                        Get Started
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                                    </a>
                                    <button type="button" class="gm-btn gm-btn--secondary gm-btn--lg" data-open-demo>
                                        Book a Free Demo
                                    </button>
                                </div>

                                <div class="gm-curtain-dots" aria-label="Slide selector">
                                    <button type="button" class="gm-curtain-dot is-active" aria-label="Slide 1"></button>
                                    <button type="button" class="gm-curtain-dot" aria-label="Slide 2"></button>
                                    <button type="button" class="gm-curtain-dot" aria-label="Slide 3"></button>
                                    <button type="button" class="gm-curtain-dot" aria-label="Slide 4"></button>
                                </div>
                            </div>

                            <div class="gm-curtain-rail">
                                <button type="button" class="gm-curtain-next-card" id="gmHeroNextPreview" aria-label="Next slide">
                                    <img id="gmHeroNextThumb" src="{{ asset('assets/images/landing/hero-deadlift.jpg') }}" alt="Next slide">
                                    <div class="gm-curtain-next-meta">
                                        <div class="gm-curtain-next-eyebrow">Next Up &rarr;</div>
                                        <div class="gm-curtain-next-label" id="gmHeroNextLabel">Training &amp; Member Portal</div>
                                    </div>
                                </button>

                                <div class="gm-curtain-controls">
                                    <div class="gm-curtain-counter">
                                        <strong id="gmHeroIndex">01</strong> <span>/ 04</span>
                                    </div>
                                    <div class="gm-curtain-arrows">
                                        <button type="button" class="gm-curtain-arrow" id="gmHeroPrev" aria-label="Previous slide">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="15 18 9 12 15 6"/></svg>
                                        </button>
                                        <button type="button" class="gm-curtain-arrow" id="gmHeroNext" aria-label="Next slide">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="9 18 15 12 9 6"/></svg>
                                        </button>
                                    </div>
                                </div>

                                <div class="gm-curtain-progress">
                                    <div class="gm-curtain-progress__fill" id="gmHeroProgressFill"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
        </section>

        {{-- =====================================================================
             02. EDITORIAL VISUAL BENTO (3 PILLARS — VISUAL FIRST, ZERO FLUFF)
             ===================================================================== --}}
        <section class="gm-section" id="why-gymit">
            <div class="gm-container">
                <div class="gm-section-header gm-reveal" id="features">
                    <div class="gm-eyebrow">01 / ONE PLATFORM</div>
                    <h2 class="gm-h2">Everything Your Gym Runs On.</h2>
                    <p class="gm-lead">Less admin. Faster check-ins. Higher renewals.</p>
                </div>

                <div class="gm-editorial-bento gm-reveal">
                    <div class="gm-photo-card" id="attendance">
                        <img src="{{ asset('assets/images/landing/ai-reception-checkin.jpg') }}" alt="Luxury gym reception with QR check-in tablet" loading="lazy">
                        <div class="gm-photo-card__scrim" aria-hidden="true"></div>
                        <div class="gm-photo-card__body">
                            <div class="gm-photo-card__num">01 &middot; Front Desk</div>
                            <h3>Members &amp; QR Attendance</h3>
                            <p>Instant check-ins, CSV bulk import, and live membership validity tracking.</p>
                        </div>
                    </div>

                    <div class="gm-photo-card" id="team">
                        <img src="{{ asset('assets/images/landing/ai-coaching-session.jpg') }}" alt="Personal trainer coaching client in architectural studio" loading="lazy">
                        <div class="gm-photo-card__scrim" aria-hidden="true"></div>
                        <div class="gm-photo-card__body">
                            <div class="gm-photo-card__num">02 &middot; Training Studio</div>
                            <h3>Coaches, Workouts &amp; Diet</h3>
                            <p>Assign trainers, build workout &amp; nutrition schedules, and log body metrics.</p>
                        </div>
                    </div>

                    <div class="gm-photo-card" id="multi-outlet">
                        <img src="{{ asset('assets/images/landing/editorial-monochrome-gym.jpg') }}" alt="Modern architectural multi-outlet gym floor" loading="lazy">
                        <div class="gm-photo-card__scrim" aria-hidden="true"></div>
                        <div class="gm-photo-card__body">
                            <div class="gm-photo-card__num">03 &middot; Scale</div>
                            <h3>Multi-Outlet &amp; Billing</h3>
                            <p>Oversee every branch, invoice, payment receipt and expense from one dashboard.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =====================================================================
             03. VISUAL CHAPTER A — BILLING, CRM & AUTOMATION
             ===================================================================== --}}
        <section class="gm-section gm-section--alt" id="workflows">
            <div class="gm-container">
                <div class="gm-visual-chapter gm-reveal">
                    <div class="gm-visual-chapter__frame">
                        <img src="{{ asset('assets/images/landing/editorial-power-rack.jpg') }}" alt="Matte black power rack and barbells" loading="lazy">
                        <div class="gm-visual-chapter__badge">
                            <strong>89.4%</strong>
                            <span>Automated Renewal Retention</span>
                        </div>
                    </div>

                    <div id="finance">
                        <div class="gm-eyebrow">02 / REVENUE &amp; AUTOMATION</div>
                        <h2 class="gm-h2">Automate Renewals.<br>Collect Faster.</h2>
                        <p class="gm-lead">Turn enquiries into paid members and trigger WhatsApp &amp; email workflows automatically.</p>

                        <div class="gm-compact-features" id="crm">
                            <div class="gm-compact-row">
                                <span class="gm-compact-row__dot">01</span>
                                <div>
                                    <h4>Executive PDF Invoices &amp; Dues</h4>
                                    <p>Generate branded print-ready invoices, record partial payments and track expenses.</p>
                                </div>
                            </div>
                            <div class="gm-compact-row">
                                <span class="gm-compact-row__dot">02</span>
                                <div>
                                    <h4>Visual Workflow Studio</h4>
                                    <p>Trigger automated actions on member registration, plan expiry or payment received.</p>
                                </div>
                            </div>
                            <div class="gm-compact-row">
                                <span class="gm-compact-row__dot">03</span>
                                <div>
                                    <h4>WhatsApp Cloud API &amp; Email Templates</h4>
                                    <p>Send onboarding welcomes, validity warnings and seasonal offers with dynamic variables.</p>
                                </div>
                            </div>
                            <div class="gm-compact-row">
                                <span class="gm-compact-row__dot">04</span>
                                <div>
                                    <h4>Enquiry CRM &amp; 1-Click Conversion</h4>
                                    <p>Capture leads, schedule follow-ups and convert prospects straight into active members.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
        </section>

        {{-- =====================================================================
             04. VISUAL CHAPTER B — MEMBER & COACH PORTAL
             ===================================================================== --}}
        <section class="gm-section" id="member-portal">
            <div class="gm-container">
                <div class="gm-visual-chapter gm-reveal">
                    <div id="member-management">
                        <div class="gm-eyebrow">03 / EXPERIENCE</div>
                        <h2 class="gm-h2">A Branded Portal<br>Members Actually Use.</h2>
                        <p class="gm-lead">Give members and coaches clean self-service access under your own gym logo and domain.</p>

                        <div class="gm-compact-features" id="memberships">
                            <div class="gm-compact-row">
                                <span class="gm-compact-row__dot">01</span>
                                <div>
                                    <h4>Member Portal</h4>
                                    <p>View active plan validity, attendance streaks, classes, assigned coach and invoices.</p>
                                </div>
                            </div>
                            <div class="gm-compact-row">
                                <span class="gm-compact-row__dot">02</span>
                                <div>
                                    <h4>Dedicated Coach Workspace</h4>
                                    <p>Trainers see only their assigned members, schedules and training plans.</p>
                                </div>
                            </div>
                            <div class="gm-compact-row">
                                <span class="gm-compact-row__dot">03</span>
                                <div>
                                    <h4>White-Label Branding &amp; Security</h4>
                                    <p>Custom gym logo, favicon, role-based access control and isolated tenant workspaces.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="gm-visual-chapter__frame">
                        <img src="{{ asset('assets/images/landing/editorial-athlete-stretch.jpg') }}" alt="Athlete stretching in dramatic rim lighting" loading="lazy">
                        <div class="gm-visual-chapter__badge">
                            <strong>100% Branded</strong>
                            <span>Your Logo &middot; Your Members</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =====================================================================
             05. BUILT FOR EVERY FITNESS FORMAT (4 FULL-PHOTO CARDS)
             ===================================================================== --}}
        <section class="gm-section gm-section--alt" id="solutions">
            <div class="gm-container">
                <div class="gm-section-header gm-section-header--center gm-reveal">
                    <div class="gm-eyebrow">04 / BUILT FOR FITNESS</div>
                    <h2 class="gm-h2">Designed for Every Format.</h2>
                </div>

                <div class="gm-audience-grid gm-reveal">
                    <div class="gm-audience-card">
                        <img src="{{ asset('assets/images/landing/hero-mezzanine.jpg') }}" alt="Independent strength gym interior" loading="lazy">
                        <div class="gm-audience-card__overlay">
                            <span class="gm-pill gm-pill--accent" style="margin-bottom: 10px;">Strength &amp; Fitness</span>
                            <h3>Independent Gyms</h3>
                            <p>Members, renewals, QR attendance and billing in one place.</p>
                        </div>
                    </div>

                    <div class="gm-audience-card">
                        <img src="{{ asset('assets/images/landing/ai-studio-classes.jpg') }}" alt="Boutique group conditioning studio with warm amber lighting" loading="lazy">
                        <div class="gm-audience-card__overlay">
                            <span class="gm-pill gm-pill--accent" style="margin-bottom: 10px;">Class-Driven</span>
                            <h3>Boutique Studios</h3>
                            <p>Class schedules, trainer rosters and automated reminders.</p>
                        </div>
                    </div>

                    <div class="gm-audience-card">
                        <img src="{{ asset('assets/images/landing/ai-coaching-session.jpg') }}" alt="Personal training studio session" loading="lazy">
                        <div class="gm-audience-card__overlay">
                            <span class="gm-pill gm-pill--accent" style="margin-bottom: 10px;">1-on-1 Coaching</span>
                            <h3>Personal Training</h3>
                            <p>Custom workouts, diet plans, body metrics and client progress.</p>
                        </div>
                    </div>

                    <div class="gm-audience-card">
                        <img src="{{ asset('assets/images/landing/editorial-monochrome-gym.jpg') }}" alt="Multi-branch gym chain interior" loading="lazy">
                        <div class="gm-audience-card__overlay">
                            <span class="gm-pill gm-pill--accent" style="margin-bottom: 10px;">Multi-Branch</span>
                            <h3>Gym Chains</h3>
                            <p>Centralised control across outlets, teams and revenue.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =====================================================================
             23. HOW Bengrid WORKS (4 STEPS)
             ===================================================================== --}}
        <section class="gm-section" id="how-it-works">
            <div class="gm-container">
                <div class="gm-section-header gm-section-header--center gm-reveal">
                    <div class="gm-eyebrow">05 / GET STARTED</div>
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
             FREE PUBLIC TOOL: BENGRID REVIEW STUDIO (LEAD MAGNET)
             ===================================================================== --}}
        <section class="gm-section" id="review-studio">
            <div class="gm-container">
                <div class="gm-reveal" style="background:linear-gradient(135deg, rgba(247,172,43,0.12), rgba(26,28,32,0.96)); border:1px solid rgba(247,172,43,0.34); border-radius:24px; padding:36px 28px;">
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:28px; align-items:center;">
                        <div>
                            <div class="gm-eyebrow">FREE TOOL FOR GYM OWNERS · BENGRID REVIEW STUDIO</div>
                            <h2 class="gm-h2" style="margin-top:10px;">Make It Easier for Members to Share Their Experience.</h2>
                            <p class="gm-lead" style="margin-top:10px;">
                                A free AI-powered Google Review Generator for your gym. Members answer 3 quick questions, get natural English or Tamil review drafts to edit in their own words, and continue directly to Google.
                            </p>
                            <div style="display:flex; flex-wrap:wrap; gap:10px; margin-top:16px; font-size:13px; color:#c8cdd6;">
                                <span>&#10003; Shareable Gym Review Link &amp; QR</span>
                                <span>&#10003; English &amp; Tamil Support</span>
                                <span>&#10003; 100% Google Policy Compliant</span>
                            </div>
                        </div>
                        <div style="background:rgba(17,18,21,0.88); border:1px solid rgba(255,255,255,0.09); border-radius:18px; padding:22px;">
                            <div style="font-weight:700; font-size:16px; color:#fff; margin-bottom:4px;">Create Your Free Gym Review Page</div>
                            <div style="font-size:13px; color:#9aa0aa; margin-bottom:14px;">Try the AI generator live or get your reception QR code — no login required.</div>
                            <form method="GET" action="{{ route('review.studio.index') }}">
                                <div style="margin-bottom:10px;">
                                    <input type="text" name="gym" placeholder="Your Gym Name (e.g. IronPeak Fitness)" required
                                        style="width:100%; background:#1f2228; border:1px solid rgba(255,255,255,0.12); color:#fff; border-radius:10px; padding:11px 13px; font-size:14px;">
                                </div>
                                <div style="margin-bottom:12px;">
                                    <input type="url" name="google_review_url" placeholder="Google Review Link (https://g.page/r/...)" required
                                        style="width:100%; background:#1f2228; border:1px solid rgba(255,255,255,0.12); color:#fff; border-radius:10px; padding:11px 13px; font-size:14px;">
                                </div>
                                <button type="submit" class="gm-btn gm-btn--primary" style="width:100%; justify-content:center;">
                                    Try Free Review Studio &rarr;
                                </button>
                            </form>
                            <div style="text-align:center; font-size:11.5px; color:#8b919d; margin-top:10px;">
                                Powered by BENGRID &middot; Gym Management Software
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- =====================================================================
             24. PRICING SECTION (DYNAMIC FROM Bengrid SUBSCRIPTION SYSTEM)
             ===================================================================== --}}
        @if (($settings['pricing_feature'] ?? 'on') === 'on')
            <section class="gm-section gm-section--alt" id="pricing">
                <div class="gm-container">
                    <div class="gm-section-header gm-section-header--center gm-reveal">
                        <div class="gm-eyebrow">06 / SIMPLE PRICING</div>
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
                                    $multiGymOn = (bool) ($subscription->enabled_multi_gym ?? true);
                                    $outletLimitLabel = ! $multiGymOn ? '1 (Single Gym)' : ((int) ($subscription->outlet_limit ?? 0) === 0 ? 'Unlimited' : number_format((int) $subscription->outlet_limit));
                                    $bioOn = (bool) ($subscription->enabled_biometric ?? true);
                                    $bioLimitLabel = (int) ($subscription->biometric_device_limit ?? 0) === 0 ? 'Unlimited' : number_format((int) $subscription->biometric_device_limit);
                                    $landingFeatures = \App\Models\Subscription::featureCatalog();
                                @endphp
                                <div class="gm-price-card {{ $isFeatured ? 'gm-price-card--featured' : '' }}">
                                    @if ($isFeatured)
                                        <span class="gm-price-tag">Recommended</span>
                                    @endif
                                    <h3 class="gm-price-name">{{ $subscription->title }}</h3>
                                    <p class="gm-price-desc">
                                        {{ $subscription->interval }} billing
                                        @if ((int) ($subscription->trial_days ?? 0) > 0)
                                            &middot; {{ (int) $subscription->trial_days }}-Day Free Trial
                                        @endif
                                    </p>

                                    <div class="gm-price-amount">
                                        <span class="gm-price-currency">{{ $currencySymbol }}</span>
                                        <span class="gm-price-value">{{ rtrim(rtrim(number_format((float) $subscription->package_amount, 2), '0'), '.') }}</span>
                                        <span class="gm-price-interval">/ {{ $subscription->interval }}</span>
                                    </div>

                                    <ul class="gm-price-features">
                                        <li>
                                            <span class="gm-check-icon"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>
                                            <span><strong>{{ $traineeLimitLabel }}</strong> Members</span>
                                        </li>
                                        <li>
                                            <span class="gm-check-icon"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>
                                            <span><strong>{{ $trainerLimitLabel }}</strong> Coaches &middot; <strong>{{ $userLimitLabel }}</strong> Staff</span>
                                        </li>
                                        <li>
                                            <span class="gm-check-icon"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>
                                            <span><strong>{{ $outletLimitLabel }}</strong> Branches</span>
                                        </li>
                                        @if ($bioOn)
                                            <li>
                                                <span class="gm-check-icon"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></span>
                                                <span><strong>{{ $bioLimitLabel }}</strong> eSSL Biometric Doors</span>
                                            </li>
                                        @endif
                                        @foreach ($landingFeatures as $fKey => $fMeta)
                                            @php $isOn = (bool) ($subscription->{$fKey} ?? true); @endphp
                                            <li class="{{ $isOn ? '' : 'is-disabled' }}">
                                                <span class="gm-check-icon">
                                                    @if ($isOn)
                                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                                    @else
                                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                                    @endif
                                                </span>
                                                <span>{{ __($fMeta['label']) }}</span>
                                            </li>
                                        @endforeach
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
                                        <span class="gm-price-interval" style="font-size: 0.92rem; color: var(--text-secondary);">Plan limits &amp; billing configured in Bengrid</span>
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
                        Plan limits, billing cycles and optional add-ons are pulled live from your Bengrid subscription configuration.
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
                    <div class="gm-eyebrow">07 / FREQUENTLY ASKED QUESTIONS</div>
                    <h2 class="gm-h2">Answers Before You Launch.</h2>
                    <p class="gm-lead">Everything fitness owners ask before moving their operations to Bengrid.</p>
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
                    <img src="{{ asset('assets/images/landing/hero-amber-gym.jpg') }}" alt="" class="gm-cta-banner__bg" aria-hidden="true">
                    <div class="gm-cta-banner__scrim" aria-hidden="true"></div>
                    <div class="gm-cta-banner__inner">
                        <div class="gm-eyebrow" style="justify-content: center;">08 / START YOUR JOURNEY</div>
                        <h2 class="gm-h2">Stop Managing Everything Separately.<br>Start Running Your Gym Smarter.</h2>
                        <p class="gm-lead" style="color: var(--text-secondary);">
                            Bring your members, memberships, payments, staff and communication together with Bengrid. Your gym deserves a smarter way to operate.
                        </p>
                        <div class="gm-btn-group" style="justify-content: center; margin-top: 28px;">
                            <a href="{{ route('register') }}" class="gm-btn gm-btn--primary gm-btn--lg">Get Started</a>
                            <button type="button" class="gm-btn gm-btn--secondary gm-btn--lg" data-open-demo>Book a Demo</button>
                            <a href="https://wa.me/919843199556?text=Hi%20Bengrid%2C%20I%20would%20like%20a%20demo%20of%20Bengrid" target="_blank" rel="noopener noreferrer" class="gm-btn gm-btn--whatsapp gm-btn--lg">
                                Chat on WhatsApp
                            </a>
                        </div>
                        <div class="gm-contact-strip">
                            <a href="tel:+919843199556" class="gm-contact-chip">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                <span>Call: +91 98431 99556</span>
                            </a>
                            <a href="https://wa.me/919843199556?text=Hi%20Bengrid%2C%20I%20would%20like%20to%20know%20more%20about%20Bengrid" target="_blank" rel="noopener noreferrer" class="gm-contact-chip gm-contact-chip--wa">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                <span>WhatsApp: +91 98431 99556</span>
                            </a>
                        </div>
                        <div class="gm-cta-banner__tagline">
                            Bengrid &mdash; The operating system for modern fitness businesses.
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
                    <a href="#home" class="gm-logo" aria-label="Bengrid Home">
                        <img src="{{ asset('assets/images/brand/bengrid-logo.png') }}?v={{ @filemtime(public_path('assets/images/brand/bengrid-logo.png')) }}" alt="Bengrid" class="gm-logo__img" />
                    </a>
                    <p class="gm-footer__desc">
                        The complete gym management platform built to simplify operations, connect members and help fitness businesses grow.
                    </p>
                    <div class="gm-footer__tagline">Run smarter. Grow stronger. Go further.</div>
                    <div class="gm-footer__contact">
                        <a href="mailto:admin@grekam.in">Email: admin@grekam.in</a>
                        <a href="tel:+919843199556">Call: +91 98431 99556</a>
                        <a href="https://wa.me/919843199556?text=Hi%20Bengrid%2C%20I%20would%20like%20to%20know%20more%20about%20Bengrid" target="_blank" rel="noopener noreferrer">WhatsApp: +91 98431 99556</a>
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
                        <li><a href="{{ url('/gym-management-software') }}">Gym Management Software</a></li>
                        <li><a href="{{ url('/gym-membership-software') }}">Membership Software</a></li>
                        <li><a href="{{ url('/gym-billing-software') }}">Gym Billing Software</a></li>
                        <li><a href="{{ url('/gym-attendance-software') }}">QR Attendance System</a></li>
                        <li><a href="{{ url('/gym-management-app') }}">Gym Management App</a></li>
                        <li><a href="{{ url('/gym-software-tamil-nadu') }}">Tamil Nadu Gyms</a></li>
                        <li><a href="{{ url('/resources') }}">Guides &amp; Resources</a></li>
                    </ul>
                </div>

                <div class="gm-footer__col">
                    <h5>Company</h5>
                    <ul>
                        <li><a href="#why-gymit">About Bengrid</a></li>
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
                    &copy; {{ date('Y') }} Bengrid. All rights reserved. &middot;
                    A product of <a href="https://www.grekam.in" target="_blank" rel="noopener noreferrer" class="gm-grekam-link">Grekam</a>
                </div>
                <div>
                    Feature and integration availability (including WhatsApp Cloud API, payment gateways, custom domains and optional device check-in) depends on active subscription tier and workspace configuration.
                </div>
            </div>
        </div>
    </footer>

    {{-- Floating WhatsApp Quick Contact Button --}}
    <a href="https://wa.me/919843199556?text=Hi%20Bengrid%2C%20I%20would%20like%20to%20know%20more%20about%20Bengrid"
       target="_blank"
       rel="noopener noreferrer"
       class="gm-wa-fab"
       aria-label="Chat with Bengrid on WhatsApp (+91 98431 99556)">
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
                    <h3 class="gm-h3" id="gmDemoModalTitle" style="font-size: 1.35rem; margin: 0;">See Bengrid Run Your Gym</h3>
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
                <p class="gm-lead" style="font-size: 0.92rem;">Thanks for your interest in Bengrid. Your enquiry has been sent to our onboarding team and we will reach out shortly.</p>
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
