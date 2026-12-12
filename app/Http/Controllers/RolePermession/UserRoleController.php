<?php

namespace App\Http\Controllers\RolePermession;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Melbedran\RolePermession\Models\Role;

class UserRoleController extends Controller
{
    public function update(Request $request, string $guard, int $account)
    {
        Gate::authorize('roles.update');
        $data = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['required', 'integer', 'distinct', 'exists:roles,id'],
        ]);
        $model = $guard === 'admin' ? Admin::class : User::class;
        $allowed = $guard === 'admin' ? ['mall_manager', 'officer'] : ['vendor', 'customer'];

        DB::transaction(function () use ($model, $account, $data, $allowed) {
            $user = $model::query()->lockForUpdate()->findOrFail($account);
            abort_if($user instanceof Admin && $user->super_admin, 403, 'حسابات مالك المنصة تُدار بالأمر المحلي المخصص.');
            $roles = Role::whereIn('id', $data['roles'])->get();
            if ($roles->contains(fn ($role) => ! in_array($role->name, $allowed, true))) {
                throw ValidationException::withMessages(['roles' => 'الأدوار المختارة لا تناسب نوع الحساب.']);
            }
            if (($user instanceof Admin && ! $user->mall_id) || ($roles->contains('name', 'vendor') && ! $user->store_id)) {
                throw ValidationException::withMessages(['roles' => 'يجب ربط حساب العمل بمول أو متجر أولًا.']);
            }
            $user->roles()->sync($data['roles']);
        });

        return response()->json(['message' => 'تم إسناد الأدوار إلى الحساب.']);
    }
}
