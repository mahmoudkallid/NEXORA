<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Mall;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Melbedran\RolePermession\Models\Role;

class MallManagerController extends Controller
{
    public function index(Mall $mall)
    {
        Gate::authorize('admin.manage');

        return response()->json([
            'managers' => $this->managers($mall)->orderBy('name')->get()->map->managerData(),
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, Mall $mall)
    {
        Gate::authorize('admin.manage');
        $data = $this->validated($request);
        try {
            $manager = DB::transaction(function () use ($mall, $data) {
                $mall = Mall::withTrashed()->lockForUpdate()->findOrFail($mall->id);
                abort_if($mall->trashed(), 409, 'استعد المول من المحذوفات قبل إنشاء حساب مدير له.');
                $manager = new Admin;
                $manager->fill(collect($data)->only(['name', 'email', 'password', 'status'])->all());
                $manager->mall()->associate($mall);
                $manager->forceFill(['super_admin' => false, 'version' => 1])->save();
                $manager->roles()->sync([Role::where('name', 'mall_manager')->firstOrFail()->id]);

                return $manager;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['email' => 'البريد الإلكتروني مستخدم بحساب إداري آخر.']);
        }

        return response()->json(['manager' => $manager->managerData()], 201);
    }

    public function update(Request $request, Mall $mall, Admin $manager)
    {
        Gate::authorize('admin.manage');
        $manager = $this->managers($mall)->findOrFail($manager->id);
        abort_if($manager->id === $request->user()->id || $manager->hasAbility('platform.view'), 403, 'لا يمكن تعديل حساب مالك المنصة من إدارة مدراء المولات.');
        $data = $this->validated($request, $manager);
        try {
            $manager = DB::transaction(function () use ($mall, $manager, $data) {
                $mall = Mall::withTrashed()->lockForUpdate()->findOrFail($mall->id);
                abort_if($mall->trashed(), 409, 'استعد المول من المحذوفات قبل تعديل حسابات مدرائه.');
                $manager = $this->managers($mall)->lockForUpdate()->findOrFail($manager->id);
                abort_if($manager->hasAbility('platform.view'), 403);
                abort_unless($manager->version === (int) $data['version'], 409, 'تغيّرت بيانات المدير. أغلق النافذة وافتحها مجددًا قبل الحفظ.');
                $manager->fill(collect($data)->only(['name', 'email', 'status'])->all());
                $manager->version++;
                $manager->save();

                return $manager;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['email' => 'البريد الإلكتروني مستخدم بحساب إداري آخر.']);
        }

        return response()->json(['manager' => $manager->managerData()]);
    }

    protected function managers(Mall $mall)
    {
        return $mall->admins()->where('super_admin', false)
            ->whereHas('roles', fn ($query) => $query->where('name', 'mall_manager'))
            ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'owner'));
    }

    protected function validated(Request $request, ?Admin $manager = null): array
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['bail', 'required', 'email', 'max:140', Rule::unique('admins')->ignore($manager)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'password' => $manager ? ['prohibited'] : ['required', 'string', 'min:12', 'max:128', 'confirmed'],
            'password_confirmation' => $manager ? ['prohibited'] : ['required', 'string'],
            'version' => [$manager ? 'required' : 'prohibited', 'integer', 'min:0'],
            'roles' => ['prohibited'], 'super_admin' => ['prohibited'], 'mall_id' => ['prohibited'],
        ], [
            'email.unique' => 'البريد الإلكتروني مستخدم بحساب إداري آخر.',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 12 محرفًا.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
        ]);
    }
}
