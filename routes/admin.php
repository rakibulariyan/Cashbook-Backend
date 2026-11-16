<?php

use App\Http\Controllers\Admin\AdminAuditController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminBusinessController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminEmailController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminUserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Panel Routes — CashBook One
| Prefix: /admin (configured via bootstrap/app.php)
|--------------------------------------------------------------------------
*/

// Guest Admin Auth Routes
Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

// Protected Admin Panel Routes
Route::middleware('admin.auth')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.root');
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

    // User Management
    Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::get('/users/{id}', [AdminUserController::class, 'show'])->name('admin.users.show');
    Route::post('/users/{id}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('admin.users.toggle-status');

    // Business Management
    Route::get('/businesses', [AdminBusinessController::class, 'index'])->name('admin.businesses.index');
    Route::get('/businesses/{id}', [AdminBusinessController::class, 'show'])->name('admin.businesses.show');

    // Platform Settings & Security
    Route::get('/settings', [AdminSettingController::class, 'index'])->name('admin.settings.index');
    Route::post('/settings', [AdminSettingController::class, 'update'])
        ->middleware('admin.role:super_admin')
        ->name('admin.settings.update');

    // SMTP & Email Settings
    Route::get('/email-settings', [AdminSettingController::class, 'emailSettings'])->name('admin.email-settings.index');
    Route::post('/email-settings', [AdminSettingController::class, 'updateEmailSettings'])
        ->middleware('admin.role:super_admin')
        ->name('admin.email-settings.update');

    // Email Delivery Logs & Live SMTP Test
    Route::get('/email-logs', [AdminEmailController::class, 'index'])->name('admin.emails.index');
    Route::post('/email-logs/test', [AdminEmailController::class, 'sendTest'])->name('admin.emails.test');

    // Security Audit Logs
    Route::get('/audit-logs', [AdminAuditController::class, 'index'])->name('admin.audit.index');
});
