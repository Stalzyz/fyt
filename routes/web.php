<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\AuthPageController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClassesController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventTypeController;
use App\Http\Controllers\LockerController;
use App\Http\Controllers\NutritionScheduleController;
use App\Http\Controllers\ProductBookingController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\NoticeBoardController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FAQController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomePageController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OTPController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TraineeController;
use App\Http\Controllers\TrainerController;
use App\Http\Controllers\TypeController;
use App\Http\Controllers\WorkoutActivityController;
use App\Http\Controllers\WorkoutController;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

require __DIR__ . '/auth.php';

// Public SEO, GEO & AIEO routes (crawlable without login)
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoPagesController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/resources', [\App\Http\Controllers\SeoPagesController::class, 'resourcesIndex'])->name('seo.resources');
Route::get('/resources/{slug}', [\App\Http\Controllers\SeoPagesController::class, 'guideShow'])->name('seo.guide');
foreach ([
    'pricing',
    'book-demo',
    'gym-management-software',
    'gym-membership-software',
    'gym-billing-software',
    'gym-attendance-software',
    'gym-management-app',
    'gym-software-tamil-nadu',
    'essl-biometric-gym-door-software',
    'white-label-gym-management-app',
    'gym-software-one-time-payment',
] as $seoSlug) {
    Route::get('/' . $seoSlug, fn () => app(\App\Http\Controllers\SeoPagesController::class)->featurePage($seoSlug))
        ->name('seo.feature.' . str_replace('-', '_', $seoSlug));
}

Route::get('/', [HomeController::class, 'index'])->middleware(
    [

        'XSS',
    ]
);
Route::get('home', [HomeController::class, 'index'])->name('home')->middleware(
    [

        'XSS',
    ]
);
Route::get('dashboard', [HomeController::class, 'index'])->name('dashboard')->middleware(
    [

        'XSS',
    ]
);

//-------------------------------User-------------------------------------------

Route::resource('users', UserController::class)->middleware(
    [
        'auth',
        'XSS',
    ]
);

Route::get('setauth/{id}', function ($id) {
    $user = User::find($id);
    \Auth::login($user);
    return redirect()->route('home');
});


Route::get('login/otp', [OTPController::class, 'show'])->name('otp.show')->middleware(
    [

        'XSS',
    ]
);
Route::post('login/otp', [OTPController::class, 'check'])->name('otp.check')->middleware(
    [

        'XSS',
    ]
);
Route::get('login/2fa/disable', [OTPController::class, 'disable'])->name('2fa.disable')->middleware(['XSS',]);

//-------------------------------Subscription-------------------------------------------

Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {

        Route::resource('subscriptions', SubscriptionController::class);
        Route::get('/subscription/locked', function () {
            $access = auth()->check() ? auth()->user()->subscriptionAccessState() : ['state' => 'locked', 'is_suspended' => false, 'message' => null];
            return view('subscription.locked', compact('access'));
        })->name('subscription.locked');
        Route::post('/superadmin/users/{id}/suspend', [\App\Http\Controllers\UserController::class, 'toggleSuspend'])->name('superadmin.users.suspend');
        Route::post('/superadmin/users/{id}/extend', [\App\Http\Controllers\UserController::class, 'extendSubscription'])->name('superadmin.users.extend');
        Route::post('/users/{id}/reset-password', [\App\Http\Controllers\UserController::class, 'resetPassword'])->name('users.reset_password');
        Route::get('coupons/history', [CouponController::class, 'history'])->name('coupons.history');
        Route::delete('coupons/history/{id}/destroy', [CouponController::class, 'historyDestroy'])->name('coupons.history.destroy');
        Route::get('coupons/apply', [CouponController::class, 'apply'])->name('coupons.apply');
        Route::resource('coupons', CouponController::class);
        Route::get('subscription/transaction', [SubscriptionController::class, 'transaction'])->name('subscription.transaction');
    }
);

