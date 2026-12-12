<?php

use App\Http\Controllers\Front\CustomerPageController;
use App\Http\Controllers\Front\CustomerProfileController;
use App\Http\Controllers\Front\ShoppingController;
use App\Http\Controllers\Front\CheckoutController;
use App\Http\Controllers\Front\OrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('customer')->name('customer.')->group(function () {
    Route::get('shopping-state', [ShoppingController::class, 'index'])->block(10, 10)->name('shopping.index');
    Route::post('cart/items', [ShoppingController::class, 'store'])->block(10, 10)->name('cart.store');
    Route::patch('cart/items/{item}', [ShoppingController::class, 'update'])->whereNumber('item')->block(10, 10)->name('cart.update');
    Route::delete('cart/items/{item}', [ShoppingController::class, 'destroy'])->whereNumber('item')->block(10, 10)->name('cart.destroy');
    Route::delete('cart/items', [ShoppingController::class, 'clear'])->block(10, 10)->name('cart.clear');
    Route::match(['PUT', 'DELETE'], 'favorites/{product}', [ShoppingController::class, 'favorite'])->whereNumber('product')->block(10, 10)->name('favorites.update');
    Route::post('shopping/import', [ShoppingController::class, 'import'])->block(10, 10)->name('shopping.import');
    Route::get('auth.html', [CustomerPageController::class, 'create'])->name('auth');
    Route::get('two-factor-challenge.html', [CustomerPageController::class, 'challenge'])->name('challenge');
    Route::get('cart.html', [CustomerPageController::class, 'show'])->defaults('page', 'cart')->name('cart');

    Route::middleware(['auth.portal:customer', 'portal.access:customer', 'two-factor.required:customer'])->group(function () {
        Route::post('checkout/quote', [CheckoutController::class, 'quote'])->block(10, 10)->name('checkout.quote');
        Route::post('purchases', [CheckoutController::class, 'store'])->block(10, 10)->name('purchases.store');
        Route::get('purchases', [OrderController::class, 'index'])->name('purchases.index');
        Route::get('purchases/by-token/{token}', [OrderController::class, 'recover'])->whereUuid('token')->name('purchases.recover');
        Route::get('purchases/{order}', [OrderController::class, 'show'])->name('purchases.show');
        Route::get('order-items/{item}/photo.{extension}', [OrderController::class, 'photo'])
            ->whereNumber('item')->where('extension', 'jpg|jpeg|png|webp')->name('order-items.photo');
        foreach (['account', 'checkout', 'orders', 'tracking', 'success', 'security'] as $page) {
            Route::get($page.'.html', [CustomerPageController::class, 'show'])->defaults('page', $page)->name($page);
        }
        Route::patch('profile', [CustomerProfileController::class, 'update'])->name('profile.update');
    });
});
