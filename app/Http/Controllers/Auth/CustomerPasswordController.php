<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class CustomerPasswordController extends Controller
{
    public function create()
    {
        return response()->view('front.customer.password', ['reset' => false])->header('Cache-Control', 'no-store');
    }

    public function edit(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:140'], 'token' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]+$/D']]);

        return response()->view('front.customer.password', ['reset' => true, 'email' => $data['email'], 'token' => $data['token']])
            ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer')->header('X-Robots-Tag', 'noindex');
    }

    public function store(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:140']]);
        try {
            Password::broker('users')->sendResetLink($this->credentials($data));
        } catch (\Throwable $error) {
            report($error);
        }

        // The response never distinguishes unknown, blocked or administrative accounts.
        return response()->json(['message' => 'إذا كان الحساب متاحًا، ستصلك تعليمات استعادة كلمة المرور.'])->header('Cache-Control', 'no-store');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:140'], 'token' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]+$/D'],
            'password' => ['required', 'confirmed', 'string', 'max:128', PasswordRule::min(12)],
        ]);
        $status = DB::transaction(fn () => Password::broker('users')->reset($this->credentials($data, true), function (User $user, string $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60), 'version' => $user->version + 1])->save();
            event(new PasswordReset($user));
        }));
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'رابط الاستعادة غير صالح أو منتهي الصلاحية. اطلب رابطًا جديدًا.']);
        }

        return response()->json(['message' => 'تم تغيير كلمة المرور. سجّل الدخول بكلمتك الجديدة وأكمل التحقق بخطوتين إن كان مفعّلًا.',
            'redirect_url' => route('customer.auth', [], false)])->header('Cache-Control', 'no-store');
    }

    protected function credentials(array $data, bool $lock = false): array
    {
        return array_replace($data, ['email' => Str::lower(trim($data['email'])), 'status' => 'active', 'store_id' => null,
            'scope' => function ($query) use ($lock) {
                $query->whereHas('roles', fn ($roles) => $roles->where('name', 'customer'))
                    ->whereDoesntHave('roles', fn ($roles) => $roles->where('name', '<>', 'customer'));
                if ($lock) {
                    $query->lockForUpdate();
                }
            }]);
    }
}