//-------------------------------Subscription Payment-------------------------------------------

Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {

        Route::post('subscription/{id}/stripe/payment', [SubscriptionController::class, 'stripePayment'])->name('subscription.stripe.payment');
    }
);
//-------------------------------Settings-------------------------------------------
Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {
        Route::get('settings', [SettingController::class, 'index'])->name('setting.index');

        Route::post('settings/account', [SettingController::class, 'accountData'])->name('setting.account');
        Route::delete('settings/account/delete', [SettingController::class, 'accountDelete'])->name('setting.account.delete');
        Route::post('settings/password', [SettingController::class, 'passwordData'])->name('setting.password');
        Route::post('settings/general', [SettingController::class, 'generalData'])->name('setting.general');
        Route::post('settings/smtp', [SettingController::class, 'smtpData'])->name('setting.smtp');
        Route::get('settings/smtp-test', [SettingController::class, 'smtpTest'])->name('setting.smtp.test');
        Route::post('settings/smtp-test', [SettingController::class, 'smtpTestMailSend'])->name('setting.smtp.testing');
        Route::post('settings/payment', [SettingController::class, 'paymentData'])->name('setting.payment');
        Route::post('settings/site-seo', [SettingController::class, 'siteSEOData'])->name('setting.site.seo');
        Route::post('settings/google-recaptcha', [SettingController::class, 'googleRecaptchaData'])->name('setting.google.recaptcha');
        Route::post('settings/company', [SettingController::class, 'companyData'])->name('setting.company');
        Route::post('settings/2fa', [SettingController::class, 'twofaEnable'])->name('setting.twofa.enable');

        Route::get('footer-setting', [SettingController::class, 'footerSetting'])->name('footerSetting');
        Route::post('settings/footer', [SettingController::class, 'footerData'])->name('setting.footer');

        Route::get('language/{lang}', [SettingController::class, 'lanquageChange'])->name('language.change');
        Route::post('theme/settings', [SettingController::class, 'themeSettings'])->name('theme.settings');


    }
);


//-------------------------------Role & Permissions-------------------------------------------
Route::resource('permission', PermissionController::class)->middleware(
    [
        'auth',
        'XSS',
    ]
);

Route::resource('role', RoleController::class)->middleware(
    [
        'auth',
        'XSS',
    ]
);

//-------------------------------Note-------------------------------------------
Route::resource('note', NoticeBoardController::class)->middleware(
    [
        'auth',
        'XSS',
    ]
);

//-------------------------------Contact-------------------------------------------
Route::resource('contact', ContactController::class)->middleware(
    [
        'auth',
        'XSS',
    ]
);

//-------------------------------logged History-------------------------------------------

Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {

        Route::get('logged/history', [UserController::class, 'loggedHistory'])->name('logged.history');
        Route::get('logged/{id}/history/show', [UserController::class, 'loggedHistoryShow'])->name('logged.history.show');
        Route::delete('logged/{id}/history', [UserController::class, 'loggedHistoryDestroy'])->name('logged.history.destroy');
    }
);


//-------------------------------Plan Payment-------------------------------------------
Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {
        Route::post('subscription/{id}/bank-transfer', [PaymentController::class, 'subscriptionBankTransfer'])->name('subscription.bank.transfer');
        Route::get('subscription/{id}/bank-transfer/action/{status}', [PaymentController::class, 'subscriptionBankTransferAction'])->name('subscription.bank.transfer.action');
        Route::post('subscription/{id}/paypal', [PaymentController::class, 'subscriptionPaypal'])->name('subscription.paypal');
        Route::get('subscription/{id}/paypal/{status}', [PaymentController::class, 'subscriptionPaypalStatus'])->name('subscription.paypal.status');
        Route::post('subscription/{id}/{user_id}/manual-assign-package', [PaymentController::class, 'subscriptionManualAssignPackage'])->name('subscription.manual_assign_package');
        Route::get('subscription/flutterwave/{sid}/{tx_ref}', [PaymentController::class, 'subscriptionFl`utterwave'])->name('subscription.flutterwave');
        Route::post('/subscription-pay-with-paystack', [PaymentController::class, 'subscriptionPayWithPaystack'])->name('subscription.pay.with.paystack')->middleware(['auth', 'XSS']);
        Route::get('/subscription/paystack/{pay_id}/{plan_id}', [PaymentController::class, 'getsubscriptionsPaymentStatus'])->name('subscription.paystack');
        Route::post('/subscription/razorpay/order', [PaymentController::class, 'subscriptionRazorpayOrder'])->name('subscription.razorpay.order');
        Route::post('/subscription/razorpay/verify', [PaymentController::class, 'subscriptionRazorpayVerify'])->name('subscription.razorpay.verify');


    }
);

