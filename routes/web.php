<?php

use App\Http\Controllers\Admin\AdminAuditController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminEmailController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminUserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — CashBook One (Hostinger Shared Hosting)
| Domains:
| - Admin: https://admin-cashbook.barakwebsoft.com
| - API:   https://api-cashbook.barakwebsoft.com
|--------------------------------------------------------------------------
*/

// Root Entry Point Handling based on Request Host
Route::get('/', function (Request $request) {
    $host = $request->getHost();
    $apiDomain = config('app.api_domain', 'api-cashbook.barakwebsoft.com');

    // If request arrived via API subdomain, return API health check JSON
    if ($host === $apiDomain || str_starts_with($host, 'api-') || $request->is('api*')) {
        return response()->json([
            'success' => true,
            'message' => 'CashBook One API is operational',
            'data' => [
                'service' => 'CashBook One REST API',
                'version' => 'v1',
                'status' => 'healthy',
                'environment' => config('app.env'),
                'timestamp' => now()->toIso8601String(),
            ],
        ]);
    }

    // Default to Admin Dashboard
    return redirect()->route('admin.dashboard');
});

// Admin Route Group (canonical /admin prefix)
Route::prefix('admin')->group(function () {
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

        // Email Logs & SMTP Live Test
        Route::get('/email-logs', [AdminEmailController::class, 'index'])->name('admin.emails.index');
        Route::post('/email-logs/test', [AdminEmailController::class, 'sendTest'])->name('admin.emails.test');

        // Audit Logs
        Route::get('/audit-logs', [AdminAuditController::class, 'index'])->name('admin.audit.index');

        // System & Security Settings (Super Admin / Admin)
        Route::get('/settings', [AdminSettingController::class, 'index'])->name('admin.settings.index');
        Route::post('/settings', [AdminSettingController::class, 'update'])
            ->middleware('admin.role:super_admin')
            ->name('admin.settings.update');
    });
});

// Friendly aliases for top-level navigation on admin-cashbook.barakwebsoft.com
Route::get('/login', fn() => redirect()->route('admin.login'));
Route::get('/dashboard', fn() => redirect()->route('admin.dashboard'));
