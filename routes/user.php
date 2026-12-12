<?php

use App\Http\Controllers\User\ProductController;
use App\Http\Controllers\User\StoreController;
use App\Http\Controllers\User\VendorPageController;
use App\Http\Controllers\User\SubOrderController;
use App\Http\Controllers\User\WalletController;
use Illuminate\Support\Facades\Route;

Route::redirect('/vendor', '/vendor/index.html');
Route::redirect('/vendor/', '/vendor/index.html');
Route::get('/vendor/index.html', [VendorPageController::class, 'create'])->name('vendor.auth');
Route::get('/vendor/two-factor-challenge.html', [VendorPageController::class, 'challenge'])->name('vendor.challenge');
Route::get('/vendor/security.html', [VendorPageController::class, 'security'])
    ->middleware(['auth.portal:vendor', 'portal.access:vendor'])->name('vendor.security');
Route::get('/vendor/dashboard', [VendorPageController::class, 'index'])
    ->middleware(['auth.portal:vendor', 'portal.access:vendor', 'two-factor.required:vendor'])->name('vendor.dashboard');

Route::prefix('user')->name('user.')->middleware(['auth.portal:vendor', 'portal.access:vendor', 'two-factor.required:vendor'])->group(function () {
    Route::put('store-settings', [\App\Http\Controllers\User\StoreSettingsController::class, 'update'])->block(10, 10)->name('store-settings.update');
    Route::get('stores/{store}/photo/{kind}', [\App\Http\Controllers\User\StoreSettingsController::class, 'photo'])->whereNumber('store')->where('kind', 'logo|hero')->name('stores.photo');
    Route::get('offers', [\App\Http\Controllers\User\OfferController::class, 'index'])->name('offers.index');
    Route::post('offers', [\App\Http\Controllers\User\OfferController::class, 'store'])->block(10, 10)->name('offers.store');
    Route::put('offers/{offer}', [\App\Http\Controllers\User\OfferController::class, 'update'])->block(10, 10)->name('offers.update');
    Route::patch('offers/{offer}/enabled', [\App\Http\Controllers\User\OfferController::class, 'toggle'])->block(10, 10)->name('offers.enabled');
    Route::get('wallet', [WalletController::class, 'index'])->name('wallet');
    Route::get('sub-orders', [SubOrderController::class, 'index'])->name('sub-orders.index');
    Route::post('sub-orders/{subOrder}/collection-code', [SubOrderController::class, 'collectionCode'])->name('sub-orders.collection-code');
    Route::get('sub-orders/{subOrder}', [SubOrderController::class, 'show'])->name('sub-orders.show');
    Route::patch('sub-orders/{subOrder}/advance', [SubOrderController::class, 'advance'])->name('sub-orders.advance');
    Route::get('order-items/{item}/photo.{extension}', [SubOrderController::class, 'photo'])
        ->whereNumber('item')->where('extension', 'jpg|jpeg|png|webp')->name('order-items.photo');
    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::post('products', [ProductController::class, 'store'])->name('products.store');
    Route::get('products/{product}', [ProductController::class, 'show'])->whereNumber('product')->name('products.show');
    Route::put('products/{product}', [ProductController::class, 'update'])->whereNumber('product')->name('products.update');
    Route::patch('products/{product}/stock', [ProductController::class, 'updateStock'])->whereNumber('product')->name('products.stock');
    Route::delete('products/{product}', [ProductController::class, 'destroy'])->whereNumber('product')->name('products.destroy');
    Route::get('products/{product}/image', [ProductController::class, 'image'])->whereNumber('product')->name('products.image');
    Route::get('stores/{store}', [StoreController::class, 'show'])->whereNumber('store')->name('stores.show');
});
