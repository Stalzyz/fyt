<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\Response;

class SeoPagesController extends Controller
{
    public static function landingPages(): array
    {
        return [
            'gym-management-software' => [
                'slug' => 'gym-management-software',
                'title' => 'Gym Management Software in India (One-Time Payment) | Bengrid',
                'meta_description' => 'Run your gym smarter with Bengrid Gym Management Software in India. Manage members, QR attendance, branded PDF billing, CRM leads and mobile app — with one-time payment options.',
                'keywords' => 'gym management software India, gym software with one-time payment, gym software without monthly subscription, fitness studio management software, Bengrid',
                'eyebrow' => 'All-in-One Gym Operating System',
                'h1' => 'Gym Management Software Built for Indian Gyms',
                'lead' => 'Replace paper registers, Excel sheets, and expensive monthly SaaS subscriptions. Bengrid unifies members, QR check-ins, PDF billing, CRM enquiries, and a dedicated mobile app in one fast workspace.',
                'quick_answer' => 'Bengrid is an all-in-one gym management software platform by Grekam Tech that helps Indian gyms manage member profiles, renewals, UPI/cash billing, QR attendance, workouts, and enquiries — available with one-time payment licensing.',
                'features' => [
                    ['title' => 'Member & Plan Lifecycle', 'desc' => 'Register members in seconds, assign monthly/quarterly/yearly plans, and track every expiry date automatically.'],
                    ['title' => 'Zero-Hardware QR Check-In', 'desc' => 'Place a printed reception QR poster at each outlet so members check in from their phone — synced live to your dashboard.'],
                    ['title' => 'Branded PDF Invoices', 'desc' => 'Generate clean invoices with your gym logo, record UPI/Cash/Card payments, and share receipts on WhatsApp.'],
                    ['title' => 'CRM Enquiries to Member', 'desc' => 'Capture walk-ins and Instagram/Google leads, schedule follow-ups, and convert prospects to paying members in one click.'],
                    ['title' => 'Owner, Coach & Member Workspaces', 'desc' => 'Every role gets a standalone, distraction-free interface across web and mobile app.'],
                    ['title' => 'Multi-Outlet & Custom Branding', 'desc' => 'Scale from 1 branch to 10+ locations with isolated tenant data, custom logo, and live brand color themes.'],
                ],
                'faqs' => [
                    ['q' => 'Does Bengrid require a recurring monthly subscription?', 'a' => 'Bengrid offers flexible plans including one-time payment licensing options so independent gym owners can avoid endless monthly software rent.'],
                    ['q' => 'Do I need biometric hardware for attendance?', 'a' => 'No. Bengrid includes built-in outlet QR posters and member QR codes so attendance works immediately using any smartphone.'],
                    ['q' => 'Can I run multiple gym branches in one account?', 'a' => 'Yes. Each outlet gets its own check-in QR poster, staff assignment, and live attendance tracking under one unified owner dashboard.'],
                ],
            ],
            'gym-membership-software' => [
                'slug' => 'gym-membership-software',
                'title' => 'Gym Membership Management Software & Auto Renewals | Bengrid',
                'meta_description' => 'Track gym memberships, expiry dates, renewals, freezes and automated 9 AM alerts with Bengrid Gym Membership Management Software.',
                'keywords' => 'gym membership management software, gym membership tracking app, gym renewal reminders, gym member database software India',
                'eyebrow' => 'Membership & Retention Engine',
                'h1' => 'Gym Membership Management Software That Protects Every Renewal',
                'lead' => 'Stop losing revenue to forgotten expiry dates. Bengrid automatically tracks active plans, alerts you and your members before expiry, and lets you renew and bill in one tap.',
                'quick_answer' => 'Gym membership management software automates plan enrollment, expiry calculations, daily renewal reminders, and 1-click plan extensions so gyms retain more members without manual spreadsheets.',
                'features' => [
                    ['title' => 'Flexible Plan Builder', 'desc' => 'Create Monthly, Quarterly, Half-Yearly, Yearly, or Personal Training plans with custom pricing and durations.'],
                    ['title' => 'Automated 9 AM Renewal Alerts', 'desc' => 'Daily automated alerts flag memberships expiring in 7 days, 3 days, and today so your desk acts early.'],
                    ['title' => '1-Tap Renew & Invoice', 'desc' => 'Extend any member’s plan and automatically generate a paid or partial invoice in a single workflow.'],
                    ['title' => 'CSV Bulk Roster Import', 'desc' => 'Migrating from Excel or another tool? Upload your existing member sheet and go live in minutes.'],
                ],
                'faqs' => [
                    ['q' => 'How does Bengrid reduce missed gym renewals?', 'a' => 'Bengrid checks expiry dates automatically every morning and sends timely renewal alerts to both the gym owner and the member before their plan lapses.'],
                    ['q' => 'Can I import my existing gym members from Excel?', 'a' => 'Yes. Bengrid includes a built-in CSV Member Import tool inside the Members Directory and Guided Setup Wizard.'],
                ],
            ],
            'gym-billing-software' => [
                'slug' => 'gym-billing-software',
                'title' => 'Gym Billing & Invoice Software (UPI, Cash & PDF Receipts) | Bengrid',
                'meta_description' => 'Create professional gym invoices in 10 seconds with Bengrid Gym Billing Software. Track UPI, Cash and Card payments, dues, expenses and branded PDF receipts.',
                'keywords' => 'gym billing software, gym fee management software India, gym invoice software PDF, fitness studio payment tracking',
                'eyebrow' => 'Billing, Dues & Expense Control',
                'h1' => 'Gym Billing Software for Fast Invoices & Zero Missed Dues',
                'lead' => 'Replace handwritten receipt books with clean, branded PDF invoices. Record full or partial payments via UPI, Cash, or Card, track pending balances, and monitor daily net revenue.',
                'quick_answer' => 'Bengrid Gym Billing Software generates branded PDF invoices in seconds, tracks full and partial UPI/Cash/Card payments, monitors pending balances, and logs gym operating expenses in one place.',
                'features' => [
                    ['title' => '10-Second Invoice Creation', 'desc' => 'Pick a member, select membership or PT line items, and issue a numbered invoice (#INV-0001) immediately.'],
                    ['title' => 'Full & Partial Payment Tracking', 'desc' => 'Accept installments via UPI, Cash, or Card while Bengrid automatically calculates Amount Paid and Balance Due.'],
                    ['title' => 'Clean Branded PDF Export', 'desc' => 'Print or download crisp A4 PDF invoices featuring your gym’s logo, contact details, and itemized breakdown.'],
                    ['title' => 'Expense & Profit Visibility', 'desc' => 'Log rent, electricity, trainer payouts, and equipment expenses alongside collections for real daily cashflow clarity.'],
                ],
                'faqs' => [
                    ['q' => 'Can I record partial fee payments and pending balances?', 'a' => 'Yes. You can log multiple payments against a single invoice and Bengrid automatically updates Paid, Partial, or Unpaid status and Balance Due.'],
                    ['q' => 'Does the invoice include my gym logo and currency?', 'a' => 'Yes. Invoices automatically display your uploaded gym logo, address, phone number, and selected currency (INR ₹, USD $, AED, or EUR €).'],
                ],
            ],
            'gym-attendance-software' => [
                'slug' => 'gym-attendance-software',
                'title' => 'Gym Attendance Software — eSSL Biometric Doors & QR Check-In | Bengrid',
                'meta_description' => 'Automate gym attendance and door lock/unlock with direct eSSL ADMS biometric integration (F22, MB160, SpeedFace, uFace) or contactless reception QR posters with daily streaks & live workout clock.',
                'keywords' => 'gym attendance management system, eSSL biometric gym software India, gym door access control ADMS, gym QR check-in software, gym attendance app',
                'eyebrow' => 'eSSL Biometric Doors & Reception QR',
                'h1' => 'Gym Attendance Software with eSSL Biometric Door Lock & Instant QR Check-In',
                'lead' => 'Connect eSSL biometric door locks directly over ADMS Cloud Push with zero reception PC, or print your branch Reception QR poster for instant member self check-in, daily streaks, and a live workout timer.',
                'quick_answer' => 'Bengrid supports both direct eSSL ADMS biometric door access control (auto-blocking expired members and auto-restoring on renewal without re-enrolling fingerprints) and zero-hardware reception QR check-in with daily streaks and live workout tracking.',
                'features' => [
                    ['title' => 'Direct eSSL Biometric Doors (ADMS)', 'desc' => 'Connect eSSL F22, MB160, SpeedFace, and uFace directly to Bengrid with zero PC. Offline-safe unlock, automatic expiry blocking (with grace days), and instant restore on renewal.'],
                    ['title' => 'Reception QR Posters & Daily Streaks', 'desc' => 'Members scan your branch QR poster to clock in and out, unlocking daily streak milestones, appreciation badges, and next-goal progress.'],
                    ['title' => 'Live Workout Companion Clock', 'desc' => 'Every QR check-in launches a live session clock with Rest Timer, Sets/Reps/Weight/Volume & PR tracking, Hydration counter, and WhatsApp workout summary sharing.'],
                    ['title' => 'Remote Door Unlock & Expired Alerts', 'desc' => 'Unlock gym doors remotely in one tap, sync coaches separately, override per-member access, and receive instant admin + WhatsApp alerts when expired members scan.'],
                ],
                'faqs' => [
                    ['q' => 'Which eSSL biometric devices work with Bengrid door lock/unlock?', 'a' => 'Any eSSL / ZKTeco access control device supporting ADMS Cloud Push — including F22, MB160, SpeedFace, and uFace — connects directly to bengrid.grekam.in with no reception PC or eTimeTrackLite license required.'],
                    ['q' => 'Does Bengrid automatically block expired members at the biometric door?', 'a' => 'Yes. Once a member’s plan expires past your configured grace days, Bengrid automatically revokes their door access group while keeping their fingerprint/face saved, and restores door unlock within seconds when they renew.'],
                    ['q' => 'How does QR gym attendance work without biometric hardware?', 'a' => 'Print your branch’s signed Bengrid Reception QR poster. Members scan it with their phone to clock in, see their daily streak and live workout timer, and tap Clock Out when leaving.'],
                ],
            ],
            'gym-management-app' => [
                'slug' => 'gym-management-app',
                'title' => 'Gym Management Mobile App for Owners, Coaches & Members | Bengrid',
                'meta_description' => 'Manage your gym from your phone with the Bengrid Gym Management App. Dedicated role experiences for Gym Owners, Coaches, and Members.',
                'keywords' => 'gym management app, gym owner app India, gym member tracking app, fitness trainer app',
                'eyebrow' => 'Mobile-First Gym Ecosystem',
                'h1' => 'One Gym Management App for Owners, Coaches & Members',
                'lead' => 'Run operations from anywhere. Bengrid delivers a fast, dark-mode mobile experience tailored to each role — so owners control revenue, coaches guide workouts, and members stay engaged.',
                'quick_answer' => 'The Bengrid Gym Management App connects gym owners, coaches, and members in one real-time platform — synced seamlessly with the web admin dashboard.',
                'features' => [
                    ['title' => 'Owner Command View', 'desc' => 'Monitor daily collections, add members, log enquiries, issue invoices, and send announcements from your phone.'],
                    ['title' => 'Coach Floor Toolkit', 'desc' => 'View assigned members, log check-ins, build workout plans, update diet schedules, and record BMI progress.'],
                    ['title' => 'Member Self-Service Portal', 'desc' => 'Members see their active plan, expiry countdown, workout routines, meal plans, attendance history, and invoices.'],
                    ['title' => 'Real-Time Notifications', 'desc' => 'Instant alerts for new check-ins, invoice payments, assigned workouts, and upcoming renewals.'],
                ],
                'faqs' => [
                    ['q' => 'Do members see admin menus or other members’ data?', 'a' => 'Never. Bengrid enforces strict standalone role workspaces so members only see their own workouts, visits, diet plan, and invoices.'],
                    ['q' => 'Does the mobile web dashboard also work on iPhone and Android?', 'a' => 'Yes. Bengrid’s responsive mobile web app includes a native-style bottom tab bar and quick-create actions on both iOS and Android browsers.'],
                ],
            ],
            'gym-software-tamil-nadu' => [
                'slug' => 'gym-software-tamil-nadu',
                'title' => 'Gym Management Software in Tamil Nadu — Coimbatore, Chennai & Madurai | Bengrid',
                'meta_description' => 'Local gym management software built in Coimbatore by Grekam Tech for fitness centres across Chennai, Madurai, Tiruppur, Salem and Trichy. One-time payment options available.',
                'keywords' => 'gym management software Coimbatore, gym software Chennai, gym software Tamil Nadu, gym software Madurai Tiruppur Salem Trichy',
                'eyebrow' => 'Built in Coimbatore for Tamil Nadu & India',
                'h1' => 'Gym Management Software for Gyms Across Tamil Nadu',
                'lead' => 'Engineered by Grekam Tech in Coimbatore and trusted by independent gyms and fitness studios across Coimbatore, Chennai, Madurai, Tiruppur, Salem, and Trichy.',
                'quick_answer' => 'Bengrid by Grekam Tech (Coimbatore) provides INR billing, UPI payment tracking, QR attendance, and WhatsApp-friendly workflows tailored for gyms across Tamil Nadu and India.',
                'features' => [
                    ['title' => 'Built for Indian INR & UPI Workflows', 'desc' => 'Native ₹ INR formatting, Razorpay UPI/card support, and clean WhatsApp-ready PDF receipts.'],
                    ['title' => 'Local Onboarding & WhatsApp Support', 'desc' => 'Direct onboarding assistance from our Coimbatore team (+91 98431 99556) to get your gym live in 60 seconds.'],
                    ['title' => 'Serving 6 Major Tamil Nadu Hubs', 'desc' => 'Ideal for gyms and studios in Coimbatore, Chennai, Madurai, Tiruppur, Salem, and Trichy — single or multi-branch.'],
                    ['title' => 'No Monthly SaaS Lock-In', 'desc' => 'Choose transparent one-time payment licensing designed for independent gym owners.'],
                ],
                'faqs' => [
                    ['q' => 'Where is Bengrid built and supported?', 'a' => 'Bengrid is engineered and supported by Grekam Tech in Coimbatore, Tamil Nadu, with remote onboarding across India.'],
                    ['q' => 'Can I book a live walkthrough before buying?', 'a' => 'Yes. Message us directly on WhatsApp at +91 98431 99556 or click Book Demo on bengrid.grekam.in for a 10-minute live walkthrough.'],
                ],
            ],
        ];
    }

