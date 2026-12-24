<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class HelpCenterController extends Controller
{
    public static function modules(): array
    {
        $items = [
            [
                'number' => 1,
                'slug' => 'gym-setup-theme',
                'title' => 'First-Time Gym Setup & Brand Theme',
                'category' => 'Getting Started',
                'duration' => '60s',
                'route_name' => 'setting.index',
                'video_file' => 'assets/videos/demos/module-01-setup.mp4',
                'summary' => 'Configure your gym name, logo, INR currency, and switch accent colors or dark/light themes in seconds.',
                'steps' => [
                    'Click the Setup Checklist icon in the top-right header to open your guided gym onboarding.',
                    'Enter your Gym Name, upload your Logo, and confirm your currency (INR / USD / AED / EUR).',
                    'Click the Palette icon in the top-right header to customize your brand accent color and save.',
                ],
            ],
            [
                'number' => 2,
                'slug' => 'outlets-qr-posters',
                'title' => 'Branches & Reception QR Posters',
                'category' => 'Attendance & Doors',
                'duration' => '50s',
                'route_name' => 'outlets.index',
                'video_file' => 'assets/videos/demos/module-02-outlets.mp4',
                'summary' => 'Add branches, download printable Reception QR posters, pause check-ins, or rotate QR security signatures.',
                'steps' => [
                    'Open Team & Branches → Outlets & Branches (or Check-Ins → Reception QR Poster).',
                    'Click Add Outlet to register your gym branch name, address, and operating hours.',
                    'Click Reception QR Poster to preview or download the high-res SVG for printing at your front desk.',
                    'Use Pause/Enable or Regenerate QR anytime if you want to invalidate an old printed poster.',
                ],
            ],
            [
                'number' => 3,
                'slug' => 'membership-plans',
                'title' => 'Membership Plans & Billing Categories',
                'category' => 'Members & Billing',
                'duration' => '45s',
                'route_name' => 'membership.index',
                'video_file' => 'assets/videos/demos/module-03-plans.mp4',
                'summary' => 'Create Monthly, Quarterly, Half-Yearly, or Yearly gym plans with automatic expiry calculation.',
                'steps' => [
                    'Open Revenue & Billing → Membership Plans and click Create Plan.',
                    'Enter plan title (e.g., Quarterly Transformation), select billing duration, and set fee amount.',
                    'Save — Bengrid now auto-calculates expiry dates and generates invoices whenever this plan is assigned.',
                ],
            ],
            [
                'number' => 4,
                'slug' => 'register-member',
                'title' => 'Register Member (Body Sizes & Finger/Face Enrolment)',
                'category' => 'Members & Billing',
                'duration' => '75s',
                'route_name' => 'trainees.create',
                'video_file' => 'assets/videos/demos/module-04-register-member.mp4',
                'summary' => 'Add new members with plan auto-invoicing, Height/Weight/BMI & body measurements, and instant eSSL Finger/Face enrolment.',
                'steps' => [
                    'Open Members → Add Member and enter Full Name, Email, and WhatsApp phone number.',
                    'Optionally select a Membership Plan (auto-creates an invoice) and assign Branch & Coach.',
                    'Fill Section 4 (Height, Weight, Chest, Waist, Arms, Thigh, Body Fat) — live BMI calculates automatically.',
                    'In Section 5, select Fingerprint or Face Recognition to trigger instant enrolment on your eSSL door.',
                ],
            ],
            [
                'number' => 5,
                'slug' => 'member-profile-renewals',
                'title' => 'Member Profile, Renewals & Door Overrides',
                'category' => 'Members & Billing',
                'duration' => '60s',
                'route_name' => 'trainees.index',
                'video_file' => 'assets/videos/demos/module-05-member-profile.mp4',
                'summary' => 'Renew plans in one tap and override biometric door access (Auto / Force Allow / Force Block) per member.',
                'steps' => [
                    'Click any member in Members Directory to open their profile card.',
                    'Click Change / Renew Plan to extend their membership — biometric door access restores automatically.',
                    'Use the Biometric Door Access card on the left to set Auto, Force Allow (VIP), or Force Block and custom PIN.',
                ],
            ],
            [
                'number' => 6,
                'slug' => 'invoices-payments-pdf',
                'title' => 'Invoices, Partial UPI/Cash Payments & PDF Receipts',
                'category' => 'Members & Billing',
                'duration' => '60s',
                'route_name' => 'invoices.index',
                'video_file' => 'assets/videos/demos/module-06-invoices.mp4',
                'summary' => 'Record full or partial UPI/Cash/Card payments, track balance due, and print or share branded PDF receipts.',
                'steps' => [
                    'Open Finance → Invoices & Payments and open any unpaid or partial invoice.',
                    'Click Record Payment, enter the received amount and payment method (UPI, Cash, Card), and save.',
                    'Track remaining Balance Due automatically or click Print / Download PDF to share a branded receipt.',
                ],
            ],
            [
                'number' => 7,
                'slug' => 'reception-qr-streaks-clock',
                'title' => 'Member QR Check-In, Daily Streaks & Live Workout Clock',
                'category' => 'Attendance & Doors',
                'duration' => '70s',
                'route_name' => 'attendances.index',
                'video_file' => 'assets/videos/demos/module-07-qr-clock.mp4',
                'summary' => 'See the exact member check-in flow: daily streaks, live session clock, Rest Timer, Log Sets/Weight/PRs, and Clock Out.',
                'steps' => [
                    'Member scans your printed Reception QR Poster with their phone camera and enters email or phone.',
                    'Check-In confirms instantly with Daily Streak, Appreciation badge, Next Goal progress, and a live ticking clock.',
                    'During training, members use the Rest Timer, Log Sets (exercise, kg/BW, volume, PRs), Hydration, and Workout Checklist.',
                    'When leaving, tapping Clock Out Now (or re-scanning QR) records out-time, workout duration, and WhatsApp share card.',
                ],
            ],
            [
                'number' => 8,
                'slug' => 'essl-biometric-doors',
                'title' => 'eSSL Biometric Door Lock/Unlock (ADMS Setup)',
                'category' => 'Attendance & Doors',
                'duration' => '75s',
                'route_name' => 'biometric.index',
                'video_file' => 'assets/videos/demos/module-08-biometric.mp4',
                'summary' => 'Connect eSSL F22 / MB160 / SpeedFace doors with zero PC, auto-block expired members, and remote unlock.',
                'steps' => [
                    'Open Check-Ins → Biometric Doors and follow the built-in 5-Step Setup Guide.',
                    'On your eSSL device set Server Mode = ADMS, Enable Domain Name = ON, Server Address = bengrid.grekam.in.',
                    'Click Add eSSL Device, enter the device Serial Number, Grace Days, and keep Disable Access Group selected.',
                    'Use Unlock Door, Sync Members, Sync Coaches, and the Recent Punches / ADMS Queue tabs to monitor doors live.',
                ],
            ],
            [
                'number' => 9,
                'slug' => 'crm-leads',
                'title' => 'Enquiries & Leads (CRM) → Convert to Member',
                'category' => 'Training & Growth',
                'duration' => '50s',
                'route_name' => 'contact.index',
                'video_file' => 'assets/videos/demos/module-09-crm.mp4',
                'summary' => 'Capture walk-in, phone, Instagram, and Google leads and convert them into active members in one click.',
                'steps' => [
                    'Open Front Desk → Enquiries & Leads (or click + Quick Create → New Lead).',
                    'Record prospect name, phone, source, and follow-up notes.',
                    'When they join, click Convert to Member to create their member profile without re-typing details.',
                ],
            ],
            [
                'number' => 10,
                'slug' => 'coaches-classes-training',
                'title' => 'Coaches, Classes & Training Studio (Workouts & Diet)',
                'category' => 'Training & Growth',
                'duration' => '70s',
                'route_name' => 'workouts.index',
                'video_file' => 'assets/videos/demos/module-10-training.mp4',
                'summary' => 'Add coaches, schedule group classes, and assign Workout Plans, Diet Charts, and Body Metrics to members.',
                'steps' => [
                    'Add coaches under Coaching & Training → Coaches and group batches under Classes & Schedule.',
                    'Open Training Studio → Workout Plans to assign exercises, sets, reps, and weights (syncs to member QR clock).',
                    'Use Diet & Nutrition and Body Metrics to track meal plans and monthly height/weight/BMI changes.',
                ],
            ],
            [
                'number' => 11,
                'slug' => 'whatsapp-expenses-facility',
                'title' => 'WhatsApp Automation, Expenses, Lockers & Shop',
                'category' => 'Training & Growth',
                'duration' => '60s',
                'route_name' => 'expense.index',
                'video_file' => 'assets/videos/demos/module-11-operations.mp4',
                'summary' => 'Automate WhatsApp reminders, log monthly gym expenses, assign lockers, and track shop product sales.',
                'steps' => [
                    'Connect WhatsApp Cloud API under Growth & Automation → Communications → WhatsApp API.',
                    'Log rent, electricity, and equipment bills under Finance → Expenses for accurate profit tracking.',
                    'Manage Lockers, Events, and Shop Products under Facility & Retail, and post alerts on Notice Board.',
                ],
            ],
            [
                'number' => 12,
                'slug' => 'whitelabel-roles-portals',
                'title' => 'White-Label Domain, Roles & Coach/Member Portals',
                'category' => 'Setup & Branding',
                'duration' => '55s',
                'route_name' => 'whitelabel.index',
                'video_file' => 'assets/videos/demos/module-12-whitelabel.mp4',
                'summary' => 'Brand Bengrid with your own domain & login portal, configure staff roles, and understand Coach vs Member access.',
                'steps' => [
                    'Open Gym Setup → White-Label Portal to set your custom brand slug, domain, and branded login screen.',
                    'Create custom staff roles (e.g., Front Desk, Accountant) under Team & Branches → Roles & Permissions.',
                    'Coaches only see their coaching workspace; Members only see their personal workouts, streaks, diet & invoices.',
                ],
            ],
        ];

        return array_map(function (array $m) {
            $m['has_video'] = is_file(public_path($m['video_file']));
            $m['video_url'] = $m['has_video'] ? asset($m['video_file']) . '?v=' . (@filemtime(public_path($m['video_file'])) ?: 1) : null;

            return $m;
        }, $items);
    }

    public function index()
    {
        $modules = self::modules();
        $categories = collect($modules)->pluck('category')->unique()->values()->all();
        $activeSlug = request()->query('module', '');

        return view('help.index', compact('modules', 'categories', 'activeSlug'));
    }
}
