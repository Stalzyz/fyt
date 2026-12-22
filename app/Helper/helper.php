<?php

use App\Mail\Common;
use App\Mail\EmailVerification;
use App\Mail\TestMail;
use App\Models\AssignLocker;
use App\Models\Attendance;
use App\Models\AuthPage;
use App\Models\Classes;
use App\Models\Custom;
use App\Models\FAQ;
use App\Models\Health;
use App\Models\HomePage;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Locker;
use App\Models\LoggedHistory;
use App\Models\Notification;
use App\Models\Page;
use App\Models\Subscription;
use App\Models\TraineeDetail;
use App\Models\Type;
use App\Models\User;
use App\Models\Workout;
use App\Providers\RouteServiceProvider;
use Carbon\Carbon;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PragmaRX\Google2FAQRCode\Google2FA;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

if (!function_exists('settingsKeys')) {
    function settingsKeys()
    {
        return $settingsKeys = [
            "app_name" => "",
            "theme_mode" => "dark",
            "theme_bg_color" => "#141517",
            "theme_primary_color" => "#F7AC2B",
            "theme_secondary_color" => "#202226",
            "theme_accent_color" => "#F7AC2B",
            "layout_font" => "Inter",
            "accent_color" => "preset-6",
            "sidebar_caption" => "true",
            "color_type" => "preset",
            "custom_color" => "--primary-rgb: 0,0,0",
            "custom_color_code" => "#000000",
            "theme_layout" => "ltr",
            "layout_width" => "false",
            "owner_email_verification" => "off",
            "landing_page" => "on",
            "register_page" => "on",
            "company_logo" => "logo.png",
            "company_favicon" => "favicon.png",
            "landing_logo" => "landing_logo.png",
            "light_logo" => "light_logo.png",
            "meta_seo_title" => "",
            "meta_seo_keyword" => "",
            "meta_seo_description" => "",
            "meta_seo_image" => "",
            "company_date_format" => "M j, Y",
            "company_time_format" => "g:i A",
            "company_name" => "",
            "company_phone" => "",
            "company_address" => "",
            "company_email" => "",
            "company_email_from_name" => "",
            "google_recaptcha" => "off",
            "recaptcha_key" => "",
            "recaptcha_secret" => "",
            'SERVER_DRIVER' => "",
            'SERVER_HOST' => "",
            'SERVER_PORT' => "",
            'SERVER_USERNAME' => "",
            'SERVER_PASSWORD' => "",
            'SERVER_ENCRYPTION' => "",
            'FROM_EMAIL' => "",
            'FROM_NAME' => "",
            'trainer_number_prefix' => "#TRNR-000",
            'trainee_number_prefix' => "#TRNE-000",
            "invoice_number_prefix" => "#INV-000",
            "expense_number_prefix" => "#EXP-000",
            "locker_number_prefix" => "#LO-000",
            'CURRENCY' => "USD",
            'CURRENCY_SYMBOL' => "$",
            'STRIPE_PAYMENT' => "off",
            'STRIPE_KEY' => "",
            'STRIPE_SECRET' => "",
            "paypal_payment" => "off",
            "paypal_mode" => "",
            "paypal_client_id" => "",
            "paypal_secret_key" => "",
            "bank_transfer_payment" => "off",
            "bank_name" => "",
            "bank_holder_name" => "",
            "bank_account_number" => "",
            "bank_ifsc_code" => "",
            "bank_other_details" => "",
            "flutterwave_payment" => "off",
            "flutterwave_public_key" => "",
            "flutterwave_secret_key" => "",
            "timezone" => "",
            "footer_column_1" => "Quick Links",
            "footer_column_1_enabled" => "active",
            "footer_column_2" => "Help",
            "footer_column_2_enabled" => "active",
            "footer_column_3" => "OverView",
            "footer_column_3_enabled" => "active",
            "footer_column_4" => "Core System",
            "footer_column_4_enabled" => "active",
            "pricing_feature" => "on",
            "paystack_payment" => "off",
            "paystack_public_key" => "",
            "paystack_secret_key" => "",
            "flutterwave_payment" => "off",
            "flutterwave_public_key" => "",
            "flutterwave_secret_key" => "",
            "razorpay_payment" => "off",
            "razorpay_key_id" => "",
            "razorpay_key_secret" => "",
        ];
    }
}

if (!function_exists('settings')) {
    function settings($userId = 0)
    {
        $settingData = DB::table('settings');
        if (empty($userId)) {
            if (\Auth::check()) {
                $userId = parentId();
                $settingData = $settingData->where('parent_id', $userId);
            } else {
                $settingData = $settingData->where('parent_id', 1);
            }
        } else {
            $settingData = $settingData->where('parent_id', $userId);
        }
        $settingData = $settingData->get();
        $details = settingsKeys();

        foreach ($settingData as $row) {
            $details[$row->name] = $row->value;
        }

        config(
            [
                'captcha.secret' => $details['recaptcha_secret'],
                'captcha.sitekey' => $details['recaptcha_key'],
                'options' => [
                    'timeout' => 30,
                ]
            ]
        );

        return $details;
    }
}


if (!function_exists('subscriptionPaymentSettings')) {
    function subscriptionPaymentSettings()
    {
        $settingData = DB::table('settings')
            ->where('parent_id', '=', 1)
            ->where(function ($q) {
                $q->where('type', 'payment')
                    ->orWhereIn('name', ['CURRENCY', 'CURRENCY_SYMBOL']);
            })
            ->orderByRaw("CASE WHEN type = 'payment' THEN 1 ELSE 0 END ASC")
            ->get();
        $result = [
            'CURRENCY' => "USD",
            'CURRENCY_SYMBOL' => "$",
            'STRIPE_PAYMENT' => "off",
            'STRIPE_KEY' => "",
            'STRIPE_SECRET' => "",
            "paypal_payment" => "off",
            "paypal_mode" => "",
            "paypal_client_id" => "",
            "paypal_secret_key" => "",
            "bank_transfer_payment" => "off",
            "bank_name" => "",
            "bank_holder_name" => "",
            "bank_account_number" => "",
            "bank_ifsc_code" => "",
            "bank_other_details" => "",
            "paystack_payment" => "off",
            "paystack_public_key" => "",
            "paystack_secret_key" => "",
            "flutterwave_payment" => "off",
            "flutterwave_public_key" => "",
            "flutterwave_secret_key" => "",
            "razorpay_payment" => "off",
            "razorpay_key_id" => "",
            "razorpay_key_secret" => "",
        ];

        foreach ($settingData as $setting) {
            $result[$setting->name] = $setting->value;
        }

        return $result;
    }
}

if (!function_exists('invoicePaymentSettings')) {
    function invoicePaymentSettings($id)
    {
        $settingData = DB::table('settings')->where('type', 'payment')->where('parent_id', $id)->get();
        $result = [
            'CURRENCY' => "USD",
            'CURRENCY_SYMBOL' => "$",
            'STRIPE_PAYMENT' => "off",
            'STRIPE_KEY' => "",
            'STRIPE_SECRET' => "",
            "paypal_payment" => "off",
            "paypal_mode" => "",
            "paypal_client_id" => "",
            "paypal_secret_key" => "",
            "bank_transfer_payment" => "off",
            "bank_name" => "",
            "bank_holder_name" => "",
            "bank_account_number" => "",
            "bank_ifsc_code" => "",
            "bank_other_details" => "",

            "paystack_payment" => "off",
            "paystack_public_key" => "",
            "paystack_secret_key" => "",
            "flutterwave_payment" => "off",
            "flutterwave_public_key" => "",
            "flutterwave_secret_key" => "",
            "razorpay_payment" => "off",
            "razorpay_key_id" => "",
            "razorpay_key_secret" => "",
        ];

        foreach ($settingData as $row) {
            $result[$row->name] = $row->value;
        }
        return $result;
    }
}

if (!function_exists('getSettingsValByName')) {
    function getSettingsValByName($key)
    {
        $setting = settings();
        if (!isset($setting[$key]) || empty($setting[$key])) {
            $setting[$key] = '';
        }

        return $setting[$key];
    }
}

if (!function_exists('getSettingsValByIdName')) {
    function getSettingsValByIdName($id, $key)
    {
        $setting = settingsById($id);
        if (!isset($setting[$key]) || empty($setting[$key])) {
            $setting[$key] = '';
        }

        return $setting[$key];
    }
}

if (!function_exists('settingDateFormat')) {
    function settingDateFormat($settings, $date)
    {
        return date($settings['company_date_format'], strtotime($date));
    }
}
if (!function_exists('settingPriceFormat')) {
    function settingPriceFormat($settings, $price)
    {
        return $settings['CURRENCY_SYMBOL'] . $price;
    }
}
if (!function_exists('settingTimeFormat')) {
    function settingTimeFormat($settings, $time)
    {
        return date($settings['company_time_format'], strtotime($time));
    }
}
if (!function_exists('dateFormat')) {
    function dateFormat($date)
    {
        $settings = settings();

        return date($settings['company_date_format'], strtotime($date));
    }
}
if (!function_exists('timeFormat')) {
    function timeFormat($time)
    {
        $settings = settings();

        return date($settings['company_time_format'], strtotime($time));
    }
}
if (!function_exists('priceFormat')) {
    function priceFormat($price)
    {
        $settings = settings();

        return $settings['CURRENCY_SYMBOL'] . $price;
    }
}
if (!function_exists('parentId')) {
    function parentId()
    {
        if (Auth::user()->type == 'owner' || Auth::user()->type == 'super admin') {
            return Auth::user()->id;
        } else {
            return Auth::user()->parent_id;
        }
    }
}
if (!function_exists('assignSubscription')) {
    function assignSubscription($id, bool $useTrial = false)
    {
        $owner = Auth::user();
        if (! $owner) {
            return ['is_success' => false, 'error' => 'Not authenticated.'];
        }

        return assignManuallySubscription($id, $owner->id, $useTrial);
    }
}
if (!function_exists('assignManuallySubscription')) {
    function assignManuallySubscription($id, $userId, bool $useTrial = false)
    {
        $owner = User::find($userId);
        $subscription = Subscription::find($id);
        if (! $owner) {
            return [
                'is_success' => false,
                'error' => 'Organisation user not found.',
            ];
        }
        if ($subscription) {
            $owner->subscription = $subscription->id;
            $owner->subscription_expire_date = $subscription->calculateExpiryDate(Carbon::today(), $useTrial);
            $owner->is_active = 1;
            $owner->save();

            // Always scope to THIS owner's workspace ($owner->id), never Super Admin's parentId()!
            $users = User::where('parent_id', '=', $owner->id)
                ->whereNotIn('type', ['super admin', 'owner', 'trainee', 'trainer'])
                ->get();

            if ((int) $subscription->user_limit <= 0) {
                foreach ($users as $user) {
                    $user->is_active = 1;
                    $user->save();
                }
            } else {
                $userCount = 0;
                foreach ($users as $user) {
                    $userCount++;
                    $user->is_active = $userCount <= (int) $subscription->user_limit ? 1 : 0;
                    $user->save();
                }
            }

            return [
                'is_success' => true,
                'expire_date' => $owner->subscription_expire_date,
            ];
        } else {
            return [
                'is_success' => false,
                'error' => 'Subscription is deleted.',
            ];
        }
    }
}
if (!function_exists('smtpDetail')) {
    function smtpDetail($id)
    {
        $settings = emailSettings($id);

        $smtpDetail = config(
            [
                'mail.mailers.smtp.transport' => $settings['SERVER_DRIVER'],
                'mail.mailers.smtp.host' => $settings['SERVER_HOST'],
                'mail.mailers.smtp.port' => $settings['SERVER_PORT'],
                'mail.mailers.smtp.encryption' => $settings['SERVER_ENCRYPTION'],
                'mail.mailers.smtp.username' => $settings['SERVER_USERNAME'],
                'mail.mailers.smtp.password' => $settings['SERVER_PASSWORD'],
                'mail.from.address' => $settings['FROM_EMAIL'],
                'mail.from.name' => $settings['FROM_NAME'],
            ]
        );

        return $smtpDetail;
    }
}
if (!function_exists('trainerPrefix')) {
    function trainerPrefix()
    {
        $settings = settings();
        return $settings["trainer_number_prefix"];
    }
}

if (!function_exists('traineePrefix')) {
    function traineePrefix()
    {
        $settings = settings();
        return $settings["trainee_number_prefix"];
    }
}
if (!function_exists('invoicePrefix')) {
    function invoicePrefix()
    {
        $settings = settings();
        return $settings["invoice_number_prefix"];
    }
}
if (!function_exists('expensePrefix')) {
    function expensePrefix()
    {
        $settings = settings();
        return $settings["expense_number_prefix"];
    }
}
if (!function_exists('lockerPrefix')) {
    function lockerPrefix()
    {
        $settings = settings();
        return $settings["locker_number_prefix"];
    }
}

