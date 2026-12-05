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
