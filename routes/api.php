<?php

use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\BusinessApiController;
use App\Http\Controllers\Api\V1\LedgerEntryApiController;
use App\Http\Controllers\Api\V1\PartyApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — CashBook One
| Unified Domain: https://cashbook.barakwebsoft.com/api
|--------------------------------------------------------------------------
*/

// Health Check Endpoint (JSON)
Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'status' => 'healthy',
        'service' => 'CashBook One API',
        'version' => '1.0.0',
        'domain' => 'cashbook.barakwebsoft.com',
        'timestamp' => now()->toIso8601String(),
    ]);
})->name('api.health');

$registerRoutes = function () {
    // Authentication Endpoints
    Route::prefix('auth')->group(function () {
        // Email OTP Flow
        Route::post('/email/request-otp', [AuthApiController::class, 'requestOtp']);
        Route::post('/email/verify-otp', [AuthApiController::class, 'verifyOtp']);
        Route::post('/email/resend-otp', [AuthApiController::class, 'resendOtp']);

        // Backward-compatible OTP Aliases
        Route::post('/otp/send', [AuthApiController::class, 'requestOtp']);
        Route::post('/otp/verify', [AuthApiController::class, 'verifyOtp']);

        // Google Sign-In Exchange
        Route::post('/google', [AuthApiController::class, 'google']);

        // Session Refresh
        Route::post('/refresh', [AuthApiController::class, 'refresh']);

        // Protected Auth Actions
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/logout', [AuthApiController::class, 'logout']);
        });
    });

    // Authenticated App Routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', function (Request $request) {
            $user = $request->user();
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'mobile' => $user->phone,
                    'phone' => $user->phone,
                    'email_verified' => !empty($user->email_verified_at),
                    'phone_verified' => !empty($user->phone_verified_at),
                    'avatar_url' => $user->avatar_url,
                    'active_business' => $user->activeBusiness(),
                ],
            ]);
        });

        // Onboarding & Business Profile
        Route::post('/onboarding/business', [BusinessApiController::class, 'createBusiness']);
        Route::get('/business/active', [BusinessApiController::class, 'getActiveBusiness']);

        // Party Management Endpoints
        Route::get('/parties', [PartyApiController::class, 'index']);
        Route::post('/parties', [PartyApiController::class, 'store']);
        Route::get('/parties/{party}', [PartyApiController::class, 'show']);
        Route::put('/parties/{party}', [PartyApiController::class, 'update']);
        Route::post('/parties/{party}/archive', [PartyApiController::class, 'archive']);
        Route::post('/parties/{party}/restore', [PartyApiController::class, 'restore']);

        // Ledger Entry Endpoints
        Route::get('/parties/{party}/entries', [LedgerEntryApiController::class, 'indexPartyEntries']);
        Route::post('/parties/{party}/entries', [LedgerEntryApiController::class, 'storePartyEntry']);
        Route::get('/entries/{entry}', [LedgerEntryApiController::class, 'show']);
        Route::post('/entries/{entry}/reverse', [LedgerEntryApiController::class, 'reverse']);
        Route::post('/entries/{entry}/correct', [LedgerEntryApiController::class, 'correct']);
    });
};

// Route group with explicit /v1 prefix
Route::prefix('v1')->group($registerRoutes);

// Direct top-level alias (for clients configured with baseUrl ending in /api/v1/ or /api/)
$registerRoutes();