if (!function_exists('timeCalculation')) {
    function timeCalculation($startDate, $startTime, $endDate, $endTime)
    {
        $startdate = $startDate . ' ' . $startTime;
        $enddate = $endDate . ' ' . $endTime;

        $startDateTime = new DateTime($startdate);
        $endDateTime = new DateTime($enddate);

        $interval = $startDateTime->diff($endDateTime);
        $totalHours = $interval->h + $interval->i / 60;

        return number_format($totalHours, 2);
    }
}

if (!function_exists('setup')) {
    function setup()
    {
        $setupPath = storage_path() . "/installed";
        return $setupPath;
    }
}

if (!function_exists('userLoggedHistory')) {
    function userLoggedHistory()
    {
        $serverip = $_SERVER['REMOTE_ADDR'] ?? (function_exists('request') ? request()->ip() : null) ?? '127.0.0.1';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $data = [];
        try {
            $raw = @file_get_contents('http://ip-api.com/php/' . $serverip);
            $decoded = $raw ? @unserialize($raw, ['allowed_classes' => false]) : null;
            if (is_array($decoded)) {
                $data = $decoded;
            }
        } catch (\Throwable $e) {
            $data = [];
        }
        if (isset($data['status']) && $data['status'] == 'success') {
            $browser = new \WhichBrowser\Parser($userAgent);
            if ($browser->device->type == 'bot') {
                return redirect()->intended(RouteServiceProvider::HOME);
            }
            $referrerData = isset($_SERVER['HTTP_REFERER']) ? parse_url($_SERVER['HTTP_REFERER']) : null;
            $data['browser'] = $browser->browser->name ?? null;
            $data['os'] = $browser->os->name ?? null;
            $data['language'] = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? mb_substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2) : null;
            $data['device'] = User::getDevice($userAgent);
            $data['referrer_host'] = !empty($referrerData['host']);
            $data['referrer_path'] = !empty($referrerData['path']);
            $result = json_encode($data);
            $details = new LoggedHistory();
            $details->type = Auth::user()->type;
            $details->user_id = Auth::user()->id;
            $details->date = date('Y-m-d H:i:s');
            $details->Details = $result;
            $details->ip = $serverip;
            $details->parent_id = parentId();
            $details->save();
        }
    }
}
if (!function_exists('settingsById')) {

    function settingsById($userId)
    {
        $data = DB::table('settings');
        $data = $data->where('parent_id', $userId);
        $data = $data->get();
        $settings = settingsKeys();

        foreach ($data as $row) {
            $settings[$row->name] = $row->value;
        }

        config(
            [
                'captcha.secret' => $settings['recaptcha_key'],
                'captcha.sitekey' => $settings['recaptcha_secret'],
                'options' => [
                    'timeout' => 30,
                ],
            ]
        );

        return $settings;
    }
}
if (!function_exists('defaultTrainerCreate')) {
    function defaultTrainerCreate($id)
    {
        // Default Trainer role
        $trainerRoleData = [
            'name' => 'trainer',
            'parent_id' => $id,
        ];
        $systemTrainerRole = Role::create($trainerRoleData);
        // Default Trainer All Permissions
        $systemTrainerPermission = [
            ['name' => 'manage contact'],
            ['name' => 'create contact'],
            ['name' => 'edit contact'],
            ['name' => 'delete contact'],
            ['name' => 'manage note'],
            ['name' => 'create note'],
            ['name' => 'edit note'],
            ['name' => 'delete note'],
            ['name' => 'manage trainee'],
            ['name' => 'manage class'],
            ['name' => 'show class'],
            ['name' => 'manage workout'],
            ['name' => 'show workout'],
            ['name' => 'manage today workout'],
            ['name' => 'manage health update'],
            ['name' => 'show health update'],
            ['name' => 'manage attendance'],
            ['name' => 'manage today attendance'],
        ];
        $trainerPermissionNames = array_map(function ($permission) {
            return is_array($permission) ? ($permission['name'] ?? '') : (string) $permission;
        }, $systemTrainerPermission);
        foreach ($trainerPermissionNames as $permissionName) {
            if ($permissionName !== '') {
                \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
            }
        }
        $systemTrainerRole->givePermissionTo(array_values(array_filter($trainerPermissionNames)));
    }
}

if (!function_exists('defaultTraineeCreate')) {
    function defaultTraineeCreate($id)
    {
        // Default Trainee role
        $traineeRoleData = [
            'name' => 'trainee',
            'parent_id' => $id,
        ];
        $systemTraineeRole = Role::create($traineeRoleData);
        // Default Trainee All Permissions
        $systemTraineePermission = [
            ['name' => 'manage contact'],
            ['name' => 'create contact'],
            ['name' => 'edit contact'],
            ['name' => 'delete contact'],
            ['name' => 'manage note'],
            ['name' => 'create note'],
            ['name' => 'edit note'],
            ['name' => 'delete note'],
            ['name' => 'manage trainer'],
            ['name' => 'show trainer'],
            ['name' => 'manage class'],
            ['name' => 'show class'],
            ['name' => 'manage workout'],
            ['name' => 'show workout'],
            ['name' => 'manage today workout'],
            ['name' => 'manage health update'],
            ['name' => 'show health update'],
            ['name' => 'manage attendance'],
        ];
        $traineePermissionNames = array_map(function ($permission) {
            return is_array($permission) ? ($permission['name'] ?? '') : (string) $permission;
        }, $systemTraineePermission);
        foreach ($traineePermissionNames as $permissionName) {
            if ($permissionName !== '') {
                \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
            }
        }
        $systemTraineeRole->givePermissionTo(array_values(array_filter($traineePermissionNames)));
    }
}


if (!function_exists('defaultTemplate')) {
    function defaultTemplate($id)
    {
        $templateData = [
            'user_create' =>
                [
                    'module' => 'user_create',
                    'name' => 'New User',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{new_user_name}', '{app_link}', '{username}', '{password}'],
                    'subject' => 'Welcome to {company_name}!',
                    'templete' => '
                <p><strong>Dear {new_user_name}</strong>,</p><p>&nbsp;</p><blockquote><p>Welcome to {company_name}! We are excited to have you on board and look forward to providing you with an exceptional experience.</p><p>We hope you enjoy your experience with us. If you have any feedback, feel free to share it with us.</p><p>&nbsp;</p><p>Your account details are as follows:</p><p><strong>App Link:</strong> <a href="{app_link}">{app_link}</a></p><p><strong>Username:</strong> {username}</p><p><strong>Password:</strong> {password}</p><p>&nbsp;</p><p>Thank you for choosing {company_name}!</p></blockquote><p>Best regards,</p><p>{company_name}</p><p>{company_email}</p>
            ',
                ],
            'trainer_create' =>
                [
                    'module' => 'trainer_create',
                    'name' => 'New Trainer',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{new_user_name}', '{app_link}', '{username}', '{password}'],
                    'subject' => 'Welcome to {company_name} – Your Trainer Account Details!',
                    'templete' => '
                <p><strong>Dear {new_user_name},</strong></p><p>&nbsp;</p><blockquote><p>Welcome to {company_name}! We are thrilled to have you as part of our trainer community. We are confident you will have a great experience with us, and we look forward to supporting you in your journey.</p><p>If you have any questions or need assistance, our team is here to help. Please do not hesitate to reach out.</p><p>&nbsp;</p><p>Your account details are as follows:</p><p><strong>App Link:</strong> <a href="{app_link}" target="_blank">{app_link}</a></p><p><strong>Username:</strong> {username}</p><p><strong>Password:</strong> {password}</p><p>&nbsp;</p><p>Once logged in, you will be able to manage your trainer profile and access all the tools you need to succeed.</p>    <p>&nbsp;</p><p>Thank you for choosing {company_name}. We are excited to have you on board!</p></blockquote><p>Best regards,</p><p><strong>{company_name}</strong></p><p>{company_email}</p><p>{company_phone_number}</p><p>{company_address}</p><p>&nbsp;</p>
            ',
                ],
            'trainee_create' =>
                [
                    'module' => 'trainee_create',
                    'name' => 'New Trainee',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{new_user_name}', '{app_link}', '{username}', '{password}', '{membership}', '{membership_start_date}', '{trainer}'],
                    'subject' => 'Welcome to {company_name} – Your Trainee Account Details!',
                    'templete' => '
            <p><strong>Dear {new_user_name},</strong></p><p>&nbsp;</p><blockquote><p>Welcome to {company_name}! We are excited to have you join our community. Whether you are here to improve your skills, meet your fitness goals, or simply explore, we are committed to providing you with an exceptional experience.</p><p>If you have any questions or need assistance, please do not hesitate to reach out. Our team is here to support you every step of the way!</p><p>&nbsp;</p><p>Your account details are as follows:</p><p><strong>App Link:</strong> <a href="{app_link}" target="_blank">{app_link}</a></p><p><strong>Username:</strong> {username}</p><p><strong>Password:</strong> {password}</p><p>&nbsp;</p><p><strong>Membership Plan:</strong> {membership}</p><p><strong>Membership Start Date:</strong> {membership_start_date}</p><p><strong>Assigned Trainer:</strong> {trainer}</p><p>&nbsp;</p><p>Once you log in, you will have access to all the tools you need to track your progress, interact with your trainer, and achieve your goals.</p><p>&nbsp;</p><p>Thank you for choosing {company_name}. We are excited to be a part of your journey and look forward to supporting you in achieving success!</p></blockquote><p>Best regards,</p><p><strong>{company_name}</strong></p><p>{company_email}</p><p>{company_phone_number}</p><p>{company_address}</p><p>&nbsp;</p>
            ',
                ],
            'trainer_assign' =>
                [
                    'module' => 'trainer_assign',
                    'name' => 'Trainer Assign',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{trainee_name}', '{membership}', '{membership_start_date}', '{trainer_name}'],
                    'subject' => 'New Trainee Assigned to You – {trainee_name}!',
                    'templete' => '
                <p><strong>Dear {trainer_name},</strong></p><p>&nbsp;</p><blockquote><p>We are excited to inform you that a new trainee has been assigned to you! Below are the details for your new trainee:</p><p><strong>Trainee Name:</strong> {trainee_name}</p><p><strong>Phone Number:</strong> {phone_number}</p><p><strong>Membership Plan:</strong> {membership}</p><p><strong>Membership Start Date:</strong> {membership_start_date}</p><p>&nbsp;</p><p>Please reach out to {new_user_name} to introduce yourself and begin the training journey together. If you need any additional information or support, feel free to contact us!</p><p>&nbsp;</p><p>Thank you for being a valued trainer at {company_name}. We appreciate your commitment to helping our trainees succeed!</p></blockquote><p>Best regards,</p><p><strong>{company_name}</strong></p><p>{company_email}</p><p>{company_phone_number}</p><p>{company_address}</p><p>&nbsp;</p>
            ',
                ],
            'new_classes' =>
                [
                    'module' => 'new_classes',
                    'name' => 'New Classes',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{class_name}', '{class_fees}', '{class_address}', '{class_schedule}'],
                    'subject' => 'New Classes Available at {company_name} – Join or Teach Today!',
                    'templete' => '

            <blockquote><p>We are thrilled to announce that {company_name} is offering new classes for you to explore and join! Whether you’re a trainee looking to enroll or a trainer preparing to teach, we have exciting opportunities for you.</p><p>&nbsp;</p><p><strong>Class Details:</strong></p><p><strong>Class Name:</strong> {class_name}</p><p><strong>Class Fees:</strong> {class_fees} {company_currency}</p><p><strong>Class Location:</strong> {class_address}</p><p><strong>Class Schedule:</strong>&nbsp;</p><p>{class_schedule}</p><p>&nbsp;</p><p><strong>If you are a trainee:</strong> To enroll in this class, please log in to your account and follow the instructions to reserve your spot.</p><p><strong>If you are a trainer:</strong> You’ve been assigned to teach this class, and we know your expertise will make it a great success! Please reach out to your trainees to get started and prepare for the sessions.</p><p>&nbsp;</p><p>We are excited to have you with us and look forward to supporting you on your journey. If you have any questions or need assistance, feel free to reach out to our team at any time!</p><p>&nbsp;</p><p>Thank you for being a part of {company_name}. We’re looking forward to seeing you in action, whether you’re learning or teaching!</p></blockquote><p>Best regards,</p><p><strong>{company_name}</strong></p><p>{company_email}</p><p>{company_phone_number}</p><p>{company_address}</p><p>&nbsp;</p>
            ',
                ],
            'workout_create' =>
                [
                    'module' => 'workout_create',
                    'name' => 'Workout Create',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{start_date}', '{end_date}', '{activity_report}'],
                    'subject' => 'New Workout Plan Created for You at {company_name}!',
                    'templete' => '
                <p>&nbsp;</p><blockquote><p>We’re excited to inform you that a personalized workout plan has been created for you at {company_name}! This program is designed to help you reach your fitness goals with the support and guidance you need.</p><p>Here are the details of your new workout plan:</p><p><strong>Workout Start Date:</strong> {start_date}</p><p><strong>Workout End Date:</strong> {end_date}</p><p>&nbsp;</p><p><strong>Activity Report:</strong></p><p>{activity_report}</p><p>&nbsp;</p><p>To get started, log in to your account and begin your workout journey. If you need any assistance or modifications to your workout plan, feel free to reach out to us at any time.</p><p>&nbsp;</p><p>We’re here to support you every step of the way. Thank you for choosing {company_name} – we can’t wait to see you succeed!</p></blockquote><p>Best regards,</p><p><strong>{company_name}</strong></p><p>{company_email}</p><p>{company_phone_number}</p><p>{company_address}</p><p>&nbsp;</p>

            ',
                ],
            'health_update' =>
                [
                    'module' => 'health_update',
                    'name' => 'Health Update',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{trainee_name}', '{measurement_date}', '{health_report}'],
                    'subject' => 'Health Update for {trainee_name} – {company_name}',
                    'templete' => '
                <p><strong>Dear {trainee_name},</strong></p>
            <p>&nbsp;</p>
            <blockquote>
                <p>We hope you are continuing to progress toward your health and fitness goals at {company_name}!</p>
                <p>Here is your most recent health update:</p>
                <p><strong>Measurement Date:</strong> {measurement_date}</p>
                <p>&nbsp;</p>

                <!-- Combined Measurement Report in one shortcode -->
                <p><strong>Your Latest Measurement Report:</strong></p>
                <p>{health_report}</p> <!-- This single shortcode will contain the full measurement report -->

                <p>&nbsp;</p>
                <p>We encourage you to track your progress and maintain consistency. If you need any adjustments or have questions about your health plan, our team is here to support you.</p>
                <p>&nbsp;</p>
                <p>If you haven’t updated your measurements recently, please remember to do so for a more accurate progress report and to ensure you’re on the right track.</p>
                <p>&nbsp;</p>
                <p>Thank you for trusting {company_name} to be part of your wellness journey. We’re excited to continue supporting you!</p>
            </blockquote>

            <p>Best regards,</p>
            <p><strong>{company_name}</strong></p>
            <p>{company_email}</p>
            <p>{company_phone_number}</p>
            <p>{company_address}</p>
            <p>&nbsp;</p>

            ',
                ],
            'attendance_create' =>
                [
                    'module' => 'attendance_create',
                    'name' => 'Create Attendance',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{user_name}', '{date}', '{check_in_time}', '{check_out_time}'],
                    'subject' => 'Attendance Record for {user_name} – {company_name}',
                    'templete' => '
                <p><strong>Dear {user_name},</strong></p>
                <p>&nbsp;</p>
                <blockquote>
                    <p>We would like to confirm that your attendance has been successfully recorded at {company_name}.</p>
                    <p>Here are the details of your attendance for today:</p>
                    <p><strong>Date:</strong> {date}</p>
                    <p><strong>Check-In Time:</strong> {check_in_time}</p>
                    <p><strong>Check-Out Time:</strong> {check_out_time}</p>
                    <p>&nbsp;</p>
                    <p>We hope this information is helpful for your records. If you notice any discrepancies or if you have any questions about your attendance, please feel free to reach out to us at {company_email} or {company_phone_number}.</p>
                    <p>&nbsp;</p>
                    <p>Thank you for being a part of {company_name}. We look forward to continuing to support you!</p>
                </blockquote>

                <p>Best regards,</p>
                <p><strong>{company_name}</strong></p>
                <p>{company_email}</p>
                <p>{company_phone_number}</p>
                <p>{company_address}</p>
                <p>&nbsp;</p>
            ',
                ],
            'invoice_create' =>
                [
                    'module' => 'invoice_create',
                    'name' => 'Create Invoice',
                    'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{user_name}', '{invoice_number}', '{invoice_date}', '{invoice_due_date}', '{amount}',],
                    'subject' => 'Invoice {invoice_number} from {company_name}',
                    'templete' => '
            <p><strong>Dear {user_name},</strong></p>
            <p>&nbsp;</p>
            <blockquote>
                <p>We hope you are doing well! This is to inform you that an invoice has been created for your recent transaction with {company_name}. Please find the details of your invoice below:</p>

                <p><strong>Invoice Number:</strong> {invoice_number}</p>
                <p><strong>Invoice Date:</strong> {invoice_date}</p>
                <p><strong>Invoice Due Date:</strong> {invoice_due_date}</p>
                <p><strong>Amount Due:</strong>{company_currency} {amount}</p>
                <p>&nbsp;</p>

                <p>We kindly request that you process this invoice by the due date mentioned above. If you have any questions or require further assistance, please do not hesitate to contact us at {company_email} or {company_phone_number}.</p>

                <p>&nbsp;</p>
                <p>Thank you for choosing {company_name}. We appreciate your business and look forward to continuing our relationship with you.</p>
            </blockquote>

            <p>Best regards,</p>
            <p><strong>{company_name}</strong></p>
            <p>{company_email}</p>
            <p>{company_phone_number}</p>
            <p>{company_address}</p>
            <p>&nbsp;</p>
            ',
                ],
            'locker_assign' => [
                'module' => 'locker_assign',
                'name' => 'Locker Assign',
                'short_code' => ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{user_name}', '{locker_id}'],
                'subject' => 'New Locker Assigned to You – {user_name}!',
                'templete' => '
                    <p><strong>Dear {user_name},</strong></p>
                    <p>We are pleased to inform you that locker <strong>#{locker_id}</strong> has been successfully assigned to you.</p>
                    <p>Please make sure to use the locker responsibly and Follow the rules to all locker usage guidelines provided by <strong>{company_name}</strong>.</p>
                    <p>If you have any questions or need assistance, feel free to contact us anytime.</p>
                    <p>Thank you for being a part of <strong>{company_name}</strong>!</p>

                    <p>Best regards,</p>
                    <p><strong>{company_name}</strong><br>
                    {company_email}<br>
                    {company_phone_number}<br>

                ',
            ],
        ];

        $createdTemplates = [];

        foreach ($templateData as $key => $value) {
            $template = new Notification();
            $template->module = $value['module'];
            $template->name = $value['name'];
            $template->subject = $value['subject'];
            $template->message = $value['templete'];
            $template->short_code = json_encode($value['short_code']);
            $template->enabled_email = 0;
            $template->parent_id = $id;
            $template->save();

            $createdTemplates[] = $template;
        }

        return $createdTemplates;
    }
}


