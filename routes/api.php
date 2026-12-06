<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Meta WhatsApp Cloud API webhooks. Public callback, signature-verified in controller. CSRF is not applicable to /api.
Route::get('/whatsapp/webhook', [\App\Http\Controllers\Communication\WhatsAppWebhookController::class, 'verify'])->name('whatsapp.webhook.verify');
Route::post('/whatsapp/webhook', [\App\Http\Controllers\Communication\WhatsAppWebhookController::class, 'receive'])->name('whatsapp.webhook.receive');

// CRM Incoming Webhooks (Custom Website Form, Meta Lead Ads, Google Ads Lead Form Extensions)
Route::match(['get', 'post', 'options'], '/crm/webhook/{orgId}/{token}', [\App\Http\Controllers\CrmWebhookController::class, 'website'])->name('api.crm.webhook.website');
Route::match(['get', 'post', 'options'], '/crm/webhook/{orgId}/{token}/meta', [\App\Http\Controllers\CrmWebhookController::class, 'meta'])->name('api.crm.webhook.meta');
Route::match(['post', 'options'], '/crm/webhook/{orgId}/{token}/google', [\App\Http\Controllers\CrmWebhookController::class, 'google'])->name('api.crm.webhook.google');

// Bengrid All-in-One Mobile App API (v1 — Laravel Sanctum Bearer Token)
Route::prefix('v1')->group(function () {
    Route::post('/login', [\App\Http\Controllers\Api\MobileApiController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [\App\Http\Controllers\Api\MobileApiController::class, 'logout']);
        Route::get('/me', [\App\Http\Controllers\Api\MobileApiController::class, 'me']);
        Route::get('/dashboard', [\App\Http\Controllers\Api\MobileApiController::class, 'dashboard']);
        Route::post('/checkin/qr', [\App\Http\Controllers\Api\MobileApiController::class, 'checkinQr']);
        Route::get('/member/records', [\App\Http\Controllers\Api\MobileApiController::class, 'memberRecords']);
        Route::get('/owner/members', [\App\Http\Controllers\Api\MobileApiController::class, 'ownerMembers']);
        Route::post('/owner/members', [\App\Http\Controllers\Api\MobileApiController::class, 'storeOwnerMember']);
        Route::get('/owner/plans', [\App\Http\Controllers\Api\MobileApiController::class, 'ownerPlans']);
        Route::get('/owner/enquiries', [\App\Http\Controllers\Api\MobileApiController::class, 'ownerEnquiries']);
        Route::post('/owner/enquiries', [\App\Http\Controllers\Api\MobileApiController::class, 'storeOwnerEnquiry']);
        Route::get('/owner/invoices', [\App\Http\Controllers\Api\MobileApiController::class, 'ownerInvoices']);
        Route::post('/owner/invoices/{id}/pay', [\App\Http\Controllers\Api\MobileApiController::class, 'payOwnerInvoice']);
        Route::post('/device-token', [\App\Http\Controllers\Api\MobileApiController::class, 'registerDeviceToken']);
        Route::put('/profile', [\App\Http\Controllers\Api\MobileApiController::class, 'updateProfile']);
        Route::post('/profile/password', [\App\Http\Controllers\Api\MobileApiController::class, 'changePassword']);
        Route::post('/owner/broadcast', [\App\Http\Controllers\Api\MobileApiController::class, 'ownerBroadcast']);

        // Phase 4: Full All-in-One Modules Hub API
        Route::get('/owner/members/{id}', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'memberDetail']);
        Route::post('/owner/members/{id}/renew', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'renewMember']);
        Route::get('/attendance/today', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'todayAttendance']);
        Route::post('/attendance/manual', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'manualCheckin']);
        Route::get('/owner/expenses', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'ownerExpenses']);
        Route::post('/owner/expenses', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'storeOwnerExpense']);
        Route::get('/classes-events', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'classesAndEvents']);
        Route::get('/health', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'healthRecords']);
        Route::post('/health', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'storeHealthRecord']);
        Route::get('/notices', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'notices']);
        Route::post('/notices', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'storeNotice']);
        Route::get('/owner/lockers', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'lockers']);
        Route::get('/products', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'products']);
        Route::get('/owner/reports', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'ownerReports']);
        Route::post('/owner/enquiries/{id}/status', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'updateEnquiryStatus']);
        Route::post('/owner/enquiries/{id}/convert', [\App\Http\Controllers\Api\MobileModulesApiController::class, 'convertEnquiry']);
    });
});
