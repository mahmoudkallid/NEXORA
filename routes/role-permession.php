<?php

use App\Http\Controllers\RolePermession\RoleController;
use App\Http\Controllers\RolePermession\UserRoleController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/dashboard')->name('role-permession.')->middleware(['auth:admin', 'portal.access:owner', 'two-factor.required:owner'])->group(function () {
    Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::put('accounts/{guard}/{account}/roles', [UserRoleController::class, 'update'])
        ->whereIn('guard', ['admin', 'web'])->whereNumber('account')->name('users.update');
});