if (!function_exists('sendEmail')) {
    function sendEmail($to, $datas)
    {
        $datas['settings'] = settings();
        try {
            emailSettings(parentId());
            Mail::to($to)->send(new TestMail($datas));
            return [
                'status' => 'success',
                'message' => __('Email successfully sent'),
            ];
        } catch (\Exception $e) {

            Log::info($e->getMessage());
            return [
                'status' => 'error',
                'message' => __('We noticed that the email settings have not been configured for this system. As a result, email-related functionalities may not work as expected. please add valide email smtp details first.')
            ];
        }
    }
}


if (!function_exists('commonEmailSend')) {
    function commonEmailSend($to, $datas)
    {
        $datas['settings'] = settings();
        try {
            if ($datas['module'] == 'owner_create') {
                emailSettings(1);
            } else {
                emailSettings(parentId());
            }
            Mail::to($to)->send(new Common($datas));
            return [
                'status' => 'success',
                'message' => __('Email successfully sent'),
            ];
        } catch (\Exception $e) {
            Log::info($e->getMessage());
            return [
                'status' => 'error',
                'message' => __('We noticed that the email settings have not been configured for this system. As a result, email-related functionalities may not work as expected. please add valide email smtp details first.')
            ];
        }
    }
}


if (!function_exists('emailSettings')) {
    function emailSettings($id)
    {
        $settingData = DB::table('settings')
            ->where('type', 'smtp')
            ->where('parent_id', $id)
            ->get();

        $result = [
            'FROM_EMAIL' => "",
            'FROM_NAME' => "",
            'SERVER_DRIVER' => "",
            'SERVER_HOST' => "",
            'SERVER_PORT' => "",
            'SERVER_USERNAME' => "",
            'SERVER_PASSWORD' => "",
            'SERVER_ENCRYPTION' => "",
        ];

        foreach ($settingData as $setting) {
            $result[$setting->name] = $setting->value;
        }

        // Apply settings dynamically
        config([
            'mail.default' => $result['SERVER_DRIVER'] ?? '',
            'mail.mailers.smtp.host' => $result['SERVER_HOST'] ?? '',
            'mail.mailers.smtp.port' => $result['SERVER_PORT'] ?? '',
            'mail.mailers.smtp.encryption' => $result['SERVER_ENCRYPTION'] ?? '',
            'mail.mailers.smtp.username' => $result['SERVER_USERNAME'] ?? '',
            'mail.mailers.smtp.password' => $result['SERVER_PASSWORD'] ?? '',
            'mail.from.name' => $result['FROM_NAME'] ?? '',
            'mail.from.address' => $result['FROM_EMAIL'] ?? '',
        ]);
        return $result;
    }
}


if (!function_exists('sendEmailVerification')) {
    function sendEmailVerification($to, $data)
    {
        $data['settings'] = emailSettings(1);
        try {
            Mail::to($to)->send(new EmailVerification($data));

            return [
                'status' => 'success',
                'message' => __('Email successfully sent'),
            ];
        } catch (\Exception $e) {
            Log::error('Email Sending Failed: ' . $e->getMessage());

            return [
                'status' => 'error',
                'message' => __('We noticed that the email settings have not been configured for this system. As a result, email-related functionalities may not work as expected. please contact the administrator to resolve this issue.')
            ];
            // return redirect()->back()->with('error', __(''));
        }
    }
}


if (!function_exists('MessageReplace')) {
    function MessageReplace($notification, $id = 0)
    {
        $return['subject'] = $notification->subject;
        $return['message'] = $notification->message;
        if (!empty($notification->password)) {
            $notification['password'] = $notification->password;
        }
        $settings = settings();
        if (!empty($notification)) {
            $search = [];
            $replace = [];
            if ($notification->module == 'user_create') {
                $user = User::find($id);
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{new_user_name}', '{app_link}', '{username}', '{password}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $user->name, env('APP_URL'), $user->email, $notification['password']];
            }
            if ($notification->module == 'trainer_create') {
                $user = User::find($id);
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{new_user_name}', '{app_link}', '{username}', '{password}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $user->name, env('APP_URL'), $user->email, $notification['password']];
            }
            if ($notification->module == 'trainee_create') {
                $user = User::find($id);
                $trainee = TraineeDetail::where('user_id', $user->id)->first();
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{new_user_name}', '{app_link}', '{username}', '{password}', '{membership}', '{membership_start_date}', '{trainer}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $user->name, env('APP_URL'), $user->email, $notification['password'], $trainee->membership->title, dateFormat($trainee->membership_start_date), $trainee->trainers->name];
            }
            if ($notification->module == 'trainer_assign') {
                $user = User::find($id);
                $trainee = TraineeDetail::where('user_id', $user->id)->first();
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{new_user_name}', '{membership}', '{membership_start_date}', '{trainer_name}', '{phone_number}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $user->name, $trainee->membership->title, dateFormat($trainee->membership_start_date), $trainee->trainers->name, $user->phone_number];
            }
            if ($notification->module == 'new_classes') {
                $class = Classes::find($id);
                $schedule = $notification->scheduleMessage;
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{class_name}', '{class_fees}', '{class_address}', '{class_schedule}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $class->title, $class->fees, $class->address, $schedule];
            }
            if ($notification->module == 'workout_create') {
                $workout = Workout::find($id);
                $activity = $notification->activity;
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{start_date}', '{end_date}', '{activity_report}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], dateFormat($workout->start_date), dateFormat($workout->end_date), $activity];
            }
            if ($notification->module == 'health_update') {
                $health = Health::find($id);
                $user = User::find($health->user_id);
                $result = $notification->result;
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{trainee_name}', '{measurement_date}', '{health_report}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $user->name, dateFormat($health->measurement_date), $result];
            }
            if ($notification->module == 'attendance_create') {
                $attendance = Attendance::find($id);
                $user = User::find($attendance->user_id);
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{user_name}', '{date}', '{check_in_time}', '{check_out_time}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $user->name, dateFormat($attendance->date), timeFormat($attendance->checked_in_time), timeFormat($attendance->checked_out_time)];
            }
            if ($notification->module == 'invoice_create') {
                $invoice = Invoice::find($id);
                $amount = InvoiceItem::where('invoice_id', $invoice->id)->sum('amount');
                $user = User::find($invoice->user_id);
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{user_name}', '{invoice_number}', '{invoice_date}', '{invoice_due_date}', '{amount}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $user->name, invoicePrefix() . $invoice->invoice_id, dateFormat($invoice->invoice_date), dateFormat($invoice->invoice_due_date), $amount];
            }
            if ($notification->module == 'locker_assign') {
                $assignLocker = AssignLocker::find($id);
                $locker = Locker::find($assignLocker->locker_id);
                $user = User::find($assignLocker->user_id);
                $search = ['{company_name}', '{company_email}', '{company_phone_number}', '{company_address}', '{company_currency}', '{user_name}', '{locker_id}'];
                $replace = [$settings['company_name'], $settings['company_email'], $settings['company_phone'], $settings['company_address'], $settings['CURRENCY_SYMBOL'], $user->name, lockerPrefix() . $locker->id];
            }
            $return['subject'] = str_replace($search, $replace, $notification->subject);
            $return['message'] = str_replace($search, $replace, $notification->message);
        }

        return $return;
    }
}


