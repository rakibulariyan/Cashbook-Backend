<?php

use App\Http\Controllers\Admin\AdminAuditController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminBusinessController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminEmailController;
use App\Http\Controllers\Admin\AdminPasswordController;
use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\AdminSecurityController;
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

// Forgot Password Flow (Email OTP)
Route::get('/forgot-password', [AdminAuthController::class, 'showForgotPasswordEmailForm'])->name('admin.password.request');
Route::post('/forgot-password', [AdminAuthController::class, 'sendResetOtp'])->name('admin.password.email');
Route::get('/forgot-password/verify', [AdminAuthController::class, 'showVerifyResetOtpForm'])->name('admin.password.verify');
Route::post('/forgot-password/verify', [AdminAuthController::class, 'verifyResetOtp'])->name('admin.password.verify.submit');
Route::post('/forgot-password/resend', [AdminAuthController::class, 'resendResetOtp'])->name('admin.password.resend');
Route::get('/forgot-password/reset', [AdminAuthController::class, 'showResetPasswordForm'])->name('admin.password.reset');
Route::post('/forgot-password/reset', [AdminAuthController::class, 'resetPassword'])->name('admin.password.update');

// Protected Admin Panel Routes
Route::middleware('admin.auth')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.root');
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

    // Profile Management
    Route::get('/profile', [AdminProfileController::class, 'index'])->name('admin.profile.index');
    Route::post('/profile', [AdminProfileController::class, 'update'])->name('admin.profile.update');
    Route::post('/profile/avatar', [AdminProfileController::class, 'uploadAvatar'])->name('admin.profile.avatar.upload');
    Route::delete('/profile/avatar', [AdminProfileController::class, 'removeAvatar'])->name('admin.profile.avatar.remove');
    Route::post('/profile/email/request-otp', [AdminProfileController::class, 'requestEmailChangeOtp'])->name('admin.profile.email.request-otp');
    Route::post('/profile/email/verify-otp', [AdminProfileController::class, 'verifyEmailChangeOtp'])->name('admin.profile.email.verify-otp');

    // Change Password (Authenticated Admin with Email OTP)
    Route::get('/profile/change-password', [AdminPasswordController::class, 'showChangePasswordForm'])->name('admin.profile.change-password');
    Route::post('/profile/change-password/send-otp', [AdminPasswordController::class, 'requestChangePasswordOtp'])->name('admin.profile.change-password.send-otp');
    Route::post('/profile/change-password', [AdminPasswordController::class, 'changePassword'])->name('admin.profile.change-password.update');

    // Security Settings & Device Session Management
    Route::get('/profile/security', [AdminSecurityController::class, 'index'])->name('admin.profile.security');
    Route::post('/profile/security/revoke-session', [AdminSecurityController::class, 'revokeSession'])->name('admin.profile.security.revoke-session');
    Route::post('/profile/security/revoke-other-sessions', [AdminSecurityController::class, 'revokeOtherSessions'])->name('admin.profile.security.revoke-other-sessions');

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
