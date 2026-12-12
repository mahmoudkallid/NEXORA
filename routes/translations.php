<?php

use App\Http\Controllers\Front\TranslationController;
use Illuminate\Support\Facades\Route;

foreach (['owner' => 'owner/translations', 'admin' => 'admin/dashboard/translations', 'vendor' => 'user/translations'] as $portal => $prefix) {
    Route::prefix($prefix)->name($portal.'.translations.')->middleware(['auth.portal:'.$portal, 'portal.access:'.$portal, 'two-factor.required:'.$portal])->group(function () use ($portal) {
        Route::get('{group}/{record}', [TranslationController::class, 'edit'])->whereNumber('record')->defaults('translationPortal', $portal)->name('edit');
        Route::post('{group}/{record}/suggest', [TranslationController::class, 'suggest'])->whereNumber('record')->defaults('translationPortal', $portal)->middleware('throttle:10,1')->name('suggest');
        Route::put('{group}/{record}', [TranslationController::class, 'update'])->whereNumber('record')->defaults('translationPortal', $portal)->block(10, 10)->name('update');
    });
}