if (!function_exists('RoleName')) {
    function RoleName($permission_id = '0')
    {
        $retuen = '';
        $role_id_array = DB::table('role_has_permissions')->where('permission_id', $permission_id)->pluck('role_id');
        if (!empty($role_id_array)) {
            $role_id_array = DB::table('roles')->whereIn('id', $role_id_array)->pluck('name')->toArray();
            $retuen = implode(', ', $role_id_array);
        }

        return $retuen;
    }
}

if (!function_exists('HomePageSection')) {
    function HomePageSection()
    {
        $retuen = [
            [
                'title' => 'Header Menu',
                'section' => 'Section 0',
                'content' => '',
                'content_value' => '{"name":"Header Menu","menu_pages":["1","2"]}',
            ],
            [
                'title' => 'Banner',
                'section' => 'Section 1',
                'content_value' => '{"name":"Banner","section_enabled":"active","title":"mygym - Gym Management Tool","sub_title":"mygym system is a software solution designed to streamline and automate the administrative and operational tasks involved in running a fitness center or gym.","btn_name":"Get Started","btn_link":"#","section_footer_text":"Manage your business efficiently with our all-in-one solution designed for performance, security, and scalability.","section_main_image":{},"section_footer_image_path":"upload\/homepage\/banner_2.png","section_main_image_path":"upload\/homepage\/banner_1.png","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}',
                'content' => '
                <header id="home">
                    <div class="container">
                        <div class="row align-items-center justify-content-between">
                            <div class="col-lg-5 col-xl-4">
                                <h1 class="mt-sm-3 mb-sm-4 f-w-600 wow fadeInUp" data-wow-delay="0.2s">

                                    <span class="text-primary">mygym - Gym Management Tool</span>
                                </h1>
                                <h4 class="mb-sm-4 text-muted wow fadeInUp" data-wow-delay="0.4s">
                                    mygym system is a software solution designed to streamline and automate the administrative and operational tasks involved in running a fitness center or gym.
                                </h4>
                                <div class="my-3 my-xl-5 wow fadeInUp" data-wow-delay="0.6s">
                                    <a href="dashboard/index.html" class="btn btn-secondary me-2">' . __('Get Started') . '</a>

                                </div>
                                <div class="mb-4 mb-lg-0 d-inline-flex align-items-center wow fadeInUp" data-wow-delay="0.8s">
                                    <div class="flex-shrink-0">
                                        <div class="avtar avtar-l bg-light-secondary text-secondary">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="32"
                                                class="d-block" viewBox="0 0 118 94" role="img">
                                                <path fill-rule="evenodd" clip-rule="evenodd"
                                                    d="M24.509 0c-6.733 0-11.715 5.893-11.492 12.284.214 6.14-.064 14.092-2.066 20.577C8.943 39.365 5.547 43.485 0 44.014v5.972c5.547.529 8.943 4.649 10.951 11.153 2.002 6.485 2.28 14.437 2.066 20.577C12.794 88.106 17.776 94 24.51 94H93.5c6.733 0 11.714-5.893 11.491-12.284-.214-6.14.064-14.092 2.066-20.577 2.009-6.504 5.396-10.624 10.943-11.153v-5.972c-5.547-.529-8.934-4.649-10.943-11.153-2.002-6.484-2.28-14.437-2.066-20.577C105.214 5.894 100.233 0 93.5 0H24.508zM80 57.863C80 66.663 73.436 72 62.543 72H44a2 2 0 01-2-2V24a2 2 0 012-2h18.437c9.083 0 15.044 4.92 15.044 12.474 0 5.302-4.01 10.049-9.119 10.88v.277C75.317 46.394 80 51.21 80 57.863zM60.521 28.34H49.948v14.934h8.905c6.884 0 10.68-2.772 10.68-7.727 0-4.643-3.264-7.207-9.012-7.207zM49.948 49.2v16.458H60.91c7.167 0 10.964-2.876 10.964-8.281 0-5.406-3.903-8.178-11.425-8.178H49.948z"
                                                    fill="currentColor"></path>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5 class="mb-0 text-start">
                                            <b>Copyright 2025</b>
                                            © - mygym All rights reserved.
                                        </h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-7">
                                <div class="hero-image">
                                    <img src="assets/images/landing/img-header-main.svg" alt="image"
                                        class="img-fluid img-bg wow fadeInUp" data-wow-delay="0.5s" />
                                    <div class="img-widget-1">
                                        <img src="assets/images/landing/img-widget-1.svg" alt="image"
                                            class="img-fluid wow fadeInDown" data-wow-delay="0.6s" />
                                    </div>
                                    <div class="img-widget-2">
                                        <img src="assets/images/landing/img-widget-2.svg" alt="image"
                                            class="img-fluid wow fadeInDown" data-wow-delay="0.7s" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>',
            ],
            [
                'title' => 'OverView',
                'section' => 'Section 2',
                'content_value' => '{"name":"OverView","section_enabled":"active","Box1_title":"Customers","Box1_number":"500+","Box2_title":"Subscription Plan","Box2_number":"4+","Box3_title":"Language","Box3_number":"11+","section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"upload\/homepage\/OverView_1.svg","box_image_2_path":"upload\/homepage\/OverView_2.svg","box_image_3_path":"upload\/homepage\/OverView_3.svg","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}',
                'content' =>
                    '<section>
                    <div class="container">
                        <div class="row g-4">
                            <div class="col-md-6 col-lg-4">
                                <div class="card feature-card mb-0 bg-yellow-200">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <div class="avtar avtar-l">
                                                    <img src="assets/images/landing/img-feature-1.svg" alt="img"
                                                        class="img-fluid" />
                                                </div>
                                            </div>
                                            <div class="flex-grow-1 ms-3 text-end">
                                                <span class="h1 mb-0 d-block fw-semibold">150+</span>
                                                <span class="h5 mb-0 d-block">Components</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-4">
                                <div class="card feature-card mb-0 bg-blue-200">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <div class="avtar avtar-l">
                                                    <img src="assets/images/landing/img-feature-2.svg" alt="img"
                                                        class="img-fluid" />
                                                </div>
                                            </div>
                                            <div class="flex-grow-1 ms-3 text-end">
                                                <span class="h1 mb-0 d-block fw-semibold">8+</span>
                                                <span class="h5 mb-0 d-block">Application</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12 col-lg-4">
                                <div class="card feature-card mb-0 bg-purple-200">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <div class="avtar avtar-l">
                                                    <img src="assets/images/landing/img-feature-3.svg" alt="img"
                                                        class="img-fluid" />
                                                </div>
                                            </div>
                                            <div class="flex-grow-1 ms-3 text-end">
                                                <span class="h1 mb-0 d-block fw-semibold">100+</span>
                                                <span class="h5 mb-0 d-block">Pages</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>'
            ],
            [
                'title' => 'AboutUs',
                'section' => 'Section 3',
                'content_value' => '{"name":"AboutUs","section_enabled":"active","Box1_title":"Empower Your Business to Thrive with Us","Box1_info":"Unlock growth, streamline operations, and achieve success with our innovative solutions.","Box1_list":["Simplify and automate your business processes for maximum efficiency.","Receive tailored strategies to meet business needs and unlock potential.","Grow confidently with flexible solutions that adapt to your business needs.","Make smarter decisions with real-time analytics and performance tracking.","Rely on 24\/7 expert assistance to keep your business running smoothly."],"Box2_title":"Eliminate Paperwork, Elevate Productivity","Box2_info":"Simplify your operations with seamless digital solutions and focus on what truly matters.","Box2_list":["Replace manual paperwork with automated workflows.","Secure cloud storage lets you manage documents on the go.","Streamlined processes save time and reduce errors.","Keep your information safe with encrypted storage.","Reduce printing, storage, and administrative expenses.","Go green by minimizing paper use and waste."],"section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"upload\/homepage\/img-customize-1_Section 33_image_120250113052054am.png","Box2_image_path":"upload\/homepage\/img-customize-2_Section 33_image_220250113052054am.png","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}',
                'content' =>
                    '<section class="bg-body">
                        <div class="container">
                            <div class="row align-items-center g-4">
                                <div class="col-md-6 text-center mb-md-5">
                                    <img src="assets/images/landing/img-customize-1.svg" alt="img" class="img-fluid w-75" />
                                </div>
                                <div class="col-md-6">
                                    <h2 class="h1">Easy Developer Experience</h2>
                                    <p class="text-lg w-75 my-3 my-md-4">mygym has made it easy for developers of any skill level to
                                        use their product.</p>
                                    <ul class="list-unstyled customize-list">
                                        <li>
                                            <i class="ti ti-circle-check f-20 text-secondary"></i>
                                            A straightforward and simple folder structure.
                                        </li>
                                        <li>
                                            <i class="ti ti-circle-check f-20 text-secondary"></i>
                                            Code that is organized in a clear and logical manner.
                                        </li>
                                        <li>
                                            <i class="ti ti-circle-check f-20 text-secondary"></i>
                                            Setting up Typography and Color schemes is easy and effortless.
                                        </li>
                                        <li>
                                            <i class="ti ti-circle-check f-20 text-secondary"></i>
                                            Multiple layout options that can be easily adjusted.
                                        </li>
                                        <li>
                                            <i class="ti ti-circle-check f-20 text-secondary"></i>
                                            A theme that can be easily configured on a single page.
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <div class="row align-items-center g-4">
                                <div class="col-md-6">
                                    <h2 class="h1">Figma Design System</h2>
                                    <p class="text-lg w-75 my-3 my-md-4">
                                        Streamlining the development process and saving you time and effort in the initial design phase.
                                    </p>
                                    <ul class="list-unstyled customize-list">
                                        <li>
                                            <i class="ti ti-circle-check f-20 text-secondary"></i>
                                            Professional Kit for Designer
                                        </li>
                                        <li>
                                            <i class="ti ti-circle-check f-20 text-secondary"></i>
                                            Properly Organised Pages
                                        </li>
                                        <li>
                                            <i class="ti ti-circle-check f-20 text-secondary"></i>
                                            Dark/Light Design
                                        </li>
                                        <li>
                                            <i class="ti ti-circle-check f-20 text-secondary"></i>
                                            *Figma file included only in Plus & Extended Licenses.
                                        </li>
                                        <li>
                                            <i class="ti ti-circle-check f-20 text-secondary"></i>
                                            A theme that can be easily configured on a single page.
                                        </li>
                                    </ul>
                                </div>
                                <div class="col-md-6 text-center mb-md-5">
                                    <img src="assets/images/landing/img-customize-2.svg" alt="img" class="img-fluid w-75" />
                                </div>
                            </div>
                        </div>
                    </section>'
            ],
            [
                'title' => 'Offer',
                'section' => 'Section 4',
                'content_value' => '{"name":"Offer","section_enabled":"active","Sec4_title":"What Our Software Offers","Sec4_info":"Our software provides powerful, scalable solutions designed to streamline your business operations.","Sec4_box1_title":"User-Friendly Interface","Sec4_box1_enabled":"active","Sec4_box1_info":"Simplify operations with an intuitive and easy-to-use platform.","Sec4_box2_title":"End-to-End Automation","Sec4_box2_enabled":"active","Sec4_box2_info":"Automate repetitive tasks to save time and increase efficiency.","Sec4_box3_title":"Customizable Solutions","Sec4_box3_enabled":"active","Sec4_box3_info":"Tailor features to fit your unique business needs and workflows.","Sec4_box4_title":"Scalable Features","Sec4_box4_enabled":"active","Sec4_box4_info":"Grow your business with flexible solutions that scale with you.","Sec4_box5_title":"Enhanced Security","Sec4_box5_enabled":"active","Sec4_box5_info":"Protect your data with advanced encryption and security protocols.","Sec4_box6_title":"Real-Time Analytics","Sec4_box6_enabled":"active","Sec4_box6_info":"Gain actionable insights with live data tracking and reporting.","section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"upload\/homepage\/offers_1.svg","Sec4_box2_image_path":"upload\/homepage\/offers_2.svg","Sec4_box3_image_path":"upload\/homepage\/offers_3.svg","Sec4_box4_image_path":"upload\/homepage\/offers_4.svg","Sec4_box5_image_path":"upload\/homepage\/offers_5.svg","Sec4_box6_image_path":"upload\/homepage\/offers_6.svg","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}',
                'content' => '
                <section>
                    <div class="container">
                        <div class="row justify-content-center title">
                            <div class="col-md-9 col-lg-6 text-center">
                                <h2 class="h1">What does DRMS SaaS offer?</h2>
                                <p class="text-lg">
                                    DRMS SaaS is a reliable choice for your admin panel needs, offering a wide range of features to
                                    easily manage your backend panel
                                </p>
                            </div>
                        </div>
                        <div class="row g-4 text-center">
                            <div class="col-md-6 col-xl-4">
                                <img src="assets/images/landing/img-design-1.svg" alt="img" class="img-fluid" />
                                <h3 class="my-4 fw-semibold">Beautiful User Interface</h3>
                                <p>
                                    DRMS SaaS can improve the user experience of your web application by providing a clear and intuitive
                                    layout, and consistent look
                                    and feel.
                                </p>
                            </div>
                            <div class="col-md-6 col-xl-4">
                                <img src="assets/images/landing/img-design-2.svg" alt="img" class="img-fluid" />
                                <h3 class="my-4 fw-semibold">Time and Cost Savings</h3>
                                <p>
                                    DRMS SaaS can save developers time and effort by providing a pre-built user interface, allowing them
                                    to focus on other aspects of
                                    the project.
                                </p>
                            </div>
                            <div class="col-md-6 col-xl-4">
                                <img src="assets/images/landing/img-design-3.svg" alt="img" class="img-fluid" />
                                <h3 class="my-4 fw-semibold">Reduce Development Complexity</h3>
                                <p>DRMS SaaS simplifies admin panel development with easy theme setup and clear code with flexible
                                    layouts options.</p>
                            </div>
                            <div class="col-md-6 col-xl-4">
                                <img src="assets/images/landing/img-design-4.svg" alt="img" class="img-fluid" />
                                <h3 class="my-4 fw-semibold">Improved Scalability</h3>
                                <p>
                                    DRMS SaaS uses scalable technologies and resources to ensure that your admin panel remains efficient
                                    and effective as your needs
                                    evolve.
                                </p>
                            </div>
                            <div class="col-md-6 col-xl-4">
                                <img src="assets/images/landing/img-design-5.svg" alt="img" class="img-fluid" />
                                <h3 class="my-4 fw-semibold">Well-Documented and Supported</h3>
                                <p>
                                    With a range of resources including user guides, tutorials, and FAQs to help users understand
                                    and effectively use the DRMS SaaS.
                                </p>
                            </div>
                            <div class="col-md-6 col-xl-4">
                                <img src="assets/images/landing/img-design-6.svg" alt="img" class="img-fluid" />
                                <h3 class="my-4 fw-semibold">Performance Centric</h3>
                                <p>DRMS SaaS is a performance-centric dashboard template that is designed to deliver optimal performance
                                    for your admin panel.</p>
                            </div>
                        </div>
                    </div>
                </section>
                '
            ],
            [
                'title' => 'Pricing',
                'section' => 'Section 5',
                'content_value' => '{"name":"Pricing","section_enabled":"active","Sec5_title":"Flexible Pricing","Sec5_info":"Get started for free, upgrade later in our application.","section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}',
                'content' => '
                <section class="bg-body" id="pricing">
                    <div class="container">
                        <div class="row justify-content-center title">
                            <div class="col-md-9 col-lg-6 text-center">
                                <h2 class="h1">Affordable Pricing Based On Your Needs</h2>
                                <p class="text-lg">mygym has conceptul working apps like Chat, Inbox, E-commerce, Invoice,
                                    Kanban,and Calendar</p>
                            </div>
                        </div>
                        <div class="row text-center justify-content-center">
                            <!-- [ sample-page ] start -->
                            <div class="col-md-6 col-lg-4">
                                <div class="card price-card">
                                    <div class="card-body">
                                        <div class="price-icon">
                                            <i class="ti ti-motorbike bg-light-primary text-primary"></i>
                                        </div>
                                        <h2 class="mt-4">Standard</h2>
                                        <p class="mt-5">
                                            Create one end product for a client, transfer that end product to your client, charge
                                            them for your
                                            services. The license
                                            is then transferred to the client.
                                        </p>
                                        <div class="price-price">
                                            <sup>$</sup>
                                            69
                                            <span>/Lifetime</span>
                                        </div>
                                        <ul class="list-group list-group-flush product-list">
                                            <li class="list-group-item enable">One End Product</li>
                                            <li class="list-group-item enable">No attribution required</li>
                                            <li class="list-group-item">TypeScript</li>
                                            <li class="list-group-item">Figma Design Resources</li>
                                            <li class="list-group-item">Create Multiple Products</li>
                                            <li class="list-group-item">Create a SaaS Project</li>
                                            <li class="list-group-item">Resale Product</li>
                                            <li class="list-group-item">Separate sale of our UI Elements?</li>
                                        </ul>
                                        <a class="btn btn-outline-primary bg-light text-primary mt-4" href="#"
                                            role="button">Order Now</a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-4">
                                <div class="card price-card ">
                                    <div class="card-body">
                                        <div class="price-icon">
                                            <i class="ti ti-bus bg-light-primary text-primary"></i>
                                        </div>
                                        <h2 class="mt-4">Standard Plus</h2>
                                        <p class="mt-5">
                                            Create one end product for a client, transfer that end product to your client, charge
                                            them for your
                                            services. The license
                                            is then transferred to the client.
                                        </p>
                                        <div class="price-price">
                                            <sup>$</sup>
                                            129
                                            <span>/Lifetime</span>
                                        </div>
                                        <ul class="list-group list-group-flush product-list">
                                            <li class="list-group-item enable">One End Product</li>
                                            <li class="list-group-item enable">No attribution required</li>
                                            <li class="list-group-item enable">TypeScript</li>
                                            <li class="list-group-item enable">Figma Design Resources</li>
                                            <li class="list-group-item">Create Multiple Products</li>
                                            <li class="list-group-item">Create a SaaS Project</li>
                                            <li class="list-group-item">Resale Product</li>
                                            <li class="list-group-item">Separate sale of our UI Elements?</li>
                                        </ul>
                                        <a class="btn btn-outline-primary bg-light text-primary mt-4" href="#"
                                            role="button">Order Now</a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-lg-4">
                                <div class="card price-card">
                                    <div class="card-body">
                                        <div class="price-icon">
                                            <i class="ti ti-sailboat bg-light-primary text-primary"></i>
                                        </div>
                                        <h2 class="mt-4">Extended</h2>
                                        <p class="mt-5">
                                            You are licensed to use the CONTENT to create one end product for yourself or for one
                                            client (a “single
                                            application”), and
                                            the end product may be sold or distributed for free.
                                        </p>
                                        <div class="price-price">
                                            <sup>$</sup>
                                            599
                                            <span>/Lifetime</span>
                                        </div>
                                        <ul class="list-group list-group-flush product-list">
                                            <li class="list-group-item enable">One End Product</li>
                                            <li class="list-group-item enable">No attribution required</li>
                                            <li class="list-group-item enable">TypeScript</li>
                                            <li class="list-group-item enable">Figma Design Resources</li>
                                            <li class="list-group-item">Create Multiple Products</li>
                                            <li class="list-group-item enable">Create a SaaS Project</li>
                                            <li class="list-group-item">Resale Product</li>
                                            <li class="list-group-item">Separate sale of our UI Elements?</li>
                                        </ul>
                                        <a class="btn btn-outline-primary bg-light text-primary mt-4" href="#"
                                            role="button">Order Now</a>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </section>
                '
            ],
            [
                'title' => 'Core Features',
                'section' => 'Section 6',
                'content_value' => '{"name":"Core Features","section_enabled":"active","Sec6_title":"Core Features","Sec6_info":"Core Modules For Your Business","Sec6_Box_title":["Dashboard","Trainer","Trainee","Invoice Details","Expense"],"Sec6_Box_subtitle":["mygym system is a software solution designed to streamline and automate the administrative and operational tasks involved in running a fitness center or gym.","mygym system is a software solution designed to streamline and automate the administrative and operational tasks involved in running a fitness center or gym.","mygym system is a software solution designed to streamline and automate the administrative and operational tasks involved in running a fitness center or gym.","mygym system is a software solution designed to streamline and automate the administrative and operational tasks involved in running a fitness center or gym.","mygym system is a software solution designed to streamline and automate the administrative and operational tasks involved in running a fitness center or gym."],"Sec6_box_image":[{},{},{},{},{}],"section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec6_box0_image_path":"upload\/homepage\/1.png","Sec6_box1_image_path":"upload\/homepage\/2.png","Sec6_box2_image_path":"upload\/homepage\/3.png","Sec6_box3_image_path":"upload\/homepage\/4.png","Sec6_box4_image_path":"upload\/homepage\/5.png","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}',
                'content' => '
                <section class="bg-primary application-slider" id="features">
                    <div class="container">
                        <div class="row justify-content-center title">
                            <div class="col-md-9 col-lg-6 text-center">
                                <h2 class="h1">Explore Concenputal Apps</h2>
                                <p class="text-lg">mygym has conceptul working apps like Chat, Inbox, E-commerce, Invoice, Kanban,
                                    and Calendar</p>
                            </div>
                        </div>
                        <div class="row text-center justify-content-center">
                            <div class="col-11 col-md-9 col-lg-7 position-relative">
                                <div class="swiper app-slider">
                                    <div class="swiper-wrapper">
                                        <div class="swiper-slide">
                                            <img src="assets/images/landing/slider-light-1.png" alt="images"
                                                class="img-fluid" />
                                            <h3>
                                                Social Profile
                                                <i class="ti ti-link"></i>
                                            </h3>
                                            <p>Complete Social profile with all possible option</p>
                                        </div>
                                        <div class="swiper-slide">
                                            <img src="assets/images/landing/slider-light-2.png" alt="images"
                                                class="img-fluid" />
                                            <h3>
                                                Mail/Message App
                                                <i class="ti ti-link"></i>
                                            </h3>
                                            <p>Complete Mail/Message App with all possible option</p>
                                        </div>
                                        <div class="swiper-slide">
                                            <img src="assets/images/landing/slider-light-3.png" alt="images"
                                                class="img-fluid" />
                                            <h3>
                                                Mail/Message App
                                                <i class="ti ti-link"></i>
                                            </h3>
                                            <p>Complete Chat App with all possible option</p>
                                        </div>
                                        <div class="swiper-slide">
                                            <img src="assets/images/landing/slider-light-4.png" alt="images"
                                                class="img-fluid" />
                                            <h3>
                                                Kanban App
                                                <i class="ti ti-link"></i>
                                            </h3>
                                            <p>Complete Kanban App with all possible option</p>
                                        </div>
                                        <div class="swiper-slide">
                                            <img src="assets/images/landing/slider-light-5.png" alt="images"
                                                class="img-fluid" />
                                            <h3>
                                                Calendar App
                                                <i class="ti ti-link"></i>
                                            </h3>
                                            <p>Complete Calendar App with all possible option</p>
                                        </div>
                                        <div class="swiper-slide">
                                            <img src="assets/images/landing/slider-light-6.png" alt="images"
                                                class="img-fluid" />
                                            <h3>
                                                Ecommerce App
                                                <i class="ti ti-link"></i>
                                            </h3>
                                            <p>Complete Ecommerce App with all possible option</p>
                                        </div>
                                    </div>
                                    <div class="swiper-button-next avtar">
                                        <i class="ti ti-chevron-right"></i>
                                    </div>
                                    <div class="swiper-button-prev avtar">
                                        <i class="ti ti-chevron-left"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                '
            ],
            [
                'title' => 'Testimonials',
                'section' => 'Section 7',
                'content_value' => '{"name":"Testimonials","section_enabled":"active","Sec7_title":"What Our Customers Say About Us","Sec7_info":"We\u2019re proud of the impact our software has had on businesses just like yours. Hear directly from our customers about how our solutions have made a difference in their day-to-day operations","Sec7_box1_name":"Lenore Becker","Sec7_box1_tag":null,"Sec7_box1_Enabled":"active","Sec7_box1_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend ac, enim. Vestibulum rutrum, mi nec elementum vehicula, eros quam gravida nisl, id fringilla neque ante vel mi. Quisque ut nisi. Nulla porta dolor. Aenean tellus metus, bibendum sed, posuere ac, mattis non, nunc.","Sec7_box2_name":"Damian Morales","Sec7_box2_tag":"New","Sec7_box2_Enabled":"active","Sec7_box2_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend ac, enim. Vestibulum rutrum.","Sec7_box3_name":"Oleg Lucas","Sec7_box3_tag":null,"Sec7_box3_Enabled":"active","Sec7_box3_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend ac, enim. Vestibulum rutrum, mi nec elementum vehicula, eros quam gravida nisl, id fringilla neque ante vel mi. Quisque ut nisi. Nulla porta dolor. Aenean tellus metus, bibendum sed, posuere ac, mattis non, nunc.","Sec7_box4_name":"Jerome Mccoy","Sec7_box4_tag":null,"Sec7_box4_Enabled":"active","Sec7_box4_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend ac, enim. Vestibulum rutrum, mi nec elementum vehicula, eros quam gravida nisl, id fringilla neque ante vel mi. Quisque ut nisi. Nulla porta dolor. Aenean tellus metus, bibendum sed, posuere ac, mattis non, nunc.","Sec7_box5_name":"Rafael Carver","Sec7_box5_tag":null,"Sec7_box5_Enabled":"active","Sec7_box5_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend.","Sec7_box6_name":"Edan Rodriguez","Sec7_box6_tag":null,"Sec7_box6_Enabled":"active","Sec7_box6_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend ac, enim. Vestibulum rutrum, mi nec elementum vehicula, eros quam gravida nisl, id fringilla neque ante vel mi. Quisque ut nisi. Nulla porta dolor. Aenean tellus metus, bibendum sed, posuere ac, mattis non, nunc.","Sec7_box7_name":"Kalia Middleton","Sec7_box7_tag":null,"Sec7_box7_Enabled":"active","Sec7_box7_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend ac, enim. Vestibulum rutrum, mi nec elementum.","Sec7_box8_name":"Zenaida Chandler","Sec7_box8_tag":null,"Sec7_box8_Enabled":"active","Sec7_box8_review":"Aenean leo ligula, porttitor eu, consequat vitae, eleifend ac, enim. Vestibulum rutrum, mi nec elementum vehicula, eros quam gravida nisl, id fringilla neque ante vel mi. Quisque ut nisi. Nulla porta dolor. Aenean tellus metus, bibendum sed, posuere ac, mattis non, nunc.","section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"upload\/homepage\/review_1.png","Sec7_box2_image_path":"upload\/homepage\/review_2.png","Sec7_box3_image_path":"upload\/homepage\/review_3.png","Sec7_box4_image_path":"upload\/homepage\/review_4.png","Sec7_box5_image_path":"upload\/homepage\/review_5.png","Sec7_box6_image_path":"upload\/homepage\/review_6.png","Sec7_box7_image_path":"upload\/homepage\/review_7.png","Sec7_box8_image_path":"upload\/homepage\/review_8.png"}',
                'content' => '
                <section>
                    <div class="container">
                        <div class="row justify-content-center title">
                            <div class="col-md-9 col-lg-6 text-center">
                                <h2 class="h1">Testaments</h2>
                                <p class="text-lg">We are so grateful for your positive review and appreciate your support of our
                                    product</p>
                            </div>
                        </div>
                        <div class="testaments-cards">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="flex-shrink-0">
                                            <div class="avtar avtar-l">
                                                <img src="assets/images/user/avatar-1.jpg" alt="img"
                                                    class="img-fluid rounded-circle wid-40" />
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-2">
                                            <h4 class="mb-0">Nelu</h4>
                                            <h6 class="mb-0 text-primary">@Quality Support</h6>
                                        </div>
                                    </div>
                                    <p class="mb-0">
                                        This is a quality team with quality support. Number of available modules is incredible.
                                        Anytime I thought "oh I wish it had
                                        this" I was able to find exactly that already pre-made in the template.
                                    </p>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="flex-shrink-0">
                                            <div class="avtar avtar-l">
                                                <img src="assets/images/user/avatar-2.jpg" alt="img"
                                                    class="img-fluid rounded-circle wid-40" />
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-2">
                                            <h4 class="mb-0">Bente</h4>
                                            <h6 class="mb-0 text-primary">@Customer Support</h6>
                                        </div>
                                    </div>
                                    <p class="mb-0">
                                        Very good customer service! I liked the design and there was nothing wrong, but found out
                                        after testing that it did not
                                        quite match the functionality and overall design that I needed for my type of software. I
                                        therefore contacted customer
                                        service and it was no problem even though the deadline for refund had actually expired.
                                    </p>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="flex-shrink-0">
                                            <div class="avtar avtar-l">
                                                <img src="assets/images/user/avatar-3.jpg" alt="img"
                                                    class="img-fluid rounded-circle wid-40" />
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-2">
                                            <h4 class="mb-0">William</h4>
                                            <h6 class="mb-0 text-primary">@Code Quality</h6>
                                        </div>
                                    </div>
                                    <p class="mb-0">
                                        One of the better themes I have used. Beautiful and clean design. Also included a NextJS
                                        project. Ultimately it didnt work
                                        out for my specific use case, but this is a well organized theme. Definitely keeping it in
                                        mind for future projects.
                                    </p>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="flex-shrink-0">
                                            <div class="avtar avtar-l">
                                                <img src="assets/images/user/avatar-4.jpg" alt="img"
                                                    class="img-fluid rounded-circle wid-40" />
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-2">
                                            <h4 class="mb-0">Besart</h4>
                                            <h6 class="mb-0 text-primary">@Customizability</h6>
                                        </div>
                                    </div>
                                    <p class="mb-0">
                                        Very well written code and good structure. Very customizable and tons of nice components.
                                        Good documentation. Team is very
                                        responsive too
                                    </p>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="flex-shrink-0">
                                            <div class="avtar avtar-l">
                                                <img src="assets/images/user/avatar-5.jpg" alt="img"
                                                    class="img-fluid rounded-circle wid-40" />
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-2">
                                            <h4 class="mb-0">Dillon</h4>
                                            <h6 class="mb-0 text-primary">@Codebase</h6>
                                        </div>
                                    </div>
                                    <p class="mb-0">
                                        The project template is great, as well as the codebase. I am a backend developer, new to
                                        frontend and learning. So this
                                        template is turning out to be a great foundation...
                                    </p>
                                </div>
                            </div>

                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="flex-shrink-0">
                                            <div class="avtar avtar-l">
                                                <img src="assets/images/user/avatar-1.jpg" alt="img"
                                                    class="img-fluid rounded-circle wid-40" />
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-2">
                                            <h4 class="mb-0">Nelu</h4>
                                            <h6 class="mb-0 text-primary">@Quality Support</h6>
                                        </div>
                                    </div>
                                    <p class="mb-0">
                                        This is a quality team with quality support. Number of available modules is incredible.
                                        Anytime I thought "oh I wish it had
                                        this" I was able to find exactly that already pre-made in the template.
                                    </p>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="flex-shrink-0">
                                            <div class="avtar avtar-l">
                                                <img src="assets/images/user/avatar-2.jpg" alt="img"
                                                    class="img-fluid rounded-circle wid-40" />
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-2">
                                            <h4 class="mb-0">Bente</h4>
                                            <h6 class="mb-0 text-primary">@Customer Support</h6>
                                        </div>
                                    </div>
                                    <p class="mb-0">
                                        Very good customer service! I liked the design and there was nothing wrong, but found out
                                        after testing that it did not
                                        quite match the functionality and overall design that I needed for my type of software. I
                                        therefore contacted customer
                                        service and it was no problem even though the deadline for refund had actually expired.
                                    </p>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="flex-shrink-0">
                                            <div class="avtar avtar-l">
                                                <img src="assets/images/user/avatar-3.jpg" alt="img"
                                                    class="img-fluid rounded-circle wid-40" />
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-2">
                                            <h4 class="mb-0">William</h4>
                                            <h6 class="mb-0 text-primary">@Code Quality</h6>
                                        </div>
                                    </div>
                                    <p class="mb-0">
                                        One of the better themes I have used. Beautiful and clean design. Also included a NextJS
                                        project. Ultimately it didnt work
                                        out for my specific use case, but this is a well organized theme. Definitely keeping it in
                                        mind for future projects.
                                    </p>
                                </div>
                            </div>
                        </div>

                    </div>
                </section>
                '
            ],

            [
                'title' => 'Choose US',
                'section' => 'Section 8',
                'content_value' => '{"name":"Choose US","section_enabled":"active","Sec8_title":"Reason to Choose US","Sec8_box1_info":"Proven Expertise","Sec8_box2_info":"Customizable Solutions","Sec8_box3_info":"Seamless Integration","Sec8_box4_info":"Exceptional Support","Sec8_box5_info":"Scalable and Future-Proof","Sec8_box6_info":"Security You Can Trust","Sec8_box7_info":"User-Friendly Interface","Sec8_box8_info":"Innovation at Its Core","section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}',
                'content' => '
                <section class="bg-dark choose-section">
                    <div class="container">
                        <div class="row align-items-center">
                            <div class="col-md-9">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <h2 class="mb-0 text-white">Choose mygym for</h2>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <div class="swiper choose-slider">
                                            <div class="swiper-wrapper">
                                                <div class="swiper-slide">
                                                    <h2>Highly Responsive</h2>
                                                </div>
                                                <div class="swiper-slide">
                                                    <h2>Design Consistency</h2>
                                                </div>
                                                <div class="swiper-slide">
                                                    <h2>Effective Support</h2>
                                                </div>
                                                <div class="swiper-slide">
                                                    <h2>Standardization</h2>
                                                </div>
                                                <div class="swiper-slide">
                                                    <h2>Compatibility</h2>
                                                </div>
                                                <div class="swiper-slide">
                                                    <h2>Easy Customizability</h2>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 d-none d-md-block">
                                <img src="assets/images/landing/img-bg-hand.png" alt="img" class="img-fluid hand-img" />
                            </div>
                        </div>
                    </div>
                </section>
                '
            ],
            [
                'title' => 'FAQ',
                'section' => 'Section 9',
                'content_value' => '{"name":"FAQ","section_enabled":"active","Sec9_title":"Frequently Asked Questions (FAQ)","Sec9_info":"Please refer the Frequently ask question for your quick help","section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}',
                'content' => '
                <section class="frameworks-section" id="faqs">
                    <div class="container">
                        <div class="row justify-content-center title">
                            <div class="col-md-9 col-lg-6 text-center">
                                <h2 class="h1">FAQ</h2>
                                <p class="text-lg">Please refer the Frequently ask question for your quick help
                                </p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <div class="accordion accordion-flush" id="accordionFlushExample">
                                    <div class="accordion-item">
                                    <h2 class="accordion-header" id="flush-headingOne">
                                        <button class="accordion-button text-muted" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#flush-collapseOne" aria-expanded="false">
                                        <b>when do I need Extended License?</b>
                                        </button>
                                    </h2>
                                    <div id="flush-collapseOne" class="accordion-collapse collapse show"
                                        aria-labelledby="flush-headingOne" data-bs-parent="#accordionFlushExample">
                                        <div class="accordion-body text-muted">
                                        If your End Product which is sold - Then only your required Extended License. i.e. If you take
                                        subscription charges
                                        (monthly, yearly, etc...) from your end users in this case you required Extended License.
                                        </div>
                                    </div>
                                    </div>
                                    <div class="accordion-item">
                                    <h2 class="accordion-header" id="flush-headingTwo">
                                        <button class="accordion-button collapsed text-muted" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#flush-collapseTwo" aria-expanded="false" aria-controls="flush-collapseTwo">
                                        <b>What Support Includes?</b>
                                        </button>
                                    </h2>
                                    <div id="flush-collapseTwo" class="accordion-collapse collapse" aria-labelledby="flush-headingTwo"
                                        data-bs-parent="#accordionFlushExample">
                                        <div class="accordion-body text-muted">
                                        6 Months of Support Includes with 1 year of free updates. We are happy to solve your bugs, issue.
                                        </div>
                                    </div>
                                    </div>
                                    <div class="accordion-item">
                                    <h2 class="accordion-header" id="flush-headingThree">
                                        <button class="accordion-button collapsed text-muted" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#flush-collapseThree" aria-expanded="false" aria-controls="flush-collapseThree">
                                        <b>Is mygym Support Typescript?</b>
                                        </button>
                                    </h2>
                                    <div id="flush-collapseThree" class="accordion-collapse collapse" aria-labelledby="flush-headingThree"
                                        data-bs-parent="#accordionFlushExample">
                                        <div class="accordion-body text-muted">
                                        Yes, mygym Support the TypeScript and it is only available in Plus and Extended License.
                                        </div>
                                    </div>
                                    </div>
                                    <div class="accordion-item">
                                    <h2 class="accordion-header" id="flush-headingfour">
                                        <button class="accordion-button collapsed text-muted" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#flush-collapse-four" aria-expanded="false" aria-controls="flush-collapseThree">
                                        <b>Is there any Road map for mygym?</b>
                                        </button>
                                    </h2>
                                    <div id="flush-collapse-four" class="accordion-collapse collapse" aria-labelledby="flush-headingfour"
                                        data-bs-parent="#accordionFlushExample">
                                        <div class="accordion-body text-muted">
                                        mygym is our flagship React Dashboard Template and we always add the new features for the long
                                        run. You can check
                                        the Road map in Documentation.
                                        </div>
                                    </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                '
            ],
            [
                'title' => 'AboutUS - Footer',
                'section' => 'Section 10',
                'content_value' => '{"name":"AboutUS - Footer","section_enabled":"active","Sec10_title":"About mygym","Sec10_info":"mygym system is a software solution designed to streamline and automate the administrative and operational tasks involved in running a fitness center or gym.","section_footer_image_path":"","section_main_image_path":"","box_image_1_path":"","box_image_2_path":"","box_image_3_path":"","Box1_image_path":"","Box2_image_path":"","Sec4_box1_image_path":"","Sec4_box2_image_path":"","Sec4_box3_image_path":"","Sec4_box4_image_path":"","Sec4_box5_image_path":"","Sec4_box6_image_path":"","Sec7_box1_image_path":"","Sec7_box2_image_path":"","Sec7_box3_image_path":"","Sec7_box4_image_path":"","Sec7_box5_image_path":"","Sec7_box6_image_path":"","Sec7_box7_image_path":"","Sec7_box8_image_path":""}',
                'content' => '
                <footer class="bg-dark footer">
                    <div class="container">
                        <div class="row">
                            <div class="col-md-4 wow fadeInUp" data-wow-delay="0.2s">
                                <img src="assets/images/logo-white.svg" alt="image" class="img-fluid" />
                                <h4 class="my-3 text-white">About mygym</h4>
                                <p class="mb-4 text-white text-opacity-75">
                                    mygym system is a software solution designed to streamline and automate the administrative and operational tasks involved in running a fitness center or gym.
                                </p>
                            </div>
                            <div class="col-md-8">
                                <div class="row g-4">
                                    <div class="col-6 col-md-3 wow fadeInUp" data-wow-delay="0.6s">
                                        <h5 class="mb-3 mb-sm-4 text-white">Help</h5>
                                        <ul class="list-unstyled footer-link">
                                            <li><a href="#" target="_blank">Blog</a></li>
                                            <li><a href="#" target="_blank">Documentation</a>
                                            </li>
                                            <li><a href="#" target="_blank">Change
                                                    Log</a></li>
                                            <li><a href="#" target="_blank">Support</a></li>
                                        </ul>
                                    </div>
                                    <div class="col-6 col-md-3 wow fadeInUp" data-wow-delay="0.6s">
                                        <h5 class="mb-3 mb-sm-4 text-white">Store Help</h5>
                                        <ul class="list-unstyled footer-link">
                                            <li><a href="https://mui.com/store/license/" target="_blank">License</a></li>
                                            <li><a href="https://mui.com/store/customer-refund-policy/" target="_blank">Refund
                                                    Policy</a></li>
                                            <li>
                                                <a href="https://support.mui.com/hc/en-us/sections/360002564979-For-customers"
                                                    target="_blank">Submit a Request</a>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="col-6 col-md-3 wow fadeInUp" data-wow-delay="0.6s">
                                        <h5 class="mb-3 mb-sm-4 text-white">mygym Eco-System</h5>
                                        <ul class="list-unstyled footer-link">
                                            <li><a href="#" target="_blank">Bootstrap 5</a></li>
                                            <li><a href="#" target="_blank">Angular</a></li>
                                            <li><a href="#" target="_blank">CodeIgniter</a></li>
                                            <li><a href="#" target="_blank">.Net</a></li>
                                            <li>
                                                <a href="/" target="_blank">
                                                    Shopify
                                                    <div><span class="badge bg-light-primary ms-2">Upcoming</span></div>
                                                </a>
                                            </li>
                                            <li><a href="#" target="_blank">Vuetify 3</a></li>
                                            <li><a href="#" target="_blank">Full Stack</a></li>
                                            <li><a href="#" target="_blank">Django</a></li>
                                            <li><a href="#" target="_blank">Flask</a></li>
                                        </ul>
                                    </div>
                                    <div class="col-6 col-md-3 wow fadeInUp" data-wow-delay="0.6s">
                                        <h5 class="mb-3 mb-sm-4 text-white">Free Versions</h5>
                                        <ul class="list-unstyled footer-link">
                                            <li><a href="#" target="_blank">Free React MUI</a>
                                            </li>
                                            <li><a href="#" target="_blank">Free Bootstrap 5</a>
                                            </li>
                                            <li><a href="#" target="_blank">Free Angular</a>
                                            </li>
                                            <li><a href="#" target="_blank">Free Django</a></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="sub-footer">
                        <div class="container">
                            <div class="row align-items-center">
                                <div class="col my-1 wow fadeInUp" data-wow-delay="0.4s">
                                    <p class="mb-0 text-white text-opacity-75">
                                        ' . __('Copyright') . ' ' . date('Y') . ' ' . env('APP_NAME') . '
                                    </p>
                                </div>
                                <div class="col-auto my-1">
                                    <ul class="list-inline footer-sos-link mb-0">
                                        <li class="list-inline-item wow fadeInUp" data-wow-delay="0.4s">
                                            <a href="#" class="link-primary">
                                                <svg class="pc-icon">
                                                    <use xlink:href="#custom-facebook"></use>
                                                </svg>
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </footer>
                '
            ],
        ];

        foreach ($retuen as $key => $value) {
            $HomePage = new HomePage();
            $HomePage->title = $value['title'];
            $HomePage->content = $value['content'];
            $HomePage->section = $value['section'];
            if (!empty($value['content_value'])) {
                $HomePage->content_value = $value['content_value'];
            }
            $HomePage->enabled = 1;
            $HomePage->parent_id = 1;
            $HomePage->save();
        }
        return '';
    }
}

