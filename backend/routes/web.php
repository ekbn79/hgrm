<?php

use App\Http\Controllers\Web\Admin;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CaseController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\MapController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\SecurityController;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('locale', function (Request $request) {
    $locale = $request->validate(['locale' => ['required', 'in:'.implode(',', array_keys(SetLocale::LOCALES))]])['locale'];
    $request->session()->put('locale', $locale);
    $request->user()?->forceFill(['locale' => $locale])->save();

    return back();
})->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('two-factor', [AuthController::class, 'showTwoFactor'])->name('two-factor.challenge');
    Route::post('two-factor', [AuthController::class, 'twoFactor'])->middleware('throttle:login');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('password', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::post('password', [AuthController::class, 'changePassword'])->name('password.change.store');
    Route::view('help', 'help')->name('help');
    Route::get('security', [SecurityController::class, 'show'])->name('security');
    Route::post('security/two-factor', [SecurityController::class, 'enable'])->name('security.enable');
    Route::post('security/two-factor/disable', [SecurityController::class, 'disable'])->name('security.disable');
    Route::post('security/recovery-codes', [SecurityController::class, 'regenerateCodes'])->name('security.codes');

    Route::get('/', fn () => redirect()->route(auth()->user()->hasPermission('dashboard.view') ? 'dashboard' : 'cases.index'));
    Route::get('dashboard', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');
    Route::get('map', MapController::class)->middleware('permission:dashboard.view')->name('map');

    Route::get('cases', [CaseController::class, 'index'])->name('cases.index');
    Route::get('cases/export', [CaseController::class, 'export'])->middleware('permission:cases.export')->name('cases.export');
    Route::get('cases/create', [CaseController::class, 'create'])->middleware('permission:cases.create')->name('cases.create');
    Route::post('cases', [CaseController::class, 'store'])->middleware('permission:cases.create')->name('cases.store');
    Route::get('cases/{case}', [CaseController::class, 'show'])->name('cases.show');
    Route::get('cases/{case}/card', [CaseController::class, 'card'])->name('cases.card');
    Route::post('cases/{case}/actions', [CaseController::class, 'addAction'])->name('cases.actions.store');
    Route::post('cases/{case}/attachments', [CaseController::class, 'upload'])->name('cases.attachments.store');
    Route::get('cases/{case}/attachments/{attachment}', [CaseController::class, 'download'])->name('cases.attachments.show');
    Route::post('cases/{case}/{action}', [CaseController::class, 'transition'])
        ->whereIn('action', ['classify', 'refer', 'investigate', 'resolve', 'feedback', 'close', 'reopen', 'escalate'])->name('cases.transition');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::middleware('permission:reports.view')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
        Route::get('reports/custom', [ReportController::class, 'custom'])->name('reports.custom');
        Route::post('reports/saved', [ReportController::class, 'store'])->name('reports.saved.store');
        Route::get('reports/saved/{report}', [ReportController::class, 'show'])->name('reports.saved.show');
        Route::delete('reports/saved/{report}', [ReportController::class, 'destroy'])->name('reports.saved.destroy');
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('permission:users.manage')->group(function () {
            Route::resource('users', Admin\UserController::class)->except(['show', 'destroy']);
            Route::post('users/{user}/unlock', [Admin\UserController::class, 'unlock'])->name('users.unlock');
            Route::post('users/{user}/reset-password', [Admin\UserController::class, 'resetPassword'])->name('users.reset-password');
            Route::post('users/{user}/reset-two-factor', [Admin\UserController::class, 'resetTwoFactor'])->name('users.reset-two-factor');
        });
        Route::middleware('permission:roles.manage')->group(function () {
            Route::get('roles', [Admin\RoleController::class, 'index'])->name('roles.index');
            Route::put('roles', [Admin\RoleController::class, 'update'])->name('roles.update');
        });
        Route::middleware('permission:reference.manage')->group(function () {
            Route::get('reference', [Admin\ReferenceController::class, 'index'])->name('reference.index');
            Route::post('reference/case-types', [Admin\ReferenceController::class, 'storeCaseType'])->name('reference.case-types.store');
            Route::put('reference/case-types/{caseType}', [Admin\ReferenceController::class, 'updateCaseType'])->name('reference.case-types.update');
            Route::put('reference/programmes/{programme}', [Admin\ReferenceController::class, 'updateProgramme'])->name('reference.programmes.update');
            Route::put('reference/districts/{district}', [Admin\ReferenceController::class, 'updateDistrict'])->name('reference.districts.update');
            Route::post('reference/tas/import', [Admin\ReferenceController::class, 'importTas'])->name('reference.tas.import');
        });
        Route::middleware('permission:api_clients.manage')->group(function () {
            Route::get('api-clients', [Admin\ApiClientController::class, 'index'])->name('api-clients.index');
            Route::post('api-clients', [Admin\ApiClientController::class, 'store'])->name('api-clients.store');
            Route::post('api-clients/{apiClient}/toggle', [Admin\ApiClientController::class, 'toggle'])->name('api-clients.toggle');
            Route::post('api-clients/events/{event}/retry', [Admin\ApiClientController::class, 'retry'])->name('api-clients.retry');
        });
        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
        });
        Route::get('audit', [Admin\AuditController::class, 'index'])->middleware('permission:audit.view')->name('audit.index');
        Route::get('system', [Admin\SystemController::class, 'index'])->middleware('permission:system.monitor')->name('system.index');
    });
});
