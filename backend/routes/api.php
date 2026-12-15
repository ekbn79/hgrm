<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CaseController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\LookupController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Channels\SmsController;
use App\Http\Controllers\Channels\UssdController;
use App\Http\Controllers\Channels\WhatsAppController;
use App\Http\Controllers\Interop\InteropCaseController;
use App\Http\Middleware\VerifyChannelToken;
use Illuminate\Support\Facades\Route;

/*
| Mobile / SPA API (Sanctum bearer tokens)
*/
Route::prefix('v1')->name('api.')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('auth.login');

    Route::middleware(['auth:sanctum', 'account.policy', 'throttle:api'])->group(function () {
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::post('auth/password', [AuthController::class, 'changePassword'])->name('auth.password');
        Route::post('devices', [AuthController::class, 'registerDevice']);

        Route::get('lookups', LookupController::class);
        Route::get('dashboard', DashboardController::class)->middleware('permission:dashboard.view');
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/read', [NotificationController::class, 'markRead']);

        Route::get('cases', [CaseController::class, 'index']);
        Route::post('cases', [CaseController::class, 'store']);
        Route::get('cases/{case}', [CaseController::class, 'show']);
        Route::post('cases/{case}/actions', [CaseController::class, 'addAction']);
        Route::post('cases/{case}/attachments', [CaseController::class, 'upload']);
        Route::post('cases/{case}/{action}', [CaseController::class, 'transition'])
            ->whereIn('action', ['classify', 'refer', 'investigate', 'resolve', 'feedback', 'close', 'reopen', 'escalate']);

        Route::post('sync/push', [SyncController::class, 'push']);
        Route::get('sync/pull', [SyncController::class, 'pull']);
    });
});

/*
| Interoperability API for programme MISs (API keys with scopes)
*/
Route::prefix('interop/v1')->middleware('throttle:interop')->group(function () {
    Route::get('reference', [InteropCaseController::class, 'reference'])->middleware('api.client:cases:read');
    Route::get('cases', [InteropCaseController::class, 'index'])->middleware('api.client:cases:read');
    Route::get('cases/{reference}', [InteropCaseController::class, 'show'])->middleware('api.client:cases:read');
    Route::post('cases', [InteropCaseController::class, 'store'])->middleware('api.client:cases:write');
    Route::post('cases/{reference}/updates', [InteropCaseController::class, 'addUpdate'])->middleware('api.client:cases:write');
    Route::post('cases/{reference}/resolve', [InteropCaseController::class, 'resolve'])->middleware('api.client:cases:write');
});

/*
| Citizen channels: USSD, two-way SMS, WhatsApp chatbot
*/
Route::prefix('channels')->middleware('throttle:channels')->group(function () {
    Route::post('ussd', UssdController::class)->middleware(VerifyChannelToken::class);
    Route::post('sms/inbound', SmsController::class)->middleware(VerifyChannelToken::class);
    Route::get('whatsapp/webhook', [WhatsAppController::class, 'verify']);
    Route::post('whatsapp/webhook', [WhatsAppController::class, 'receive']);
});