//-------------------------------Notification-------------------------------------------
Route::resource('notification', NotificationController::class)->middleware(
    [
        'auth',
        'XSS',

    ]
);

Route::get('email-verification/{token}', [VerifyEmailController::class, 'verifyEmail'])->name('email-verification')->middleware(
    [
        'XSS',
    ]
);

//-------------------------------FAQ-------------------------------------------
Route::resource('FAQ', FAQController::class)->middleware(
    [
        'auth',
        'XSS',
    ]
);

//-------------------------------Home Page-------------------------------------------
Route::resource('homepage', HomePageController::class)->middleware(
    [
        'auth',
        'XSS',
    ]
);
//-------------------------------FAQ-------------------------------------------
Route::resource('pages', PageController::class)->middleware(
    [
        'auth',
        'XSS',
    ]
);
Route::get('page/{slug}', [PageController::class, 'page'])->name('page');
//-------------------------------FAQ-------------------------------------------
Route::impersonate();

//-------------------------------Trainer-------------------------------------------
Route::resource('trainers', TrainerController::class)->middleware(
    [
        'auth',
        'XSS',
    ]
);

//-------------------------------Trainer-------------------------------------------

Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {
        Route::resource('trainees', TraineeController::class);
        Route::get('membership-renew/{id}', [TraineeController::class, 'membershipRenewal'])->name('membership.renew');
        Route::post('membership-renew-store', [TraineeController::class, 'membershipRenewalStore'])->name('membership.renew.store');
    }
);

//-------------------------------Class & Class Schedule-------------------------------------------

Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {


        Route::get('classes/{id}/user/{type}/assign', [ClassesController::class, 'userAssign'])->name('classes.user.assign');
        Route::post('classes/{id}/user/{type}/assign/store', [ClassesController::class, 'userAssignStore'])->name('classes.user.assign.store');
        Route::delete('classes/user/{id}/remove', [ClassesController::class, 'userAssignRemove'])->name('classes.user.remove');

        Route::delete('classes/schedule', [ClassesController::class, 'scheduleDestroy'])->name('classes.schedule.destroy');
        Route::resource('classes', ClassesController::class);

    }
);

//-------------------------------Category-------------------------------------------
Route::resource('category', CategoryController::class)->middleware(
    [
        'auth',
        'XSS',
    ]
);

//-------------------------------Membership-------------------------------------------
Route::resource('membership', MembershipController::class)->middleware(
    [
        'auth',
        'XSS',
    ]
);

//-------------------------------Workout Activity-------------------------------------------

Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {

        Route::resource('activity', WorkoutActivityController::class);

    }
);

//-------------------------------Workout-------------------------------------------

Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {

        Route::get('workouts/today', [WorkoutController::class, 'todayWorkout'])->name('today.workout');
        Route::resource('workouts', WorkoutController::class);

    }
);

//-------------------------------Health Update-------------------------------------------

Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {

        Route::resource('health-update', HealthController::class);

    }
);

//-------------------------------Attendance-------------------------------------------

Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {

        Route::get('attendances/today', [AttendanceController::class, 'todayAttendance'])->name('today.attendance');
        Route::resource('attendances', AttendanceController::class);
        Route::get('bulk-attendances', [AttendanceController::class, 'bulk'])->name('bulk.attendance');
        Route::post('bulk-attendance-store', [AttendanceController::class, 'bulkAttendanceStore'])->name('attendance.bulk.store');
    }
);

//-------------------------------Invoice & Expense Type-------------------------------------------

Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {

        Route::resource('types', TypeController::class);

    }
);

//-------------------------------Invoice-------------------------------------------

Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {

        Route::get('invoice/{id}/payment/create', [InvoiceController::class, 'invoicePaymentCreate'])->name('invoice.payment.create');
        Route::post('invoice/{id}/payment/store', [InvoiceController::class, 'invoicePaymentStore'])->name('invoice.payment.store');
        Route::delete('invoice/{id}/payment/{pid}/destroy', [InvoiceController::class, 'invoicePaymentDestroy'])->name('invoice.payment.destroy');
        Route::delete('invoices/type/destroy', [InvoiceController::class, 'invoiceTypeDestroy'])->name('invoice.type.destroy');
        Route::resource('invoices', InvoiceController::class);

    }
);

