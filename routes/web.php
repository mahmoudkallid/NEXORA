<?php

use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\LocaleController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Keep the frontend's existing links to the homepage working.
Route::redirect('/index.html', '/');

require __DIR__.'/auth.php';
require __DIR__.'/customer.php';
require __DIR__.'/catalog.php';
require __DIR__.'/owner.php';
require __DIR__.'/dashboard.php';
require __DIR__.'/user.php';
require __DIR__.'/role-permession.php';

require __DIR__.'/fulfillment.php';

require __DIR__.'/notices.php';

Route::post('/language', [LocaleController::class, 'update'])->name('locale.update');

require __DIR__.'/translations.php';