if (!function_exists('CustomPage')) {
    function CustomPage()
    {
        $retuen = [
            [
                'title' => 'Privacy Policy',
                'slug' => 'privacy_policy',
                'content' => "<h3><strong>1. Information We Collect</strong></h3><p>We may collect the following types of information from you:</p><h4><strong>a. Personal Information</strong></h4><ul><li>Name, email address, phone number, and other contact details.</li><li>Payment information (if applicable).</li></ul><h4><strong>b. Non-Personal Information</strong></h4><ul><li>Browser type, operating system, and device information.</li><li>Usage data, including pages visited, time spent, and other analytical data.</li></ul><h4><strong>c. Information You Provide</strong></h4><ul><li>Information you voluntarily provide when contacting us, signing up, or completing forms.</li></ul><h4><strong>d. Cookies and Tracking Technologies</strong></h4><ul><li>We use cookies, web beacons, and other tracking tools to enhance your experience and analyze usage patterns.</li></ul><h3><strong>2. How We Use Your Information</strong></h3><p>We use the information collected for the following purposes:</p><ul><li>To provide, maintain, and improve our Services.</li><li>To process transactions and send you confirmations.</li><li>To communicate with you, including responding to inquiries or providing updates.</li><li>To personalize your experience and deliver tailored content.</li><li>To comply with legal obligations and protect against fraud or misuse.</li></ul><h3><strong>3. How We Share Your Information</strong></h3><p>We do not sell your personal information. However, we may share your information with:</p><ul><li><strong>Service Providers:</strong> Third-party vendors who assist in providing our Services.</li><li><strong>Legal Authorities:</strong> When required to comply with legal obligations or protect our rights.</li><li><strong>Business Transfers:</strong> In the event of a merger, acquisition, or sale of assets, your information may be transferred.</li></ul><h3><strong>4. Data Security</strong></h3><p>We implement appropriate technical and organizational measures to protect your data against unauthorized access, disclosure, alteration, or destruction. However, no method of transmission or storage is 100% secure, and we cannot guarantee absolute security.</p><h3><strong>5. Your Rights</strong></h3><p>You have the right to:</p><ul><li>Access, correct, or delete your personal data.</li><li>Opt-out of certain data processing activities, including marketing communications.</li><li>Withdraw consent where processing is based on consent.</li></ul><p>To exercise your rights, please contact us at [contact email].</p><h3><strong>6. Third-Party Links</strong></h3><p>Our Services may contain links to third-party websites. We are not responsible for the privacy practices or content of these websites. Please review their privacy policies before engaging with them.</p><h3><strong>7. Children's Privacy</strong></h3><p>Our Services are not intended for children under the age of [13/16], and we do not knowingly collect personal information from them. If we become aware that a child has provided us with personal data, we will take steps to delete it.</p><h3><strong>8. Changes to This Privacy Policy</strong></h3><p>We may update this Privacy Policy from time to time. Any changes will be posted on this page with a revised 'Last Updated' date. Your continued use of the Services after such changes constitutes your acceptance of the new terms.</p><h3>&nbsp;</h3>"
            ],
            [
                'title' => 'Terms & Conditions',
                'slug' => 'terms_conditions',
                'content' => "<h3><strong>1. Acceptance of Terms</strong></h3><p>By using our Services, you confirm that you are at least [18 years old or the legal age in your jurisdiction] and capable of entering into a binding agreement. If you are using our Services on behalf of an organization, you represent that you have the authority to bind that organization to these Terms.</p><h3><strong>2. Use of Services</strong></h3><p>You agree to use our Services only for lawful purposes and in accordance with these Terms. You must not:</p><ul><li>Violate any applicable laws or regulations.</li><li>Use our Services in a manner that could harm, disable, overburden, or impair them.</li><li>Attempt to gain unauthorized access to our systems or networks.</li><li>Transmit any harmful code, viruses, or malicious software.</li></ul><h3><strong>3. User Accounts</strong></h3><p>If you create an account with us, you are responsible for maintaining the confidentiality of your account credentials and for all activities that occur under your account. You agree to notify us immediately of any unauthorized use of your account or breach of security.</p><h3><strong>4. Intellectual Property</strong></h3><p>All content, trademarks, logos, and intellectual property associated with our Services are owned by [Your Company Name] or our licensors. You are granted a limited, non-exclusive, non-transferable license to access and use the Services for personal or authorized business purposes. Any unauthorized use, reproduction, or distribution is prohibited.</p><h3><strong>5. Payment and Billing</strong> (if applicable)</h3><p>If our Services involve payments:</p><ul><li>All fees are due at the time of purchase unless otherwise agreed.</li><li>We reserve the right to change pricing or introduce new fees with prior notice.</li><li>Refunds, if applicable, will be handled according to our [Refund Policy].</li></ul><h3><strong>6. Termination of Services</strong></h3><p>We reserve the right to suspend or terminate your access to our Services at our discretion, without prior notice, if:</p><ul><li>You breach these Terms.</li><li>We are required to do so by law.</li><li>Our Services are discontinued or altered.</li></ul><h3><strong>7. Limitation of Liability</strong></h3><p>To the fullest extent permitted by law:</p><ul><li>[Your Company Name] and its affiliates shall not be liable for any direct, indirect, incidental, or consequential damages resulting from your use of our Services.</li><li>Our liability is limited to the amount you paid, if any, for accessing our Services.</li></ul><h3><strong>8. Indemnification</strong></h3><p>You agree to indemnify and hold [Your Company Name], its affiliates, employees, and partners harmless from any claims, liabilities, damages, losses, or expenses arising from your use of the Services or violation of these Terms.</p><h3><strong>9. Modifications to Terms</strong></h3><p>We may update these Terms from time to time. Any changes will be effective immediately upon posting, and your continued use of the Services constitutes your acceptance of the revised Terms.</p>"
            ],
        ];
        foreach ($retuen as $key => $value) {
            $Page = new Page();
            $Page->title = $value['title'];
            $Page->slug = $value['slug'];
            $Page->content = $value['content'];
            $Page->enabled = 1;
            $Page->parent_id = 1;
            $Page->save();
        }


        $FAQ_retuen = [
            [
                'question' => 'What features does your software offer?',
                'description' => 'Our software provides a range of features including automation tools, real-time analytics, cloud-based access, secure data storage, seamless integrations, and customizable solutions tailored to your business needs.',
            ],
            [
                'question' => 'Is your software easy to use?',
                'description' => 'Yes! Our platform is designed to be user-friendly and intuitive, so your team can get started quickly without a steep learning curve.',
            ],
            [
                'question' => 'Can I integrate your software with my existing systems?',
                'description' => 'Absolutely! Our software is built to easily integrate with your current tools and systems, making the transition seamless and efficient.',
            ],
            [
                'question' => 'Is customer support available?',
                'description' => 'Yes! We offer 24/7 customer support. Our dedicated team is ready to assist you with any questions or issues you may have.',
            ],
            [
                'question' => 'Is my data secure with your software?',
                'description' => 'Yes. We use advanced encryption and data protection protocols to ensure your data is secure and private at all times.',
            ],
            [
                'question' => 'Can I customize the software to fit my business needs?',
                'description' => 'Yes! Our software is highly customizable to adapt to your unique workflows and requirements.',
            ],
            [
                'question' => 'What types of businesses can benefit from your software?',
                'description' => 'Our solutions are suitable for a wide range of industries, including retail, healthcare, finance, marketing, and more. We tailor our offerings to meet the specific needs of each business.',
            ],

            [
                'question' => 'Is there a free trial available?',
                'description' => 'Yes! We offer a free trial so you can explore the features and capabilities of our software before committing.',
            ],

            [
                'question' => 'Do I need technical expertise to use the software?',
                'description' => 'Not at all. Our software is designed for users of all skill levels. Plus, our support team is available to guide you through any setup or usage questions.',
            ],

            [
                'question' => 'How often is the software updated?',
                'description' => 'We regularly release updates to improve features, security, and overall performance, ensuring that you always have access to the latest technology.',
            ],
        ];
        foreach ($FAQ_retuen as $key => $FAQ_value) {
            $FAQs = new FAQ();
            $FAQs->question = $FAQ_value['question'];
            $FAQs->description = $FAQ_value['description'];
            $FAQs->enabled = 1;
            $FAQs->parent_id = 1;
            $FAQs->save();
        }
        return '';
    }
}
if (!function_exists('DefaultCustomPage')) {
    function DefaultCustomPage()
    {
        $return = Page::where('enabled', 1)->whereIn('id', [1, 2])->get();
        return $return;
    }
}