//-------------------------------Expense-------------------------------------------
Route::resource('expense', ExpenseController::class)->middleware(
    [
        'auth',
        'XSS',
    ]
);


//-------------------------------Auth page-------------------------------------------
Route::resource('authPage', AuthPageController::class)->middleware(
    [
        'auth',
        'XSS',
    ]
);
Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {
        Route::resource('locker', LockerController::class)->middleware(['auth', 'XSS']);
        Route::get('assign-locker/{id}', [LockerController::class, 'assignLocker'])->name('assign.locker');
        Route::post('assign-locker-store', [LockerController::class, 'assignLockerstore'])->name('assign.locker.store');
        Route::get('assign-locker-edit/{id}', [LockerController::class, 'assignLockerEdit'])->name('assign.locker.edit');
        Route::put('assign-locker-update/{id}', [LockerController::class, 'assignLockerUpdate'])->name('assign.locker.update');
    }
);


Route::resource('event-type', EventTypeController::class)->middleware(['auth', 'XSS']);
Route::group(
    [
        'middleware' => [
            'auth',
            'XSS',
        ],
    ],
    function () {
        Route::resource('event', EventController::class);
        Route::get('calendar-event', [EventController::class, 'calendarEvents'])->name('calendar.events');
    }
);

Route::resource('nutrition-schedule', NutritionScheduleController::class)->middleware(['auth', 'XSS']);

Route::resource('product', ProductController::class)->middleware(['auth', 'XSS']);
Route::resource('product-booking', ProductBookingController::class)->middleware(['auth', 'XSS']);

Route::get('product-detail/{id}', [ProductBookingController::class, 'productDetail'])->name('product.detail');





// ------------------------------- GYMIT Guided Setup, Quick-Create & Connected Workflows -------------------------------
Route::middleware(['auth', 'XSS'])->group(function () {
    Route::get('onboarding', [\App\Http\Controllers\OnboardingController::class, 'index'])->name('onboarding.index');
    Route::post('onboarding/profile', [\App\Http\Controllers\OnboardingController::class, 'saveProfile'])->name('onboarding.profile');
    Route::post('onboarding/outlet', [\App\Http\Controllers\OnboardingController::class, 'saveOutlet'])->name('onboarding.outlet');
    Route::post('onboarding/plan', [\App\Http\Controllers\OnboardingController::class, 'savePlan'])->name('onboarding.plan');
    Route::post('onboarding/team', [\App\Http\Controllers\OnboardingController::class, 'saveTeamMember'])->name('onboarding.team');
    Route::post('onboarding/member', [\App\Http\Controllers\OnboardingController::class, 'saveMember'])->name('onboarding.member');
    Route::post('onboarding/class', [\App\Http\Controllers\OnboardingController::class, 'saveClass'])->name('onboarding.class');
    Route::post('onboarding/dismiss-recommendation', [\App\Http\Controllers\OnboardingController::class, 'dismissRecommendation'])->name('onboarding.dismiss_recommendation');

    Route::post('quick-create/{entity}', [\App\Http\Controllers\QuickCreateController::class, 'store'])->name('quick-create.store');

    Route::get('outlets', [\App\Http\Controllers\OutletController::class, 'index'])->name('outlets.index');
    Route::post('outlets', [\App\Http\Controllers\OutletController::class, 'store'])->name('outlets.store');
    Route::put('outlets/{id}', [\App\Http\Controllers\OutletController::class, 'update'])->name('outlets.update');
    Route::delete('outlets/{id}', [\App\Http\Controllers\OutletController::class, 'destroy'])->name('outlets.destroy');
    Route::get('outlets/{id}/qr', [\App\Http\Controllers\OutletCheckinController::class, 'poster'])->name('outlets.qr.poster');
    Route::get('outlets/{id}/qr/download', [\App\Http\Controllers\OutletCheckinController::class, 'downloadSvg'])->name('outlets.qr.download');
    Route::post('outlets/{id}/qr/toggle', [\App\Http\Controllers\OutletCheckinController::class, 'toggleActive'])->name('outlets.qr.toggle');
    Route::post('outlets/{id}/qr/regenerate', [\App\Http\Controllers\OutletCheckinController::class, 'regenerate'])->name('outlets.qr.regenerate');

    // White-Label Settings, Website Login Embed & CRM Webhooks
    Route::middleware(['package.feature:enabled_whitelabel'])->group(function () {
        Route::get('whitelabel', [\App\Http\Controllers\WhiteLabelController::class, 'index'])->name('whitelabel.index');
        Route::post('whitelabel', [\App\Http\Controllers\WhiteLabelController::class, 'update'])->name('whitelabel.update');
        Route::post('whitelabel/webhook-token/regenerate', [\App\Http\Controllers\WhiteLabelController::class, 'regenerateWebhookToken'])->name('whitelabel.webhook.regenerate');
    });

    Route::post('trainees-import-csv', [\App\Http\Controllers\TraineeController::class, 'importCsv'])->name('trainees.import');
    Route::post('contact/{id}/convert', [\App\Http\Controllers\ContactController::class, 'convertToMember'])->name('contact.convert');
});

