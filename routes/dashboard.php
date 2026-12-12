<?php

use App\Http\Controllers\Dashboard\AdminPageController;
use App\Http\Controllers\Dashboard\ContractController;
use App\Http\Controllers\Dashboard\FinanceController;
use App\Http\Controllers\Dashboard\FloorController;
use App\Http\Controllers\Dashboard\MallController;
use App\Http\Controllers\Dashboard\OfferReviewController;
use App\Http\Controllers\Dashboard\OfficerAccountController;
use App\Http\Controllers\Dashboard\OperationsController;
use App\Http\Controllers\Dashboard\OrderController;
use App\Http\Controllers\Dashboard\OrderSettingsController;
use App\Http\Controllers\Dashboard\StoreController;
use App\Http\Controllers\Dashboard\VendorAccountController;
use Illuminate\Support\Facades\Route;

Route::redirect('/admin', '/admin/index.html');
Route::redirect('/admin/', '/admin/index.html');
Route::get('/admin/index.html', [AdminPageController::class, 'create'])->name('dashboard.auth');
Route::get('/admin/two-factor-challenge.html', [AdminPageController::class, 'challenge'])->name('dashboard.challenge');
Route::get('/admin/security.html', [AdminPageController::class, 'security'])
    ->middleware(['auth.portal:admin', 'portal.access:admin'])->name('dashboard.security');

Route::prefix('admin/dashboard')->name('dashboard.')->middleware(['auth.portal:admin', 'portal.access:admin', 'two-factor.required:admin'])->group(function () {
    Route::get('operations', [OperationsController::class, 'index'])->name('operations.index');
    Route::get('products/{product}/image', [OperationsController::class, 'image'])->whereNumber('product')->name('products.image');
    Route::post('offers/{offer}/review', [OfferReviewController::class, 'store'])->block(10, 10)->name('offers.review');
    Route::get('finance', [FinanceController::class, 'index'])->name('finance.index');
    Route::patch('finance/settings', [FinanceController::class, 'settings'])->block(10, 10)->name('finance.settings');
    Route::get('finance/payouts/create', [FinanceController::class, 'createPayout'])->name('finance.payouts.create');
    Route::post('finance/payouts', [FinanceController::class, 'payout'])->block(10, 10)->name('finance.payouts.store');
    Route::get('contracts', [ContractController::class, 'index'])->name('contracts.index');
    Route::get('contracts/create', [ContractController::class, 'create'])->name('contracts.create');
    Route::post('contracts', [ContractController::class, 'store'])->block(10, 10)->name('contracts.store');
    Route::get('contracts/{contract}/edit', [ContractController::class, 'edit'])->name('contracts.edit');
    Route::get('contracts/{contract}/renew', [ContractController::class, 'renewal'])->name('contracts.renewal');
    Route::put('contracts/{contract}', [ContractController::class, 'update'])->block(10, 10)->name('contracts.update');
    Route::post('contracts/{contract}/renew', [ContractController::class, 'renew'])->block(10, 10)->name('contracts.renew');
    Route::post('contracts/{contract}/stop', [ContractController::class, 'stop'])->block(10, 10)->name('contracts.stop');
    Route::get('/', [AdminPageController::class, 'index'])->name('index');
    Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->block(10, 10)->name('orders.cancel');
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('order-settings', [OrderSettingsController::class, 'edit'])->name('order-settings.edit');
    Route::patch('order-settings', [OrderSettingsController::class, 'update'])->name('order-settings.update');
    Route::post('officers', [OfficerAccountController::class, 'store'])->name('officers.store');
    Route::put('officers/{officer}', [OfficerAccountController::class, 'update'])->whereNumber('officer')->name('officers.update');
    Route::get('vendors', [VendorAccountController::class, 'index'])->name('vendors.index');
    Route::post('vendors', [VendorAccountController::class, 'store'])->name('vendors.store');
    Route::put('vendors/{vendor}', [VendorAccountController::class, 'update'])->whereNumber('vendor')->name('vendors.update');
    Route::get('malls', [MallController::class, 'index'])->name('malls.index');
    Route::get('stores', [StoreController::class, 'index'])->name('stores.index');
    Route::post('stores', [StoreController::class, 'store'])->name('stores.store');
    Route::get('stores/{store}', [StoreController::class, 'show'])->whereNumber('store')->name('stores.show');
    Route::put('stores/{store}', [StoreController::class, 'update'])->whereNumber('store')->name('stores.update');
    Route::patch('stores/{store}/state', [StoreController::class, 'updateStatus'])->whereNumber('store')->name('stores.state');
    Route::get('floors', [FloorController::class, 'index'])->name('floors.index');
    Route::post('floors', [FloorController::class, 'store'])->name('floors.store');
    Route::put('floors/{floor}', [FloorController::class, 'update'])->whereNumber('floor')->name('floors.update');
});
