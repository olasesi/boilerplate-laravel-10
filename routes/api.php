<?php

use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\UserAuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware(['api'])->prefix('v1')->group(function () {
    // Register
    Route::post('/register', [UserAuthController::class, 'register']);
    // Login
    Route::post('/login', [UserAuthController::class, 'login']);
    // Email verification routes
    Route::get('/email/verify/{id}/{hash}', [UserAuthController::class, 'verifyEmail'])
        ->name('verification.verify');
    // Resend email
    Route::post('/email/resend', [UserAuthController::class, 'resendVerificationEmail']);
    // Forgot Password
    Route::post('/forgot-password', [UserAuthController::class, 'forgotPassword']);
    // Password reset
    Route::post('/reset-password', [UserAuthController::class, 'resetPassword']);
    
    /**
     * Admin routes
     */
        
    Route::post('admin/register', [AdminAuthController::class, 'register']);
    Route::post('admin/login', [AdminAuthController::class, 'login']);
    // Email verification
    Route::get('admin/email/verify/{id}/{hash}', [AdminAuthController::class, 'verifyEmail'])
        ->name('admin.verification.verify');
    Route::post('admin/email/resend', [AdminAuthController::class, 'resendVerificationEmail']);
    // Password reset
    Route::post('admin/forgot-password', [AdminAuthController::class, 'forgotPassword']);
    Route::post('admin/reset-password', [AdminAuthController::class, 'resetPassword']);

});

/* User routes */
Route::middleware(['auth:api', 'scope:user'])->prefix('v1')->group(function () {

    Route::get('me', [UserAuthController::class, 'me']);
    Route::post('logout', [UserAuthController::class, 'logout']);
    Route::post('change-password', [UserAuthController::class, 'changePassword']);

    // get user bookings
    Route::get('/my-bookings', [BookingController::class, 'userBookings']);

});

Route::middleware(['auth:api', 'scope:admin'])->prefix('v1')->group(function () {

    Route::get('admin/me', [AdminAuthController::class, 'me']);
    Route::post('admin/logout', [AdminAuthController::class, 'logout']);
    Route::post('admin/change-password', [AdminAuthController::class, 'changePassword']);

    // Admin Logout
    // Route::post('/admin-logout', [AdminAuthController::class, 'adminLogout']);

    Route::get('/bookings/{booking}', [BookingController::class, 'show']);

    Route::get('/show-all-bookings', [BookingController::class, 'index']);

});