    public static function guides(): array
    {
        return [
            'what-is-gym-management-software' => [
                'slug' => 'what-is-gym-management-software',
                'title' => 'What is Gym Management Software? Complete Guide for Gym Owners',
                'meta_description' => 'Learn what gym management software is, which core features matter most, and how digital systems replace manual registers for Indian gyms.',
                'category' => 'Gym Operations',
                'read_time' => '4 min read',
                'updated_at' => '2026-12-16',
                'quick_answer' => 'Gym management software is a unified digital platform that automates member enrollment, membership expiry tracking, fee billing, attendance check-ins, trainer schedules, and lead follow-ups from one dashboard.',
                'sections' => [
                    [
                        'heading' => 'Why manual registers cost gyms money every month',
                        'body' => 'Most independent gyms start with a notebook at reception and an Excel sheet for payments. Once membership crosses 50–80 active members, expiry dates get missed, unpaid balances slip through, and walk-in enquiries never receive a follow-up call. Losing just 3–5 renewals a month quickly costs far more than modern gym software.',
                    ],
                    [
                        'heading' => '6 essential features every gym software should include',
                        'bullets' => [
                            'Member directory with plan start/end dates and instant status filtering (Active, Expiring, Expired).',
                            'Automated renewal alerts sent before plans expire — not weeks after.',
                            'Fast invoicing with UPI/Cash/Card tracking and downloadable PDF receipts.',
                            'Digital attendance check-in (QR code or mobile) with live floor visibility.',
                            'Walk-in & social media lead pipeline with 1-click conversion to member.',
                            'Role-based access so owners, coaches, and members each see only what they need.',
                        ],
                    ],
                    [
                        'heading' => 'How Bengrid simplifies the switch in 60 seconds',
                        'body' => 'Bengrid includes a Guided Setup Wizard that sets up your gym profile, outlet QR poster, membership plans, and CSV member import in minutes — with one-time payment options so you own your workflow without recurring monthly SaaS stress.',
                    ],
                ],
                'faqs' => [
                    ['q' => 'Is gym management software worth it for a small gym under 100 members?', 'a' => 'Yes. Even recovering 2–3 missed renewals per month pays for the software while saving hours of manual admin every week.'],
                    ['q' => 'How long does it take to move from paper registers to Bengrid?', 'a' => 'Most gyms configure their profile, plans, and QR poster in under 10 minutes and import existing members via CSV.'],
                ],
            ],
            'how-to-manage-gym-membership-renewals' => [
                'slug' => 'how-to-manage-gym-membership-renewals',
                'title' => 'How to Manage Gym Membership Renewals & Reduce Churn',
                'meta_description' => 'Practical 4-step system for gym owners to track membership expiry dates, automate renewal reminders, and boost member retention.',
                'category' => 'Retention & Growth',
                'read_time' => '4 min read',
                'updated_at' => '2026-12-16',
                'quick_answer' => 'The most effective way to manage gym renewals is a 3-touch automated reminder schedule (7 days before expiry, 3 days before expiry, and on expiry day) combined with 1-tap invoice renewal.',
                'sections' => [
                    [
                        'heading' => 'The 7-3-0 renewal reminder rule',
                        'bullets' => [
                            '7 days before expiry: Friendly heads-up reminder so the member budgets for renewal.',
                            '3 days before expiry: Direct WhatsApp nudge with plan options (quarterly/yearly savings).',
                            'Expiry day (0 days): Front-desk alert during QR check-in so staff can renew on the spot.',
                        ],
                    ],
                    [
                        'heading' => 'Track attendance drops before members quit',
                        'body' => 'Members rarely quit overnight — they stop showing up 2–3 weeks before their plan ends. Reviewing digital attendance logs weekly lets coaches send a quick check-in message and bring inactive members back before renewal day.',
                    ],
                    [
                        'heading' => 'Automate the workflow with Bengrid',
                        'body' => 'Bengrid runs automated morning renewal checks every day at 9:00 AM, alerts both the gym owner and expiring members, and lets your desk extend any plan and issue a branded PDF receipt in one tap.',
                    ],
                ],
                'faqs' => [
                    ['q' => 'When should a gym send membership renewal reminders?', 'a' => 'Start 7 days before expiry, follow up at 3 days, and send a final reminder on the day of expiry.'],
                ],
            ],
            'manual-vs-digital-gym-management' => [
                'slug' => 'manual-vs-digital-gym-management',
                'title' => 'Manual Registers vs. Digital Gym Management Software (2026 Comparison)',
                'meta_description' => 'Side-by-side comparison of paper registers & Excel vs. digital gym management software for attendance, billing, renewals, and multi-branch control.',
                'category' => 'Comparison',
                'read_time' => '3 min read',
                'updated_at' => '2026-12-16',
                'quick_answer' => 'Digital gym management software eliminates manual expiry tracking errors, speeds up invoicing from 5 minutes to 10 seconds, enables contactless QR check-ins, and gives gym owners live revenue visibility from their phone.',
                'sections' => [
                    [
                        'heading' => 'Direct side-by-side comparison',
                        'comparison' => [
                            ['area' => 'Attendance Tracking', 'manual' => 'Paper register or costly biometric hardware', 'digital' => 'Instant reception QR poster — zero hardware'],
                            ['area' => 'Renewal Reminders', 'manual' => 'Manually flipping pages; frequent missed dues', 'digital' => 'Automated daily 9 AM expiry alerts'],
                            ['area' => 'Invoicing & Receipts', 'manual' => 'Handwritten carbon receipt books', 'digital' => '10-second branded PDF invoices + UPI tracking'],
                            ['area' => 'Walk-In Enquiries', 'manual' => 'Sticky notes; forgotten follow-ups', 'digital' => 'CRM pipeline with 1-click convert to member'],
                            ['area' => 'Member Experience', 'manual' => 'No self-service visibility', 'digital' => 'Dedicated Member Workspace for workouts, diet & bills'],
                        ],
                    ],
                    [
                        'heading' => 'The hidden cost of "free" spreadsheets',
                        'body' => 'Spreadsheets feel free until an expired member trains for 3 extra weeks unnoticed or a trainer leaves with client workout notes. Moving to a purpose-built gym OS like Bengrid locks down your data, standardises billing, and scales cleanly across branches.',
                    ],
                ],
                'faqs' => [
                    ['q' => 'Do I need technical skills to switch to digital gym management?', 'a' => 'No. Bengrid is designed for non-technical gym owners and front-desk staff with clean forms, mobile navigation, and guided setup.'],
                ],
            ],
            'best-gym-management-software-india' => [
                'slug' => 'best-gym-management-software-india',
                'title' => 'How to Choose the Best Gym Management Software in India (No Monthly Subscription Guide)',
                'meta_description' => 'What Indian gym owners should look for when choosing gym management software: INR/UPI billing, QR check-in, mobile app, and one-time payment pricing.',
                'category' => 'Buyer Guide',
                'read_time' => '4 min read',
                'updated_at' => '2026-12-16',
                'quick_answer' => 'The best gym management software in India combines INR & UPI billing, zero-hardware QR attendance, automated renewal alerts, role-based mobile access, and transparent pricing without heavy recurring monthly fees.',
                'sections' => [
                    [
                        'heading' => '5 criteria every Indian gym owner should evaluate',
                        'bullets' => [
                            'Pricing Model: Look for transparent one-time payment or lifetime options instead of per-member monthly fees that penalise your growth.',
                            'Indian Payment Readiness: Native ₹ INR support, UPI/Cash/Card recording, partial payment tracking, and clean PDF receipts.',
                            'No Mandatory Hardware Lock-In: QR check-in lets you start today without buying ₹15,000+ biometric terminals.',
                            'True Multi-Role Separation: Owners, Coaches, and Members should each have their own focused, secure workspace.',
                            'Local Support & Branding: Ability to apply your own gym logo and colors with responsive support.',
                        ],
                    ],
                    [
                        'heading' => 'Why independent gyms choose Bengrid',
                        'body' => 'Bengrid was built specifically around these five pillars by Grekam Tech in Coimbatore — combining an Apple-clean mobile experience, instant QR posters, branded PDF billing, and one-time payment options.',
                    ],
                ],
                'faqs' => [
                    ['q' => 'Is there gym management software in India without monthly subscription?', 'a' => 'Yes. Bengrid offers one-time payment licensing options designed for independent gyms and fitness studios across India.'],
                ],
            ],
        ];
    }

