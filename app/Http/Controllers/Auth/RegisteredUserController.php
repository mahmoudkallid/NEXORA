<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Melbedran\RolePermession\Models\Role;

class RegisteredUserController extends Controller
{
    public function store(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:140', 'unique:users,email'],
            'password' => ['required', 'string', 'max:128', 'confirmed', Password::min(8)],
        ]);
        $user = DB::transaction(function () use ($data) {
            $role = Role::where('name', 'customer')->firstOrFail();
            $user = User::create($data);
            $user->roles()->sync([$role->id]);

            return $user;
        });

        return app(AuthenticatedSessionController::class)->login($request, $user, 'customer', false);
    }
}