if (!function_exists('DefaultBankTransferPayment')) {
    function DefaultBankTransferPayment()
    {
        $bankArray = [
            'bank_transfer_payment' => 'off',
            'bank_name' => '',
            'bank_holder_name' => 'mygym',
            'bank_account_number' => '',
            'bank_ifsc_code' => '',
            'bank_other_details' => '',
        ];

        foreach ($bankArray as $key => $val) {
            \DB::table('settings')->updateOrInsert(
                ['name' => $key, 'parent_id' => 1],
                ['value' => $val, 'type' => 'payment']
            );
        }

        return '';
    }
}

if (!function_exists('QrCode2FA')) {
    function QrCode2FA()
    {
        $user = Auth::user();

        $google2fa = new Google2FA();

        // generate a secret
        $secret = $google2fa->generateSecretKey();

        // generate the QR code, indicating the address
        // of the web application and the user name
        // or email in this case
        $company = env('APP_NAME');
        if ($user->type != 'super admin') {
            $company = isset(settings()['company_name']) && !empty(settings()['company_name']) ? settings()['company_name'] : $company;
        }

        $qr_code = $google2fa->getQRCodeInline(
            $company,
            $user->email,
            $secret
        );

        // store the current secret in the session
        // will be used when we enable 2FA (see below)
        session(["2fa_secret" => $secret]);

        return $qr_code;
    }
}

