<?php

use App\Http\Controllers\Front\CatalogController;
use App\Http\Controllers\User\StoreSettingsController;
use Illuminate\Support\Facades\Route;

Route::prefix('mall')->name('catalog.')->group(function () {
    Route::get('index.html', [CatalogController::class, 'index'])->name('mall');
    Route::get('store.html', [CatalogController::class, 'store'])->name('store');
    Route::get('product.html', [CatalogController::class, 'product'])->name('product');
    Route::get('search.html', [CatalogController::class, 'search'])->name('search');
    Route::get('products/{product}/image', [CatalogController::class, 'image'])->whereNumber('product')->name('image');
    Route::get('products/{product}/image/{version}.{extension}', [CatalogController::class, 'photo'])
        ->whereNumber(['product', 'version'])->where('extension', 'jpg|jpeg|png|webp')->name('photo');
    Route::get('malls/{mall}/cover', [CatalogController::class, 'cover'])->whereNumber('mall')->name('cover');
});

Route::get('/catalog/stores/{store}/{kind}', [StoreSettingsController::class, 'publicPhoto'])->whereNumber('store')->where('kind', 'logo|hero')->name('catalog.store-photo');
