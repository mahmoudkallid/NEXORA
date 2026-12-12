<?php

use App\Http\Controllers\Dashboard\FulfillmentController;
use App\Http\Controllers\Dashboard\FulfillmentPageController;
use Illuminate\Support\Facades\Route;

Route::redirect('/fulfillment', '/fulfillment/index.html');
Route::redirect('/fulfillment/', '/fulfillment/index.html');
Route::prefix('fulfillment')->name('fulfillment.')->group(function () {
    Route::get('index.html', [FulfillmentPageController::class, 'create'])->name('auth');
    Route::get('two-factor-challenge.html', [FulfillmentPageController::class, 'challenge'])->name('challenge');
    Route::get('security.html', [FulfillmentPageController::class, 'security'])
        ->middleware(['auth.portal:fulfillment', 'portal.access:fulfillment'])->name('security');
    Route::middleware(['auth.portal:fulfillment', 'portal.access:fulfillment', 'two-factor.required:fulfillment'])->group(function () {
        Route::get('dashboard', [FulfillmentPageController::class, 'index'])->name('dashboard');
        Route::post('orders/{order}/handoff', [FulfillmentController::class, 'handoff'])->block(10, 10)->name('handoff');
        Route::post('orders/{order}/deliver', [FulfillmentController::class, 'deliver'])->block(10, 10)->name('deliver');
        Route::get('orders', [FulfillmentController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}/branches/{branch}/collection-code', [FulfillmentController::class, 'collectionCode'])->name('collection-code');
        Route::post('orders/{order}/scan', [FulfillmentController::class, 'scan'])->block(10, 10)->name('scan');
        Route::post('orders/{order}/assemble', [FulfillmentController::class, 'assemble'])->block(10, 10)->name('assemble');
    });
});