if (!function_exists('authPage')) {
    function authPage($id)
    {

        $templateData = [
            'title' => [
                "Secure Access, Seamless Experience.",
                "Your Trusted Gateway to Digital Security.",
                "Fast, Safe & Effortless Login."
            ],
            'description' => [
                "Securely access your account with ease. Whether you're logging in, signing up, or resetting your password, we ensure a seamless and protected experience. Your data, your security, our priority.",
                "Fast, secure, and hassle-free authentication. Sign in with confidence and experience a seamless way to access your account—because your security matters.",
                "A seamless and secure way to access your account. Whether you're logging in, signing up, or recovering your password, we ensure your data stays protected at every step."
            ],
        ];

        $authPage = new AuthPage();
        $authPage->title = json_encode($templateData['title']);
        $authPage->description = json_encode($templateData['description']);
        $authPage->section = 1;
        $authPage->image = 'upload/images/1738239707.svg';
        $authPage->parent_id = $id;
        $authPage->save();

        $createdTemplates[] = $authPage;

        return $createdTemplates;
    }


}

if (!function_exists('NewPermission')) {
    function NewPermission()
    {
        $permissions = [
            ['name' => 'manage locker', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create locker', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit lokcer', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete locker', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'show locker', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create assign locker', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit assign locker', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage event type', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create event type', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit event type', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete event type', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'show event type', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage event', 'guard_name' => 'web', 'roles' => ['owner', 'trainer', 'trainee', 'manager']],
            ['name' => 'create event', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit event', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete event', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'show event', 'guard_name' => 'web', 'roles' => ['owner', 'tranier', 'trainee']],
            ['name' => 'manage nutrition schedule', 'guard_name' => 'web', 'roles' => ['owner', 'tranier', 'trainee', 'manager']],
            ['name' => 'craete nutrition schedule', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit nutrition schedule', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'show nutrition schedule', 'guard_name' => 'web', 'roles' => ['owner', 'manager' ,'tranier', 'trainee']],
            ['name' => 'delete nutrition schedule', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create bulk attendance', 'guard_name' => 'web', 'roles' => ['owner', 'manager', 'trainer']],
            ['name' => 'manage invoice', 'guard_name' => 'web', 'roles' => ['trainee']],
            ['name' => 'manage product', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create product', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'edit product', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'show product', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete product', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage product booking', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'create product booking', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'delete product booking', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            // mygym Automation Centre
            ['name' => 'manage whatsapp', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage email templates', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage automation', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
            ['name' => 'manage communication', 'guard_name' => 'web', 'roles' => ['owner', 'manager']],
        ];

        foreach ($permissions as $permData) {
            Permission::firstOrCreate([
                'name' => $permData['name'],
                'guard_name' => $permData['guard_name']
            ]);
        }

        $permissionsByRole = [];

        foreach ($permissions as $permData) {
            foreach ($permData['roles'] as $roleName) {
                $permissionsByRole[$roleName][] = $permData['name'];
            }
        }

        foreach ($permissionsByRole as $roleName => $permNames) {
            $roles = Role::where('name', $roleName)->get();

            foreach ($roles as $role) {
                $role->givePermissionTo($permNames);
            }
        }
        $types = [
            [
                'title' => 'Membership Fees',
                'type' => 'invoice',
                'parent_id' => 2,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'title' => 'Class Fees',
                'type' => 'invoice',
                'parent_id' => 2,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'title' => 'Product',
                'type' => 'invoice',
                'parent_id' => 2,
                'created_at' => now(),
                'updated_at' => now()
            ]
        ];

        foreach ($types as $typeData) {
            Type::firstOrCreate(
                [
                    'title' => $typeData['title'],
                    'type' => $typeData['type'],
                    'parent_id' => $typeData['parent_id']
                ],
                [
                    'created_at' => $typeData['created_at'],
                    'updated_at' => $typeData['updated_at']
                ]
            );
        }

        return true;
    }
}

if (!function_exists('gymMediaFilePath')) {
    function gymMediaFilePath(string $subDir, ?string $filename): ?string
    {
        if (empty($filename)) {
            return null;
        }

        $cleanSub = trim($subDir, '/');
        $cleanFile = ltrim($filename, '/');
        $candidates = [
            public_path('storage/' . $cleanSub . '/' . $cleanFile),
            storage_path('app/public/' . $cleanSub . '/' . $cleanFile),
            storage_path($cleanSub . '/' . $cleanFile),
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}

if (!function_exists('gymMediaUrl')) {
    function gymMediaUrl(string $subDir, ?string $filename): ?string
    {
        if (empty($filename)) {
            return null;
        }

        $cleanSub = trim($subDir, '/');
        $cleanFile = ltrim($filename, '/');
        $disk = config('filesystems.default', 'local');

        // When Cloudflare R2 or S3 is active, resolve directly from the CDN public URL
        if (in_array($disk, ['r2', 's3'], true)) {
            $baseUrl = rtrim((string) config("filesystems.disks.{$disk}.url", ''), '/');
            if ($baseUrl !== '') {
                return $baseUrl . '/' . $cleanSub . '/' . $cleanFile;
            }
            return \Illuminate\Support\Facades\Storage::disk($disk)->url($cleanSub . '/' . $cleanFile);
        }

        // Ensure the file is actually web-accessible under public/storage/ before returning a /storage URL
        $publicStorageFile = public_path('storage/' . $cleanSub . '/' . $cleanFile);
        if (is_file($publicStorageFile)) {
            $ver = @filemtime($publicStorageFile) ?: time();
            return asset(\Illuminate\Support\Facades\Storage::url($cleanSub . '/' . $cleanFile)) . '?v=' . $ver;
        }

        return null;
    }
}

if (!function_exists('gymLogoUrl')) {
    function gymLogoUrl(bool $preferLight = true): ?string
    {
        $candidates = $preferLight
            ? [getSettingsValByName('light_logo'), getSettingsValByName('company_logo')]
            : [getSettingsValByName('company_logo'), getSettingsValByName('light_logo')];

        foreach ($candidates as $file) {
            if (empty($file) || in_array(strtolower((string) $file), ['logo.png', 'light_logo.png', 'landing_logo.png', 'bengrid-logo.png'], true)) {
                continue;
            }
            $url = gymMediaUrl('upload/logo', $file);
            if ($url) {
                return $url;
            }
        }

        $defaultLogo = public_path('assets/images/brand/bengrid-logo.png');
        if (is_file($defaultLogo)) {
            return asset('assets/images/brand/bengrid-logo.png') . '?v=' . (@filemtime($defaultLogo) ?: 1);
        }

        return null;
    }
}

if (!function_exists('gymFaviconUrl')) {
    function gymFaviconUrl(): string
    {
        $configured = getSettingsValByName('company_favicon');
        if (!empty($configured) && !in_array(strtolower((string) $configured), ['favicon.png', 'bengrid-favicon.png'], true)) {
            $url = gymMediaUrl('upload/logo', $configured);
            if ($url) {
                return $url;
            }
        }

        $defaultFavicon = public_path('assets/images/brand/bengrid-favicon.png');
        if (is_file($defaultFavicon)) {
            return asset('assets/images/brand/bengrid-favicon.png') . '?v=' . (@filemtime($defaultFavicon) ?: 1);
        }

        return asset(\Illuminate\Support\Facades\Storage::url('upload/logo/' . ($configured ?: 'favicon.png')));
    }
}

if (!function_exists('gymOgImageUrl')) {
    function gymOgImageUrl(): string
    {
        $configured = trim((string) (getSettingsValByIdName(1, 'meta_seo_image') ?: getSettingsValByName('meta_seo_image')));
        if ($configured !== '') {
            $url = gymMediaUrl('upload/seo', $configured);
            if ($url) {
                return $url;
            }
        }

        $defaultOg = public_path('assets/images/brand/bengrid-og-preview.jpg');
        $ver = is_file($defaultOg) ? (@filemtime($defaultOg) ?: 1) : 1;

        return asset('assets/images/brand/bengrid-og-preview.jpg') . '?v=' . $ver;
    }
}

if (!function_exists('userAvatarHtml')) {
    function userAvatarHtml($user = null, string $sizeClass = 'gm-avatar-sm', ?string $genderOverride = null): string
    {
        $name = 'User';
        $profile = null;
        $gender = $genderOverride;

        if (is_object($user)) {
            $name = $user->name ?? 'User';
            $profile = $user->profile ?? null;
            if ($gender === null) {
                if (isset($user->gender) && !empty($user->gender)) {
                    $gender = $user->gender;
                } elseif (method_exists($user, 'traineeDetail') && $user->relationLoaded('traineeDetail') && $user->traineeDetail) {
                    $gender = $user->traineeDetail->gender ?? null;
                } elseif (method_exists($user, 'trainerDetail') && $user->relationLoaded('trainerDetail') && $user->trainerDetail) {
                    $gender = $user->trainerDetail->gender ?? null;
                } elseif (isset($user->traineeDetail) && $user->traineeDetail) {
                    $gender = $user->traineeDetail->gender ?? null;
                } elseif (isset($user->trainerDetail) && $user->trainerDetail) {
                    $gender = $user->trainerDetail->gender ?? null;
                }
            }
        } elseif (is_string($user) && !empty($user)) {
            $profile = $user;
        }

        $safeAlt = e($name);

        if (!empty($profile) && strtolower($profile) !== 'avatar.png') {
            $url = gymMediaUrl('upload/profile', $profile);
            if ($url) {
                return '<span class="gm-avatar ' . e($sizeClass) . '"><img src="' . e($url) . '" alt="' . $safeAlt . '" class="gm-avatar__img" loading="lazy"></span>';
            }
        }

        $normalizedGender = strtolower(trim((string) $gender));
        if ($normalizedGender === 'female' || $normalizedGender === 'f') {
            $variant = 'gm-avatar--female';
            // Female silhouette icon
            $svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<circle cx="12" cy="8.2" r="3.6"/>'
                . '<path d="M8.4 8.2c0 2.6-.7 4.2-1.6 5.1"/>'
                . '<path d="M15.6 8.2c0 2.6.7 4.2 1.6 5.1"/>'
                . '<path d="M6.2 19.5c.8-3.1 2.9-4.7 5.8-4.7s5 1.6 5.8 4.7"/>'
                . '</svg>';
        } elseif ($normalizedGender === 'male' || $normalizedGender === 'm') {
            $variant = 'gm-avatar--male';
            // Male silhouette icon
            $svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<circle cx="12" cy="8" r="3.7"/>'
                . '<path d="M5.5 19.5c.9-3.3 3.2-5 6.5-5s5.6 1.7 6.5 5"/>'
                . '</svg>';
        } else {
            $variant = 'gm-avatar--neutral';
            // Neutral user icon
            $svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<circle cx="12" cy="8" r="3.6"/>'
                . '<path d="M5.8 19.5c.8-3.2 3.1-4.8 6.2-4.8s5.4 1.6 6.2 4.8"/>'
                . '</svg>';
        }

        return '<span class="gm-avatar gm-avatar--icon ' . $variant . ' ' . e($sizeClass) . '" title="' . $safeAlt . '" aria-label="' . $safeAlt . '">' . $svg . '</span>';
    }
}

if (! function_exists('tenantHasFeature')) {
    function tenantHasFeature(string $featureKey): bool
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        if (! $user) {
            return true;
        }

        return $user->hasPackageFeature($featureKey);
    }
}

if (! function_exists('tenantEffectiveLimit')) {
    function tenantEffectiveLimit(string $limitKey): int
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        if (! $user) {
            return 0;
        }

        return $user->effectivePackageLimit($limitKey);
    }
}