    public function featurePage(string $slug)
    {
        $pages = self::landingPages();
        abort_unless(isset($pages[$slug]), 404);

        $page = $pages[$slug];
        $relatedPages = collect($pages)->except($slug)->take(4)->values()->all();
        $guides = array_values(self::guides());

        return view('seo.feature', compact('page', 'relatedPages', 'guides'));
    }

    public function resourcesIndex()
    {
        $guides = array_values(self::guides());
        $featurePages = array_values(self::landingPages());

        return view('seo.resources', compact('guides', 'featurePages'));
    }

    public function guideShow(string $slug)
    {
        $guides = self::guides();
        abort_unless(isset($guides[$slug]), 404);

        $guide = $guides[$slug];
        $otherGuides = collect($guides)->except($slug)->values()->all();
        $featurePages = array_values(self::landingPages());

        return view('seo.guide', compact('guide', 'otherGuides', 'featurePages'));
    }

    public function sitemap(): Response
    {
        $base = rtrim(config('app.url') ?: url('/'), '/');
        $today = now()->toDateString();

        $urls = [
            ['loc' => $base . '/', 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => $base . '/resources', 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.8'],
        ];

        foreach (self::landingPages() as $p) {
            $urls[] = [
                'loc' => $base . '/' . $p['slug'],
                'lastmod' => $today,
                'changefreq' => 'weekly',
                'priority' => '0.9',
            ];
        }

        foreach (self::guides() as $g) {
            $urls[] = [
                'loc' => $base . '/resources/' . $g['slug'],
                'lastmod' => $g['updated_at'],
                'changefreq' => 'monthly',
                'priority' => '0.8',
            ];
        }

        try {
            $customPages = Page::where('enabled', 1)->get(['slug', 'updated_at']);
            foreach ($customPages as $cp) {
                if (! empty($cp->slug)) {
                    $urls[] = [
                        'loc' => $base . '/page/' . $cp->slug,
                        'lastmod' => optional($cp->updated_at)->toDateString() ?: $today,
                        'changefreq' => 'monthly',
                        'priority' => '0.5',
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Skip dynamic custom pages if DB is unavailable
        }

        $xml = view('seo.sitemap', compact('urls'))->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
