<?php

namespace App\Http\Controllers\RolePermession;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Melbedran\RolePermession\Models\Role;

class RoleController extends Controller
{
    public function index()
    {
        Gate::authorize('roles.view');

        return response()->json(['roles' => Role::with('abilities')->get(), 'catalog' => config('role-permession.abilities')]);
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'abilities' => ['required', 'array'],
            'abilities.*' => ['required', 'in:allow,deny,inherit'],
        ]);
        if (array_diff(array_keys($data['abilities']), array_keys(config('role-permession.abilities')))) {
            throw ValidationException::withMessages(['abilities' => 'يتضمن الطلب صلاحية غير معرّفة في كتالوج الصلاحيات.']);
        }

        return $data;
    }

    public function update(Request $request, Role $role)
    {
        Gate::authorize('roles.update');
        $data = $this->validated($request);
        DB::transaction(fn () => $role->updateWithAbilities(['name' => $role->name, 'abilities' => $data['abilities']]));

        return response()->json(['message' => 'تم تحديث صلاحيات الدور.']);
    }
}