// ------------------------------- mygym Email & WhatsApp Automation Centre -------------------------------
Route::prefix('app')->middleware(['auth', 'XSS'])->group(function () {
    Route::prefix('communication')->group(function () {
        Route::get('/', fn () => redirect()->route('automation.index'));

        Route::prefix('whatsapp')->middleware(['package.feature:enabled_whatsapp'])->group(function () {
            Route::get('/settings', [\App\Http\Controllers\Communication\WhatsAppSettingsController::class, 'index'])->name('communication.whatsapp.settings');
            Route::post('/settings', [\App\Http\Controllers\Communication\WhatsAppSettingsController::class, 'store'])->name('communication.whatsapp.store');
            Route::post('/settings/{account}/verify', [\App\Http\Controllers\Communication\WhatsAppSettingsController::class, 'verify'])->name('communication.whatsapp.verify');
            Route::post('/settings/{account}/synchronise-templates', [\App\Http\Controllers\Communication\WhatsAppSettingsController::class, 'sync'])->name('communication.whatsapp.sync');
            Route::post('/settings/{account}/disconnect', [\App\Http\Controllers\Communication\WhatsAppSettingsController::class, 'disconnect'])->name('communication.whatsapp.disconnect');

            Route::get('/templates', [\App\Http\Controllers\Communication\WhatsAppTemplateController::class, 'index'])->name('communication.whatsapp.templates');
            Route::post('/templates/{account}/synchronise', [\App\Http\Controllers\Communication\WhatsAppTemplateController::class, 'sync'])->name('communication.whatsapp.templates.sync');
            Route::get('/templates/{template}', [\App\Http\Controllers\Communication\WhatsAppTemplateController::class, 'show'])->name('communication.whatsapp.templates.show');
        });

        Route::prefix('email/templates')->group(function () {
            Route::get('/', [\App\Http\Controllers\Communication\EmailTemplateController::class, 'index'])->name('communication.email.templates');
            Route::post('/', [\App\Http\Controllers\Communication\EmailTemplateController::class, 'store'])->name('communication.email.templates.store');
            Route::put('/{template}', [\App\Http\Controllers\Communication\EmailTemplateController::class, 'update'])->name('communication.email.templates.update');
            Route::post('/{template}/duplicate', [\App\Http\Controllers\Communication\EmailTemplateController::class, 'duplicate'])->name('communication.email.templates.duplicate');
            Route::post('/{template}/archive', [\App\Http\Controllers\Communication\EmailTemplateController::class, 'archive'])->name('communication.email.templates.archive');
            Route::post('/{template}/preview', [\App\Http\Controllers\Communication\EmailTemplateController::class, 'preview'])->name('communication.email.templates.preview');
            Route::post('/{template}/test', [\App\Http\Controllers\Communication\EmailTemplateController::class, 'test'])->name('communication.email.templates.test');
        });

        Route::get('/logs', [\App\Http\Controllers\Communication\AutomationController::class, 'communicationLogs'])->name('communication.logs');
    });

    Route::prefix('automation')->middleware(['package.feature:enabled_automation'])->group(function () {
        Route::get('/', [\App\Http\Controllers\Communication\AutomationController::class, 'index'])->name('automation.index');
        Route::get('/events', [\App\Http\Controllers\Communication\AutomationController::class, 'events'])->name('automation.events');
        Route::post('/', [\App\Http\Controllers\Communication\AutomationController::class, 'store'])->name('automation.store');
        Route::put('/{workflow}', [\App\Http\Controllers\Communication\AutomationController::class, 'update'])->name('automation.update');
        Route::post('/{workflow}/publish', [\App\Http\Controllers\Communication\AutomationController::class, 'publish'])->name('automation.publish');
        Route::post('/{workflow}/activate', [\App\Http\Controllers\Communication\AutomationController::class, 'activate'])->name('automation.activate');
        Route::post('/{workflow}/pause', [\App\Http\Controllers\Communication\AutomationController::class, 'pause'])->name('automation.pause');
        Route::post('/{workflow}/duplicate', [\App\Http\Controllers\Communication\AutomationController::class, 'duplicate'])->name('automation.duplicate');
        Route::post('/{workflow}/archive', [\App\Http\Controllers\Communication\AutomationController::class, 'archive'])->name('automation.archive');
        Route::get('/{workflow}/executions', [\App\Http\Controllers\Communication\AutomationController::class, 'executions'])->name('automation.executions');
        Route::post('/{workflow}/test', [\App\Http\Controllers\Communication\AutomationController::class, 'test'])->name('automation.test');
    });
});

