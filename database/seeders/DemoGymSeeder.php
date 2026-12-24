<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\BiometricDevice;
use App\Models\BiometricLog;
use App\Models\Category;
use App\Models\Classes;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\Health;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Membership;
use App\Models\Outlet;
use App\Models\Subscription;
use App\Models\TraineeDetail;
use App\Models\TrainerDetail;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutActivity;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DemoGymSeeder extends Seeder
{
    public function run(): void
    {
        $ownerRole = Role::where('name', 'owner')->first();
        $unlimitedPlan = Subscription::where('interval', 'Unlimited')->first()
            ?? Subscription::first()
            ?? Subscription::create(array_merge([
                'title' => 'Lifetime Pro',
                'interval' => 'Unlimited',
                'package_amount' => 24999,
                'trial_days' => 0,
                'user_limit' => 0,
                'trainer_limit' => 0,
                'trainee_limit' => 0,
                'outlet_limit' => 0,
                'biometric_device_limit' => 0,
                'is_public' => 1,
                'enabled_logged_history' => 1,
            ], collect(Subscription::featureCatalog())->mapWithKeys(fn ($v, $k) => [$k => true])->all()));

        // 1. Demo Gym Owner (IronPeak Fitness — Coimbatore)
        $owner = User::updateOrCreate(
            ['email' => 'demo.owner@ironpeak.in'],
            [
                'name' => 'IronPeak Fitness',
                'password' => Hash::make('Demo@1234'),
                'type' => 'owner',
                'phone_number' => '+919843100001',
                'lang' => 'english',
                'subscription' => $unlimitedPlan?->id ?? 1,
                'subscription_expire_date' => null,
                'parent_id' => 1,
                'is_active' => 1,
                'email_verified_at' => now(),
                'feature_overrides' => [
                    'features' => collect(Subscription::featureCatalog())->mapWithKeys(fn ($v, $k) => [$k => true])->all(),
                    'limits' => ['outlet_limit' => 0, 'biometric_device_limit' => 0, 'trainee_limit' => 0],
                ],
            ]
        );
        if ($ownerRole && ! $owner->hasRole($ownerRole)) {
            $owner->assignRole($ownerRole);
        }

        $orgId = (int) $owner->id;

        // Clean branding settings for demo gym
        $settings = [
            'company_name' => 'IronPeak Fitness',
            'app_name' => 'IronPeak Fitness',
            'company_email' => 'demo.owner@ironpeak.in',
            'company_phone' => '+91 98431 00001',
            'CURRENCY' => 'INR',
            'CURRENCY_SYMBOL' => '₹',
            'theme_primary_color' => '#F7AC2B',
            'theme_bg_color' => '#141517',
            'theme_secondary_color' => '#202226',
            'onboarding_completed' => '1',
        ];
        foreach ($settings as $k => $v) {
            DB::table('settings')->updateOrInsert(
                ['parent_id' => $orgId, 'name' => $k],
                ['value' => $v, 'type' => 'company', 'updated_at' => now(), 'created_at' => now()]
            );
        }

        // 2. Two Branches / Outlets
        $mainBranch = Outlet::firstOrCreate(
            ['organization_id' => $orgId, 'name' => 'RS Puram Main Branch'],
            [
                'address' => '42 DB Road, RS Puram',
                'city' => 'Coimbatore',
                'country' => 'India',
                'phone' => '+91 98431 00001',
                'timezone' => 'Asia/Kolkata',
                'operating_hours' => '5:30 AM – 10:00 PM',
                'is_active' => true,
            ]
        );

        $studioBranch = Outlet::firstOrCreate(
            ['organization_id' => $orgId, 'name' => 'Race Course Studio'],
            [
                'address' => '18 Race Course Road',
                'city' => 'Coimbatore',
                'country' => 'India',
                'phone' => '+91 98431 00002',
                'timezone' => 'Asia/Kolkata',
                'operating_hours' => '6:00 AM – 9:30 PM',
                'is_active' => true,
            ]
        );

        // 3. Training Category & Membership Plans
        $category = Category::firstOrCreate(
            ['parent_id' => $orgId, 'title' => 'Strength & Conditioning']
        );

        $monthlyPlan = Membership::updateOrCreate(
            ['parent_id' => $orgId, 'title' => 'Monthly Starter'],
            ['package' => 'monthly', 'amount' => 2000, 'notes' => 'Full gym floor + QR attendance']
        );
        $quarterlyPlan = Membership::updateOrCreate(
            ['parent_id' => $orgId, 'title' => 'Quarterly Transformation'],
            ['package' => 'quarterly', 'amount' => 5500, 'notes' => 'Includes workout & diet tracking']
        );
        $annualPlan = Membership::updateOrCreate(
            ['parent_id' => $orgId, 'title' => 'Annual Pro'],
            ['package' => 'yearly', 'amount' => 16000, 'notes' => 'All-access + biometric door + priority coaching']
        );

        // 4. Demo Coaches
        $trainerRole = Role::firstOrCreate(['parent_id' => $orgId, 'name' => 'trainer'], ['guard_name' => 'web']);
        $coach = User::updateOrCreate(
            ['email' => 'demo.coach@ironpeak.in'],
            [
                'name' => 'Coach Vikram',
                'password' => Hash::make('Demo@1234'),
                'type' => 'trainer',
                'phone_number' => '+919843100011',
                'lang' => 'english',
                'parent_id' => $orgId,
                'is_active' => 1,
                'email_verified_at' => now(),
            ]
        );
        if (! $coach->hasRole($trainerRole)) {
            $coach->assignRole($trainerRole);
        }

        TrainerDetail::updateOrCreate(
            ['user_id' => $coach->id, 'parent_id' => $orgId],
            [
                'trainer_id' => 1,
                'qualification' => 'ACE Certified Strength Coach',
                'gender' => 'Male',
                'outlet_id' => $mainBranch->id,
                'status' => 1,
            ]
        );

        // 5. Demo eSSL Biometric Door (Online)
        $door = BiometricDevice::updateOrCreate(
            ['serial_number' => 'IRONPEAKF22001'],
            [
                'parent_id' => $orgId,
                'outlet_id' => $mainBranch->id,
                'name' => 'Main Entrance F22',
                'model' => 'eSSL F22 / ADMS',
                'grace_days' => 2,
                'block_mode' => 'disable_group',
                'active_group' => 1,
                'blocked_group' => 0,
                'staff_group' => 1,
                'auto_sync_enabled' => true,
                'notify_on_expired_scan' => true,
                'sync_staff_enabled' => true,
                'is_active' => true,
                'last_seen_at' => now(),
                'last_ip' => '192.168.1.45',
                'firmware_version' => 'ADMS 2.4.1',
            ]
        );

        // 6. Demo Members (Active, Expiring Soon, Expired)
        $traineeRole = Role::firstOrCreate(['parent_id' => $orgId, 'name' => 'trainee'], ['guard_name' => 'web']);
        $membersSpec = [
            ['email' => 'demo.member@ironpeak.in', 'name' => 'Aarav Sharma', 'phone' => '919843100101', 'tid' => 101, 'plan' => $quarterlyPlan->id, 'exp' => now()->addDays(45)->toDateString(), 'goal' => 'Lean Muscle Gain', 'gender' => 'Male', 'outlet' => $mainBranch->id],
            ['email' => 'priya.demo@ironpeak.in', 'name' => 'Priya Nair', 'phone' => '919843100102', 'tid' => 102, 'plan' => $annualPlan->id, 'exp' => now()->addDays(210)->toDateString(), 'goal' => 'Strength & Mobility', 'gender' => 'Female', 'outlet' => $mainBranch->id],
            ['email' => 'karthik.demo@ironpeak.in', 'name' => 'Karthik R', 'phone' => '919843100103', 'tid' => 103, 'plan' => $monthlyPlan->id, 'exp' => now()->addDays(3)->toDateString(), 'goal' => 'Fat Loss', 'gender' => 'Male', 'outlet' => $studioBranch->id],
            ['email' => 'rohan.demo@ironpeak.in', 'name' => 'Rohan Verma', 'phone' => '919843100104', 'tid' => 104, 'plan' => $monthlyPlan->id, 'exp' => now()->subDays(5)->toDateString(), 'goal' => 'General Fitness', 'gender' => 'Male', 'outlet' => $mainBranch->id],
        ];

        $demoUsers = [];
        foreach ($membersSpec as $m) {
            $u = User::updateOrCreate(
                ['email' => $m['email']],
                [
                    'name' => $m['name'],
                    'password' => Hash::make('Demo@1234'),
                    'type' => 'trainee',
                    'phone_number' => $m['phone'],
                    'lang' => 'english',
                    'parent_id' => $orgId,
                    'is_active' => 1,
                    'email_verified_at' => now(),
                ]
            );
            if (! $u->hasRole($traineeRole)) {
                $u->assignRole($traineeRole);
            }

            TraineeDetail::updateOrCreate(
                ['user_id' => $u->id, 'parent_id' => $orgId],
                [
                    'trainee_id' => $m['tid'],
                    'biometric_pin' => (string) $m['tid'],
                    'biometric_override' => 'auto',
                    'gender' => $m['gender'],
                    'age' => 27,
                    'category' => $category->id,
                    'trainer_assign' => $coach->id,
                    'fitness_goal' => $m['goal'],
                    'outlet_id' => $m['outlet'],
                    'membership_plan' => $m['plan'],
                    'membership_start_date' => now()->subDays(30)->toDateString(),
                    'membership_expiry_date' => $m['exp'],
                    'status' => 1,
                ]
            );
            $demoUsers[$m['tid']] = $u;
        }

        // Seed 2 previous consecutive days for Aarav so scanning Reception QR today hits a 3-Day Streak
        $aarav = $demoUsers[101];
        foreach ([2, 1] as $daysAgo) {
            Attendance::firstOrCreate(
                ['parent_id' => $orgId, 'user_id' => $aarav->id, 'date' => now()->subDays($daysAgo)->toDateString()],
                ['checked_in_time' => '07:05:00', 'checked_out_time' => '08:15:00', 'notes' => 'Outlet QR Check-In: RS Puram Main Branch']
            );
        }

        // Seed initial Body Measurements for Aarav
        if (! Health::where('parent_id', $orgId)->where('user_id', $aarav->id)->exists()) {
            Health::create([
                'user_id' => $aarav->id,
                'measurement_date' => now()->subDays(10)->toDateString(),
                'result' => json_encode([
                    ['type' => 'Height', 'result' => '176 cm'],
                    ['type' => 'Weight', 'result' => '73 kg'],
                    ['type' => 'Chest', 'result' => '40 in'],
                    ['type' => 'Waist', 'result' => '32 in'],
                    ['type' => 'Arms', 'result' => '15 in'],
                ]),
                'notes' => 'Initial onboarding assessment',
                'parent_id' => $orgId,
            ]);
        }

        // Seed Workout Activity & Assigned Workout for Aarav (so live Workout Checklist shows up!)
        $bench = WorkoutActivity::firstOrCreate(['parent_id' => $orgId, 'title' => 'Barbell Bench Press']);
        $squat = WorkoutActivity::firstOrCreate(['parent_id' => $orgId, 'title' => 'Back Squat']);
        $pull = WorkoutActivity::firstOrCreate(['parent_id' => $orgId, 'title' => 'Lat Pulldown']);

        if (! Workout::where('parent_id', $orgId)->where('assign_id', $aarav->id)->exists()) {
            Workout::create([
                'assign_to' => 'trainee',
                'assign_id' => $aarav->id,
                'start_date' => now()->subDays(5)->toDateString(),
                'end_date' => now()->addDays(25)->toDateString(),
                'workout_history' => json_encode([
                    ['days' => 'All', 'activity' => $bench->id, 'weight' => '60 kg', 'sets' => '4', 'reps' => '12', 'rest' => '60s'],
                    ['days' => 'All', 'activity' => $squat->id, 'weight' => '80 kg', 'sets' => '4', 'reps' => '10', 'rest' => '90s'],
                    ['days' => 'All', 'activity' => $pull->id, 'weight' => '50 kg', 'sets' => '3', 'reps' => '12', 'rest' => '60s'],
                ]),
                'notes' => 'Progressive overload — focus on clean form',
                'parent_id' => $orgId,
            ]);
        }

        // Seed Sample Biometric Punches
        if (! BiometricLog::where('device_id', $door->id)->exists()) {
            BiometricLog::create([
                'parent_id' => $orgId, 'device_id' => $door->id, 'user_id' => $aarav->id,
                'biometric_pin' => '101', 'punched_at' => now()->subMinutes(45),
                'verify_mode' => 'fingerprint', 'access_status' => 'granted', 'raw_line' => '101\tdemo',
            ]);
            BiometricLog::create([
                'parent_id' => $orgId, 'device_id' => $door->id, 'user_id' => $coach->id,
                'biometric_pin' => '90001', 'punched_at' => now()->subMinutes(30),
                'verify_mode' => 'face', 'access_status' => 'staff_granted', 'raw_line' => '90001\tdemo',
            ]);
            BiometricLog::create([
                'parent_id' => $orgId, 'device_id' => $door->id, 'user_id' => $demoUsers[104]->id,
                'biometric_pin' => '104', 'punched_at' => now()->subMinutes(10),
                'verify_mode' => 'fingerprint', 'access_status' => 'expired_warning', 'raw_line' => '104\tdemo',
            ]);
        }

        // Seed Sample Invoice, Class, Lead & Expense
        if (! Invoice::where('parent_id', $orgId)->exists()) {
            $inv = Invoice::create([
                'invoice_id' => 1,
                'user_id' => $aarav->id,
                'invoice_date' => now()->subDays(5)->toDateString(),
                'invoice_due_date' => now()->addDays(2)->toDateString(),
                'status' => 'unpaid',
                'notes' => 'Quarterly Transformation Membership',
                'parent_id' => $orgId,
            ]);
            InvoiceItem::create([
                'invoice_id' => $inv->id,
                'type_id' => 0,
                'title' => 'Quarterly Transformation',
                'amount' => 5500,
                'description' => '3-Month Gym + Training Studio',
            ]);
        }

        Classes::firstOrCreate(
            ['parent_id' => $orgId, 'title' => 'Morning HIIT Conditioning'],
            ['fees' => 0, 'address' => 'RS Puram Main Branch', 'notes' => '6:30 AM daily batch']
        );

        Contact::firstOrCreate(
            ['parent_id' => $orgId, 'email' => 'deepak.lead@example.com'],
            [
                'name' => 'Deepak Krishnan',
                'contact_number' => '+919843100205',
                'subject' => 'Instagram Ad Enquiry',
                'message' => 'Interested in Quarterly plan + Morning PT slot',
                'parent_id' => $orgId,
            ]
        );

        Expense::firstOrCreate(
            ['parent_id' => $orgId, 'title' => 'Electricity & AC Maintenance'],
            ['expense_id' => 1, 'expense_type' => 0, 'date' => now()->subDays(2)->toDateString(), 'amount' => 8500, 'notes' => 'Monthly gym utility bill']
        );
    }
}
