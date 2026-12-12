<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\CustomerPasswordController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\TwoFactorAuthenticationController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use Illuminate\Support\Facades\Route;

Route::get('/auth/csrf', fn () => response()->json(['csrf_token' => csrf_token()])->header('Cache-Control', 'no-store'))->name('auth.csrf');
Route::post('/auth/customer/register', [RegisteredUserController::class, 'store'])
    ->middleware('throttle:nexora-login')->block(10, 10)->name('auth.register');
Route::post('/auth/logout', [AuthenticatedSessionController::class, 'destroy'])->block(10, 10)->name('auth.logout');

Route::get('/customer/forgot-password.html', [CustomerPasswordController::class, 'create'])->name('customer.password.request');
Route::get('/customer/reset-password.html', [CustomerPasswordController::class, 'edit'])->name('customer.password.reset');
Route::post('/auth/customer/forgot-password', [CustomerPasswordController::class, 'store'])->middleware('throttle:5,1')->block(10, 10)->name('customer.password.email');
Route::post('/auth/customer/reset-password', [CustomerPasswordController::class, 'update'])->middleware('throttle:5,1')->block(10, 10)->name('customer.password.update');

Route::prefix('auth/{portal}')->whereIn('portal', array_keys(config('nexora.portals')))->name('auth.')->group(function () {
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:nexora-login')->block(10, 10)->name('login');
    Route::post('two-factor-challenge', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:nexora-two-factor')->block(10, 10)->name('two-factor.challenge');

    Route::middleware(['auth.portal', 'portal.access'])->group(function () {
        Route::get('session', [AuthenticatedSessionController::class, 'show'])->name('session');
        Route::post('two-factor', [TwoFactorAuthenticationController::class, 'store'])->middleware('throttle:nexora-two-factor')->name('two-factor.enable');
        Route::post('two-factor/confirm', [TwoFactorAuthenticationController::class, 'confirm'])->middleware('throttle:nexora-two-factor')->name('two-factor.confirm');
        Route::post('two-factor/recovery-codes', [TwoFactorAuthenticationController::class, 'recoveryCodes'])
            ->middleware(['two-factor.required', 'throttle:nexora-two-factor'])->name('two-factor.recovery');
        Route::delete('two-factor', [TwoFactorAuthenticationController::class, 'destroy'])
            ->middleware(['two-factor.required', 'throttle:nexora-two-factor'])->name('two-factor.disable');
    });
});