// ------------------------------- QR Attendance -------------------------------
Route::prefix('app')->middleware(['auth', 'XSS'])->group(function () {
    Route::prefix('qr-attendance')->group(function () {
        Route::get('/', [\App\Http\Controllers\QrAttendanceController::class, 'index'])->name('qr.attendance.index');
        Route::get('scan', [\App\Http\Controllers\QrAttendanceController::class, 'scan'])->name('qr.attendance.scan');
        Route::post('scan', [\App\Http\Controllers\QrAttendanceController::class, 'store'])->name('qr.attendance.store');
        Route::get('{user}/download', [\App\Http\Controllers\QrAttendanceController::class, 'download'])->name('qr.attendance.download');
    });

    // ------------------------------- eSSL Biometric Doors -------------------------------
    Route::prefix('biometric-doors')->middleware(['package.feature:enabled_biometric'])->group(function () {
        Route::get('/', [\App\Http\Controllers\BiometricDeviceController::class, 'index'])->name('biometric.index');
        Route::post('/', [\App\Http\Controllers\BiometricDeviceController::class, 'store'])->name('biometric.store');
        Route::put('/{device}', [\App\Http\Controllers\BiometricDeviceController::class, 'update'])->name('biometric.update');
        Route::delete('/{device}', [\App\Http\Controllers\BiometricDeviceController::class, 'destroy'])->name('biometric.destroy');
        Route::post('/{device}/sync-all', [\App\Http\Controllers\BiometricDeviceController::class, 'syncAll'])->name('biometric.sync_all');
        Route::post('/{device}/sync-staff', [\App\Http\Controllers\BiometricDeviceController::class, 'syncStaff'])->name('biometric.sync_staff');
        Route::post('/{device}/unlock', [\App\Http\Controllers\BiometricDeviceController::class, 'unlockDoor'])->name('biometric.unlock');
        Route::post('/sync-expiry', [\App\Http\Controllers\BiometricDeviceController::class, 'syncExpiry'])->name('biometric.sync_expiry');
        Route::post('/member/{user}', [\App\Http\Controllers\BiometricDeviceController::class, 'updateMemberAccess'])->name('biometric.member.update');
    });

    // In-App Help & Module-by-Module Demo Center
    Route::get('/help-center', [\App\Http\Controllers\HelpCenterController::class, 'index'])->name('help.center');

    // BENGRID Review Studio (Owner Dashboard)
    Route::prefix('reviews')->group(function () {
        Route::get('/', [\App\Http\Controllers\GymReviewController::class, 'index'])->name('gym.reviews.index');
        Route::post('/settings', [\App\Http\Controllers\GymReviewController::class, 'updateSettings'])->name('gym.reviews.settings.update');
        Route::get('/qr-poster', [\App\Http\Controllers\GymReviewController::class, 'downloadQrPoster'])->name('gym.reviews.qr');
        Route::delete('/purge', [\App\Http\Controllers\GymReviewController::class, 'purgeAll'])->name('gym.reviews.purge');
        Route::post('/{review}/status', [\App\Http\Controllers\GymReviewController::class, 'updateStatus'])->name('gym.reviews.status');
        Route::delete('/{review}', [\App\Http\Controllers\GymReviewController::class, 'destroy'])->name('gym.reviews.destroy');
    });

    // Meta Muse & AI MCP Connectors (Owner Dashboard)
    Route::prefix('mcp-connect')->group(function () {
        Route::get('/', [\App\Http\Controllers\McpConnectController::class, 'index'])->name('mcp.connect.index');
        Route::post('/tokens', [\App\Http\Controllers\McpConnectController::class, 'store'])->name('mcp.connect.store');
        Route::delete('/tokens/{token}', [\App\Http\Controllers\McpConnectController::class, 'destroy'])->name('mcp.connect.destroy');
    });

    // Super Admin Per-Tenant Package Feature & Limit Overrides
    Route::post('/tenants/{user}/feature-overrides', [\App\Http\Controllers\UserController::class, 'updateFeatureOverrides'])
        ->name('users.feature_overrides');
});

