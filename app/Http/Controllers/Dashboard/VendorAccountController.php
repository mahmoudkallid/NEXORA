<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Mall;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Melbedran\RolePermession\Models\Role;

class VendorAccountController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('staff.manage');
        $mall = $request->user()->mall;
        abort_unless($mall, 403, 'الحساب غير مرتبط بمول.');

        return response()->json(['accounts' => $this->accounts($mall)->with('store')->orderBy('name')->get()->map->vendorData()])
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $request)
    {
        Gate::authorize('staff.manage');

        return $this->save($request, new User);
    }

    public function update(Request $request, int $vendor)
    {
        Gate::authorize('staff.manage');
        $mall = $request->user()->mall;
        abort_unless($mall, 403, 'الحساب غير مرتبط بمول.');

        return $this->save($request, $this->accounts($mall)->findOrFail($vendor));
    }

    protected function accounts(Mall $mall)
    {
        return User::whereHas('store', fn ($query) => $query->where('mall_id', $mall->id))
            ->whereHas('roles', fn ($query) => $query->where('name', 'vendor'))
            ->whereDoesntHave('roles', fn ($query) => $query->where('name', '<>', 'vendor'));
    }

    protected function validated(Request $request, ?User $vendor = null): array
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['bail', 'required', 'email', 'max:140', Rule::unique('users')->ignore($vendor)],
            'store' => [$vendor ? 'prohibited' : 'required', 'integer', Rule::exists('stores', 'id')->where('mall_id', $request->user()->mall_id)->whereNull('deleted_at')],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'password' => $vendor ? ['prohibited'] : ['required', 'string', 'min:12', 'max:128', 'confirmed'],
            'password_confirmation' => $vendor ? ['prohibited'] : ['required', 'string'],
            'version' => [$vendor ? 'required' : 'prohibited', 'integer', 'min:0'],
            'roles' => ['prohibited'], 'role' => ['prohibited'], 'super_admin' => ['prohibited'],
            'mall_id' => ['prohibited'], 'store_id' => ['prohibited'], 'id' => ['prohibited'],
        ], [
            'email.unique' => 'البريد الإلكتروني مستخدم بحساب آخر. اختر بريدًا خاصًا بالتاجر.',
            'store.required' => 'أنشئ متجرًا أولًا، ثم اختره لحساب التاجر.',
            'store.exists' => 'اختر متجرًا من المول نفسه.',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 12 محرفًا.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
        ]);
    }

    protected function save(Request $request, User $vendor)
    {
        $creating = ! $vendor->exists;
        $mall = $request->user()->mall;
        abort_unless($mall, 403, 'الحساب غير مرتبط بمول.');
        try {
            $vendor = DB::transaction(function () use ($request, $mall, $vendor, $creating) {
                $mall = Mall::lockForUpdate()->findOrFail($mall->id);
                abort_unless($mall->status === 'active', 403, 'المول موقوف.');
                $data = $this->validated($request, $creating ? null : $vendor);
                $store = $mall->stores()->lockForUpdate()->findOrFail($creating ? $data['store'] : $vendor->store_id);
                if ($creating) {
                    $vendor->store()->associate($store);
                } else {
                    $vendor = $this->accounts($mall)->lockForUpdate()->findOrFail($vendor->id);
                    abort_unless($vendor->version === (int) $data['version'], 409, 'تغيّرت بيانات التاجر. أغلق النافذة وافتحها مجددًا.');
                }
                $vendor->fill(collect($data)->only($creating ? ['name', 'email', 'password', 'status'] : ['name', 'email', 'status'])->all());
                $vendor->version = ($vendor->version ?? 0) + 1;
                $vendor->save();
                if ($creating) {
                    $vendor->roles()->sync([Role::where('name', 'vendor')->firstOrFail()->id]);
                }

                return $vendor;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['email' => 'البريد الإلكتروني مستخدم بحساب آخر.']);
        }

        return response()->json(['account' => $vendor->vendorData()], $creating ? 201 : 200);
    }
}
