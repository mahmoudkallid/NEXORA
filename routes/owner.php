<?php

use App\Http\Controllers\Dashboard\OwnerPageController;
use App\Http\Controllers\Dashboard\OwnerMallController;
use App\Http\Controllers\Dashboard\MallManagerController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Dashboard\OwnerCategoryController;

Route::redirect('/owner', '/owner/index.html');
Route::redirect('/owner/', '/owner/index.html');

Route::prefix('owner')->name('owner.')->group(function () {
    Route::get('index.html', [OwnerPageController::class, 'create'])->name('auth');
    Route::get('neon-login.html', [OwnerPageController::class, 'login'])->name('login');
    Route::get('two-factor-challenge.html', [OwnerPageController::class, 'challenge'])->name('challenge');

Route::get('categories/{category}/photo', [OwnerCategoryController::class, 'photo'])
    ->whereNumber('category')
    ->name('categories.photo');

    Route::middleware(['auth.portal:owner', 'portal.access:owner'])->group(function () {
        Route::middleware('two-factor.required:owner')->group(function () {
            Route::get('snapshot', [\App\Http\Controllers\Dashboard\OwnerDataController::class, 'index'])->name('snapshot');

Route::prefix('categories')->name('categories.')->group(function () {
    Route::post('/', [OwnerCategoryController::class, 'store'])->name('store');
    Route::put('{category}', [OwnerCategoryController::class, 'update'])->whereNumber('category')->name('update');
    Route::delete('{category}', [OwnerCategoryController::class, 'destroy'])->whereNumber('category')->name('destroy');
});

            Route::patch('customers/{customer}/state', [\App\Http\Controllers\Dashboard\OwnerCustomerController::class, 'state'])->whereNumber('customer')->block(10, 10)->name('customers.state');
            Route::put('platform/settings', [\App\Http\Controllers\Dashboard\PlatformSettingsController::class, 'update'])->block(10, 10)->name('platform.settings');
            Route::get('platform/logo', [\App\Http\Controllers\Dashboard\PlatformSettingsController::class, 'logo'])->name('platform.logo');
        });
        Route::get('security.html', [OwnerPageController::class, 'security'])->name('security');
        Route::get('dashboard', [OwnerPageController::class, 'index'])->middleware('two-factor.required:owner')->name('dashboard');
        Route::middleware('two-factor.required:owner')->prefix('malls')->name('malls.')->group(function () {
            Route::get('/', [OwnerMallController::class, 'index'])->name('index');
            Route::post('/', [OwnerMallController::class, 'store'])->name('store');
            Route::put('{mall}', [OwnerMallController::class, 'update'])->whereNumber('mall')->withTrashed()->name('update');
            Route::patch('{mall}/state', [OwnerMallController::class, 'updateStatus'])->whereNumber('mall')->withTrashed()->name('state');
            Route::delete('{mall}', [OwnerMallController::class, 'destroy'])->whereNumber('mall')->withTrashed()->name('destroy');
            Route::delete('{mall}/purge', [\App\Http\Controllers\Dashboard\OwnerMallDeletionController::class, 'destroy'])->whereNumber('mall')->withTrashed()->block(10, 10)->name('purge');
            Route::get('{mall}/purge-preview', [\App\Http\Controllers\Dashboard\OwnerMallDeletionController::class, 'preview'])->whereNumber('mall')->withTrashed()->name('purge-preview');
            Route::get('{mall}/cover', [OwnerMallController::class, 'cover'])->whereNumber('mall')->withTrashed()->name('cover');
            Route::get('{mall}/managers', [MallManagerController::class, 'index'])->whereNumber('mall')->name('managers.index');
            Route::post('{mall}/managers', [MallManagerController::class, 'store'])->whereNumber('mall')->name('managers.store');
            Route::put('{mall}/managers/{manager}', [MallManagerController::class, 'update'])->whereNumber('mall')->whereNumber('manager')->name('managers.update');
        });
    });
});