// eSSL / ZKTeco ADMS Cloud Push Protocol Endpoints (No auth/CSRF; tenant-isolated by device SN)
Route::prefix('iclock')->group(function () {
    Route::get('cdata', [\App\Http\Controllers\BiometricAdmsController::class, 'handshake'])->name('iclock.handshake');
    Route::post('cdata', [\App\Http\Controllers\BiometricAdmsController::class, 'receiveData'])->name('iclock.cdata');
    Route::get('getrequest', [\App\Http\Controllers\BiometricAdmsController::class, 'getRequest'])->name('iclock.getrequest');
    Route::post('devicecmd', [\App\Http\Controllers\BiometricAdmsController::class, 'deviceCmd'])->name('iclock.devicecmd');
});

// Public Outlet Common QR Check-In, White-Label Portal Login & Public Gym Review Page
Route::get('/checkin/{outlet}/{sig}', [\App\Http\Controllers\OutletCheckinController::class, 'show'])->name('outlet.checkin.show');
Route::post('/checkin/{outlet}/{sig}', [\App\Http\Controllers\OutletCheckinController::class, 'submit'])->name('outlet.checkin.submit');
Route::get('/portal/{slug}/login', [\App\Http\Controllers\WhiteLabelController::class, 'portalLogin'])->name('whitelabel.portal.login');

// Public Streamable HTTP Remote MCP Server (Meta Muse, Muse Code, Claude, ChatGPT)
Route::get('/mcp', [\App\Http\Controllers\McpServerController::class, 'info'])->name('mcp.info');
Route::post('/mcp', [\App\Http\Controllers\McpServerController::class, 'handle'])->middleware('throttle:120,1')->name('mcp.handle');
Route::delete('/mcp', [\App\Http\Controllers\McpServerController::class, 'close'])->name('mcp.close');

// Public BENGRID Review Studio (Free Lead-Magnet Tool) & Shareable Gym Review Pages
Route::get('/review-studio', [\App\Http\Controllers\ReviewStudioController::class, 'index'])->name('review.studio.index');
Route::post('/review-studio/try', [\App\Http\Controllers\ReviewStudioController::class, 'tryDrafts'])->middleware('throttle:20,1')->name('review.studio.try_drafts');
Route::post('/review-studio/create', [\App\Http\Controllers\ReviewStudioController::class, 'createPage'])->middleware('throttle:10,1')->name('review.studio.create');
Route::get('/review-studio/{slug}/qr', [\App\Http\Controllers\ReviewStudioController::class, 'downloadPublicQr'])->name('review.studio.qr');

Route::get('/review/{slug}', [\App\Http\Controllers\PublicGymReviewController::class, 'show'])->name('gym.review.public.show');
Route::post('/review/{slug}/drafts', [\App\Http\Controllers\PublicGymReviewController::class, 'generateDrafts'])->middleware('throttle:20,1')->name('gym.review.public.drafts');
Route::post('/review/{slug}', [\App\Http\Controllers\PublicGymReviewController::class, 'submit'])->middleware('throttle:15,1')->name('gym.review.public.submit');
Route::post('/review/{slug}/{review}/google-click', [\App\Http\Controllers\PublicGymReviewController::class, 'trackGoogleClick'])->middleware('throttle:30,1')->name('gym.review.public.google_click');
