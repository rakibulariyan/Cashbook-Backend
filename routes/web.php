<?php

use App\Http\Controllers\Web\PublicWebController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — CashBook One Public Application
| Domain: https://cashbook.barakwebsoft.com
|--------------------------------------------------------------------------
*/

// Public Website / Landing Page
Route::get('/', [PublicWebController::class, 'index'])->name('home');

// Guest User Auth Routes
Route::middleware('guest:web')->group(function () {
    Route::get('/login', [PublicWebController::class, 'showLogin'])->name('login');
    Route::post('/login', [PublicWebController::class, 'login'])->name('login.submit');
    Route::get('/register', [PublicWebController::class, 'showRegister'])->name('register');
    Route::post('/register', [PublicWebController::class, 'register'])->name('register.submit');
});

// Authenticated User Routes (Web Guard)
Route::middleware('auth:web')->group(function () {
    Route::get('/profile', [PublicWebController::class, 'profile'])->name('profile');
    Route::post('/logout', [PublicWebController::class, 'logout'])->name('logout');
});
