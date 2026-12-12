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

class OfficerAccountController extends Controller
{
    public function store(Request $request)
    {
        Gate::authorize('staff.manage');

        return $this->save($request, new Admin);
    }

    public function update(Request $request, int $officer)
    {
        Gate::authorize('staff.manage');

        return $this->save($request, Admin::officers($request->user()->mall_id)->findOrFail($officer));
    }

    protected function validated(Request $request, ?Admin $officer = null): array
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:140', Rule::unique('admins')->ignore($officer)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'password' => $officer ? ['prohibited'] : ['required', 'string', 'min:12', 'max:128', 'confirmed'],
            'password_confirmation' => $officer ? ['prohibited'] : ['required', 'string'],
            'version' => [$officer ? 'required' : 'prohibited', 'integer', 'min:0'],
            'mall_id' => ['prohibited'], 'store' => ['prohibited'], 'store_id' => ['prohibited'],
            'roles' => ['prohibited'], 'role' => ['prohibited'], 'super_admin' => ['prohibited'], 'id' => ['prohibited'],
        ]);
    }

    protected function save(Request $request, Admin $officer)
    {
        $creating = ! $officer->exists;
        try {
            $officer = DB::transaction(function () use ($request, $officer, $creating) {
                $mall = Mall::whereKey($request->user()->mall_id)->lockForUpdate()->firstOrFail();
                abort_unless($mall->status === 'active', 403);
                $data = $this->validated($request, $creating ? null : $officer);
                if ($creating) {
                    $officer->mall()->associate($mall);
                } else {
                    $officer = Admin::officers($mall->id)->lockForUpdate()->findOrFail($officer->id);
                    abort_unless($officer->version === (int) $data['version'], 409, 'تغيّرت بيانات الموظف. افتح النموذج مجددًا.');
                }
                $officer->fill(collect($data)->only($creating ? ['name', 'email', 'status', 'password'] : ['name', 'email', 'status'])->all());
                $officer->version = ($officer->version ?? 0) + 1;
                $officer->save();
                if ($creating) {
                    $officer->roles()->sync([Role::where('name', 'officer')->firstOrFail()->id]);
                }

                return $officer;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'البريد مستخدم بحساب إداري آخر.']);
        }

        return response()->json(['account' => $officer->officerData()], $creating ? 201 : 200)->header('Cache-Control', 'no-store');
    }
}
