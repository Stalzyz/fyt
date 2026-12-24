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
            'essl-biometric-gym-door-software' => [
                'slug' => 'essl-biometric-gym-door-software',
                'title' => 'eSSL Biometric Door Access Control Software for Gyms (No PC Needed) | Bengrid',
                'meta_description' => 'Connect eSSL F22, MB160, SpeedFace, and uFace door locks directly to Bengrid over ADMS Cloud Push. Zero reception PC, offline-safe unlock, auto-block expired members, and instant restore on renewal.',
                'keywords' => 'eSSL biometric gym software India, eSSL F22 gym door integration, ADMS cloud push gym access control, auto block expired gym members biometric',
                'eyebrow' => 'Direct ADMS Cloud Push · Zero PC',
                'h1' => 'eSSL Biometric Door Lock & Unlock Software Built for Gyms',
                'lead' => 'Connect your eSSL F22, MB160, SpeedFace, or uFace directly to Bengrid over ADMS Cloud Push — no reception PC, no static IP, and no eTimeTrackLite license required.',
                'quick_answer' => 'Bengrid connects directly to eSSL ADMS biometric door locks so active members unlock the gym door instantly (even if Wi-Fi drops), expired members are auto-blocked past grace days while keeping fingerprints saved, and renewed members regain access within 10 seconds.',
                'features' => [
                    ['title' => 'Direct ADMS Cloud Push (No Local PC)', 'desc' => 'Point your eSSL device directly to bengrid.grekam.in and enter the Serial Number in Bengrid. Works across single or multi-branch gyms with zero bridge software.'],
                    ['title' => 'Auto-Block on Expiry & Instant Restore', 'desc' => 'Expired plans past your configured grace days automatically move to the blocked access group while preserving enrolled fingerprints/faces. Renewing restores access in ~10 seconds.'],
                    ['title' => 'Per-Member Override & Coach Sync', 'desc' => 'Set Auto, Force Allow (VIP), or Force Block per member right on their profile, and sync Coaches & Staff separately with no expiry lock.'],
                    ['title' => 'Remote Finger/Face Enrolment & Unlock', 'desc' => 'Trigger remote Fingerprint or Face enrolment while registering a new member, unlock the door remotely in one tap, and get instant admin + WhatsApp alerts on expired scans.'],
                ],
                'faqs' => [
                    ['q' => 'Which eSSL biometric models work with Bengrid?', 'a' => 'All eSSL / ZKTeco access-control models with ADMS Cloud Push — including eSSL F22, MB160, SpeedFace, and uFace — connect directly to Bengrid.'],
                    ['q' => 'Does the gym door still unlock if the internet goes down?', 'a' => 'Yes. Bengrid pushes active member permissions to the eSSL device locally so active members unlock the door instantaneously even during a Wi-Fi outage.'],
                    ['q' => 'Do members have to re-scan their fingerprint after renewing an expired plan?', 'a' => 'No. Bengrid’s default Disable Access Group mode blocks door access on expiry while keeping their fingerprint/face template stored on the device, so renewal restores entry automatically.'],
                ],
            ],
            'white-label-gym-management-app' => [
                'slug' => 'white-label-gym-management-app',
                'title' => 'White-Label Gym Management App — Your Brand, Your Domain, Your App | Bengrid',
                'meta_description' => 'Launch your gym’s own branded app on your custom domain with your logo, colors, and branded PDF invoices. Powered by Bengrid with zero extra app development cost.',
                'keywords' => 'white label gym management software India, custom branded gym app, gym software custom domain, gym app with own logo',
                'eyebrow' => 'Your Brand · Your Domain · Your App',
                'h1' => 'Turn Bengrid Into Your Gym’s Own Branded App & Portal',
                'lead' => 'Give your members a premium mobile and web experience carrying your gym’s name, logo, colors, custom domain, and branded invoices — without spending lakhs on custom app development.',
                'quick_answer' => 'Bengrid White-Label lets gym owners and fitness chains run a complete gym management platform under their own logo, color theme, branded portal URL or custom domain, and custom-branded PDF invoices in minutes.',
                'features' => [
                    ['title' => 'Your Logo & Brand Theme Everywhere', 'desc' => 'Upload your gym logo and select your brand color palette across the web dashboard, member portal, mobile app, and reception QR posters.'],
                    ['title' => 'Custom Domain & Branded Login Portal', 'desc' => 'Members sign in at your own branded portal URL (or custom domain like app.yourgym.com) with your gym’s identity front and center.'],
                    ['title' => '100% Gym-Branded PDF Invoices', 'desc' => 'Every fee receipt, membership invoice, and WhatsApp reminder carries your gym’s name, logo, phone, and address.'],
                    ['title' => 'Zero Extra Development Cost', 'desc' => 'Skip ₹3L–₹8L agency builds and months of maintenance. Go live under your own brand in under 5 minutes.'],
                ],
                'faqs' => [
                    ['q' => 'Can I use my own gym logo and domain with Bengrid?', 'a' => 'Yes. Bengrid supports custom logos, brand color palettes, custom branded login portals, and custom domain mapping for gym owners and multi-branch chains.'],
                    ['q' => 'Do I need developers to maintain my white-label gym app?', 'a' => 'No. Bengrid handles hosting, updates, security, and new feature releases automatically while your members see your gym’s brand.'],
                ],
            ],
            'gym-software-one-time-payment' => [
                'slug' => 'gym-software-one-time-payment',
                'title' => 'Gym Management Software with One-Time Payment (No Monthly Subscription) | Bengrid',
                'meta_description' => 'Stop paying recurring monthly SaaS fees every year. Bengrid offers transparent one-time payment / lifetime gym management software options for independent gyms in India, plus a free 7-day trial.',
                'keywords' => 'gym management software one time payment India, gym software without monthly subscription, lifetime gym software India, affordable gym software',
                'eyebrow' => 'No Forced Monthly Lock-In',
                'h1' => 'Gym Management Software with One-Time Payment Options',
                'lead' => 'Why rent your gym software forever? Bengrid gives independent gym owners transparent one-time payment licensing alongside flexible plans — plus a free 7-day trial to test everything first.',
                'quick_answer' => 'Bengrid is one of India’s few full-featured gym management platforms offering transparent one-time payment licensing options — covering members, billing, WhatsApp reminders, reception QR streaks, eSSL biometric doors, and multi-branch management without forced monthly SaaS fees.',
                'features' => [
                    ['title' => 'Save ₹50,000+ Over 3 Years', 'desc' => 'Typical ₹2,000–₹4,000/month gym subscriptions cost ₹72,000–₹1,44,000 over 3 years. A one-time license keeps your operating cost predictable.'],
                    ['title' => 'Zero Per-Member Growth Penalties', 'desc' => 'Grow from 50 members to 1,000+ without being forced into punitive per-member monthly billing tiers.'],
                    ['title' => 'Free 7-Day Trial Included', 'desc' => 'Test every feature — billing, QR check-in, daily streaks, biometric doors, and mobile workspaces — risk-free for 7 days before committing.'],
                    ['title' => 'Bring Your Own APIs (Zero Markup)', 'desc' => 'Connect your own Razorpay, SMTP, or Meta WhatsApp Cloud API credentials directly with zero middleman markup.'],
                ],
                'faqs' => [
                    ['q' => 'Is Bengrid really available without a monthly subscription?', 'a' => 'Yes. Bengrid offers one-time payment licensing options in addition to quarterly and yearly plans, so gym owners can choose the model that fits their cash flow.'],
                    ['q' => 'Can I try Bengrid before paying?', 'a' => 'Yes. You can start with a free 7-day trial at bengrid.grekam.in with full onboarding support.'],
                ],
            ],
            'pricing' => [
                'slug' => 'pricing',
                'title' => 'Bengrid Pricing — ₹3,499 Quarterly, ₹9,999 Yearly & ₹24,999 Lifetime | India',
                'meta_description' => 'Transparent Bengrid gym management software pricing in India: Free 7-day trial, ₹3,499 Quarterly, ₹9,999 Yearly, or ₹24,999 One-Time Lifetime license with eSSL biometric doors & white-label options.',
                'keywords' => 'Bengrid pricing, gym management software price India, lifetime gym software cost, ₹24999 gym software',
                'eyebrow' => 'Transparent INR Pricing · Free 7-Day Trial',
                'h1' => 'Simple, Transparent Pricing — Quarterly, Yearly or One-Time Lifetime',
                'lead' => 'Start free for 7 days with zero card required. Choose ₹3,499 / Quarter, ₹9,999 / Year, or pay ₹24,999 once for a Lifetime license — no forced monthly subscription.',
                'quick_answer' => 'Bengrid pricing in India starts with a Free 7-Day Trial, followed by ₹3,499 / Quarterly, ₹9,999 / Yearly, or ₹24,999 One-Time Lifetime license — with zero per-member fees and direct Razorpay/WhatsApp/eSSL biometric integration.',
                'features' => [
                    ['title' => 'Quarterly Plan — ₹3,499 / Quarter', 'desc' => 'Ideal for new and growing gyms getting started with member management, PDF billing, reception QR check-in, daily streaks, and mobile access.'],
                    ['title' => 'Yearly Plan — ₹9,999 / Year', 'desc' => 'Full gym operations suite with automated WhatsApp reminders, workouts & diet studio, CRM leads, and priority support — save over quarterly billing.'],
                    ['title' => 'Lifetime License — ₹24,999 One-Time', 'desc' => 'Pay once and own your gym software license with no recurring monthly SaaS lock-in, including white-label branding and direct eSSL biometric door support.'],
                    ['title' => 'Free 7-Day Trial Included', 'desc' => 'Sign up at bengrid.grekam.in and test every module live with your own gym data before choosing a plan.'],
                ],
                'faqs' => [
                    ['q' => 'What are the exact Bengrid plans in India?', 'a' => 'Bengrid offers a Free 7-Day Trial, ₹3,499 / Quarterly, ₹9,999 / Yearly, and a ₹24,999 One-Time Lifetime license.'],
                    ['q' => 'Are there hidden per-member or WhatsApp markups?', 'a' => 'No. You can connect your own Razorpay, SMTP, and Meta WhatsApp Cloud API credentials directly so you pay zero middleman markup.'],
                ],
            ],
            'book-demo' => [
                'slug' => 'book-demo',
                'title' => 'Book a Live Demo & Contact Bengrid (Grekam Tech, Coimbatore)',
                'meta_description' => 'Book a 10-minute live walkthrough of Bengrid Gym Management Software, eSSL biometric door locks, and white-label gym apps. WhatsApp +91 98431 99556 or email admin@grekam.in.',
                'keywords' => 'Bengrid demo, contact Grekam Tech, gym software demo India, Coimbatore gym software contact',
                'eyebrow' => '10-Minute Live Walkthrough',
                'h1' => 'Book a Live Demo or Start Your Free 7-Day Trial Today',
                'lead' => 'Talk directly with our Coimbatore-based Grekam Tech product team on WhatsApp (+91 98431 99556) or email (admin@grekam.in) for a live walkthrough of billing, QR streaks, white-label branding, and eSSL biometric door locks.',
                'quick_answer' => 'To book a live Bengrid demo or request onboarding support, message Grekam Tech on WhatsApp at +91 98431 99556, email admin@grekam.in, or start a self-serve Free 7-Day Trial directly at https://bengrid.grekam.in/register.',
                'features' => [
                    ['title' => 'WhatsApp Instant Demo: +91 98431 99556', 'desc' => 'Get a quick 10-minute screen-share walkthrough of Owner, Coach, and Member workspaces plus eSSL biometric door pairing.'],
                    ['title' => 'Direct Email: admin@grekam.in', 'desc' => 'Send your branch count, biometric hardware model (e.g. eSSL F22 / SpeedFace), or custom white-label requirements for a tailored setup plan.'],
                    ['title' => 'Self-Serve 7-Day Free Trial', 'desc' => 'Prefer to explore right now? Create your gym workspace in 60 seconds with our guided setup wizard.'],
                    ['title' => 'Coimbatore HQ & Pan-India Support', 'desc' => 'Built and supported by Grekam Tech in Coimbatore, Tamil Nadu — serving gyms across Coimbatore, Chennai, Madurai, Tiruppur, Salem, Trichy, and all of India.'],
                ],
                'faqs' => [
                    ['q' => 'How quickly can my gym go live on Bengrid?', 'a' => 'Most gyms configure their profile, membership plans, and Reception QR poster in under 10 minutes, and eSSL biometric doors connect in ~5 minutes over ADMS Cloud Push.'],
                    ['q' => 'Can Grekam Tech help import our existing Excel member list?', 'a' => 'Yes. Bengrid includes a built-in CSV member importer, and our onboarding team can assist over WhatsApp during your trial.'],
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
            'essl-biometric-door-setup-for-gyms' => [
                'slug' => 'essl-biometric-door-setup-for-gyms',
                'title' => 'How to Connect eSSL Biometric Door Locks to Cloud Gym Software (ADMS Setup Guide)',
                'meta_description' => 'Step-by-step guide for Indian gym owners to wire and connect eSSL F22, MB160, SpeedFace, or uFace biometric doors over ADMS Cloud Push with zero reception PC.',
                'category' => 'Hardware & Access',
                'read_time' => '5 min read',
                'updated_at' => '2026-12-24',
                'quick_answer' => 'To connect an eSSL biometric door lock to Bengrid without a PC, wire the 12V magnetic lock to COM+NC, open Comm. → Cloud Server Setting (ADMS) on the eSSL device, set Server Address to bengrid.grekam.in with Domain Name ON, and add the device Serial Number inside Bengrid.',
                'sections' => [
                    [
                        'heading' => 'Why ADMS Cloud Push beats eTimeTrackLite on a reception PC',
                        'body' => 'Traditional eSSL setups require a Windows PC running 24/7 at the gym desk with eTimeTrackLite and static LAN IPs. If the PC sleeps or crashes, attendance stops syncing and expired members keep walking in. Direct ADMS Cloud Push lets the eSSL device talk straight to Bengrid over Wi-Fi or Ethernet — zero PC, zero extra software licenses, and instant offline-safe unlocking.',
                    ],
                    [
                        'heading' => '5-step eSSL biometric door connection checklist',
                        'bullets' => [
                            'Step 1 (Wiring & Internet): Connect the 12V magnetic lock / drop bolt to the device COM + NC relay terminals and plug in Ethernet or Wi-Fi with DHCP ON.',
                            'Step 2 (Cloud Server Setting): On the eSSL screen go to Menu → Comm. → Cloud Server Setting (ADMS) and set Server Mode = ADMS, Enable Domain Name = ON, Server Address = bengrid.grekam.in, Port = 443 (or 80 on older HTTP-only firmware), Proxy = OFF.',
                            'Step 3 (Add Serial Number): Copy the device Serial Number from System Info → Device Info and add it under Check-Ins → Biometric Doors in Bengrid.',
                            'Step 4 (Enrol Finger or Face): Register new members directly in Bengrid and select Fingerprint or Face enrolment to trigger remote enrolment on the reception device.',
                            'Step 5 (Automatic Expiry Blocking): Set your preferred Grace Days and keep Disable Access Group selected so expired members are blocked automatically while their fingerprint stays saved for instant restore on renewal.',
                        ],
                    ],
                ],
                'faqs' => [
                    ['q' => 'Do I need a static IP or reception PC for eSSL ADMS with Bengrid?', 'a' => 'No. Standard gym broadband Wi-Fi or Ethernet with DHCP is all that is required.'],
                    ['q' => 'What happens when a blocked member renews their gym membership?', 'a' => 'Bengrid immediately queues an ADMS enable command so the eSSL door restores their access within ~10 seconds without re-enrolling their fingerprint or face.'],
                ],
            ],
            'bengrid-vs-monthly-saas-gym-software' => [
                'slug' => 'bengrid-vs-monthly-saas-gym-software',
                'title' => 'One-Time Payment Gym Software vs. Monthly SaaS Subscriptions (3-Year Cost Breakdown)',
                'meta_description' => 'Compare the real 3-year cost of monthly gym SaaS subscriptions vs. Bengrid’s one-time payment option for independent gyms in India.',
                'category' => 'Pricing & ROI',
                'read_time' => '3 min read',
                'updated_at' => '2026-12-24',
                'quick_answer' => 'A typical ₹2,500–₹4,000/month gym software subscription costs ₹90,000 to ₹1,44,000 over 3 years and locks your data if you stop paying. A transparent one-time payment license like Bengrid dramatically lowers 3-year software spend while giving you full ownership of your workflow.',
                'sections' => [
                    [
                        'heading' => '3-year cost & control comparison',
                        'comparison' => [
                            ['area' => '3-Year Software Spend', 'manual' => '₹72,000 – ₹1,44,000+ (Monthly SaaS)', 'digital' => 'One-time license — predictable upfront cost'],
                            ['area' => 'Member Growth Fees', 'manual' => 'Price jumps at 100 / 300 / 500 members', 'digital' => 'Scale members without monthly tier penalties'],
                            ['area' => 'White-Label Branding', 'manual' => 'Often locked to ₹10,000+/mo Enterprise tiers', 'digital' => 'Custom logo, theme & branded portal included'],
                            ['area' => 'eSSL Biometric Doors', 'manual' => 'Extra per-device monthly fees or PC bridge', 'digital' => 'Direct ADMS Cloud Push built in'],
                        ],
                    ],
                    [
                        'heading' => 'Keep recurring costs separate from your core license',
                        'body' => 'Bengrid lets you connect your own Razorpay, SMTP email, and Meta WhatsApp Cloud API accounts directly — so you only pay official gateway/API rates with zero software markup.',
                    ],
                ],
                'faqs' => [
                    ['q' => 'Can a small gym start with a free trial before choosing one-time payment?', 'a' => 'Yes. Bengrid includes a free 7-day trial so you can test invoicing, QR check-in, and biometric doors before purchasing.'],
                ],
            ],
            'whatsapp-fee-reminder-templates-for-gyms' => [
                'slug' => 'whatsapp-fee-reminder-templates-for-gyms',
                'title' => '7 High-Converting WhatsApp Fee & Renewal Reminder Templates for Gyms in India',
                'meta_description' => 'Copy-paste polite WhatsApp message templates for gym fee due alerts, 7-day renewal reminders, expired membership follow-ups, and payment receipts.',
                'category' => 'Retention & Growth',
                'read_time' => '4 min read',
                'updated_at' => '2026-12-24',
                'quick_answer' => 'Polite, concise WhatsApp reminders sent 7 days before expiry, 2 days before expiry, and on expiry day recover up to 30% more on-time gym renewals without awkward front-desk conversations.',
                'sections' => [
                    [
                        'heading' => 'Ready-to-use WhatsApp templates for Indian gyms',
                        'bullets' => [
                            '7-Day Heads-Up: "Hi [Name], great consistency at [Gym Name] this month! Your [Plan] renews on [Date]. Reply YES if you’d like to lock in our quarterly renewal rate."',
                            '2-Day Reminder: "Hi [Name], friendly reminder that your [Gym Name] membership expires in 2 days ([Date]). Renew at reception or via UPI to keep your biometric door access & streak active!"',
                            'Expiry Day Alert: "Hi [Name], your [Gym Name] membership ends today. Renew anytime at the front desk to keep your daily streak going without interruption."',
                            'Payment Receipt: "Thank you [Name]! We received ₹[Amount] for your [Plan] renewal at [Gym Name]. Your branded PDF invoice is attached. See you on the floor!"',
                            'Inactive Member Check-In (7 Days Missed): "Hey [Name], we missed seeing you at [Gym Name] this week! Everything okay? Your coach has your workout ready whenever you’re back."',
                        ],
                    ],
                    [
                        'heading' => 'Automate fee collection with Bengrid',
                        'body' => 'Instead of manually typing messages every morning, Bengrid tracks every member’s expiry date automatically, triggers morning renewal notifications, generates branded PDF invoices in one tap, and integrates with WhatsApp automation.',
                    ],
                ],
                'faqs' => [
                    ['q' => 'What is the best time of day to send gym fee reminders on WhatsApp?', 'a' => 'Between 9:00 AM and 10:30 AM works best for Indian gyms — right after morning workouts and before busy workdays peak.'],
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
            ['loc' => $base . '/review-studio', 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.9'],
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
