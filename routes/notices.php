<?php

use App\Http\Controllers\Front\NoticeController;
use Illuminate\Support\Facades\Route;

foreach (['owner' => 'owner', 'admin' => 'admin/dashboard', 'vendor' => 'user', 'customer' => 'customer', 'fulfillment' => 'fulfillment'] as $portal => $prefix) {
    Route::prefix($prefix.'/notices')->name('notices.'.$portal.'.')->middleware(['auth.portal:'.$portal, 'portal.access:'.$portal, 'two-factor.required:'.$portal])->group(function () use ($portal) {
        Route::get('/', [NoticeController::class, 'index'])->defaults('noticePortal', $portal)->name('index');
        Route::post('read-all', [NoticeController::class, 'readAll'])->defaults('noticePortal', $portal)->block(10, 10)->name('read-all');
        Route::post('{notice}/read', [NoticeController::class, 'read'])->whereNumber('notice')->defaults('noticePortal', $portal)->block(10, 10)->name('read');
    });
}
