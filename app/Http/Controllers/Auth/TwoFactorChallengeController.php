<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

class TwoFactorChallengeController extends Controller
{
    public function store(Request $request, string $portal, TwoFactorAuthenticationProvider $provider)
    {
        $data = $request->validate([
            'code' => ['nullable', 'required_without:recovery_code', 'digits:6'],
            'recovery_code' => ['nullable', 'required_without:code', 'string', 'max:128', 'prohibits:code'],
        ]);
        $pending = $request->session()->get('nexora.login');
        $guard = config("nexora.portals.$portal.guard");

        if (! $pending || $pending['portal'] !== $portal || $pending['guard'] !== $guard || $pending['expires_at'] < now()->timestamp) {
            throw ValidationException::withMessages(['code' => 'انتهت محاولة الدخول أو لا تخص هذه البوابة. أعد تسجيل الدخول.']);
        }

        $model = config('auth.providers.'.config("auth.guards.$guard.provider").'.model');
        $user = DB::transaction(function () use ($model, $pending, $data, $portal, $provider) {
            $user = $model::query()->lockForUpdate()->find($pending['id']);
            $valid = false;
            if ($user && (int) ($user->version ?? 0) === (int) ($pending['account_version'] ?? 0) && $user->canEnterPortal($portal) && ($portal !== 'admin' || $user->mall) && $user->hasEnabledTwoFactorAuthentication()) {
                if (! empty($data['recovery_code'])) {
                    foreach ($user->recoveryCodes() as $recoveryCode) {
                        if (hash_equals($recoveryCode, $data['recovery_code'])) {
                            $user->replaceRecoveryCode($recoveryCode);
                            $valid = true;
                            break;
                        }
                    }
                } else {
                    $valid = $provider->verify(Crypt::decrypt($user->two_factor_secret), $data['code']);
                }
            }
            if (! $valid) {
                throw ValidationException::withMessages(['code' => 'رمز التحقق غير صحيح أو لم يعد الحساب متاحًا.']);
            }

            return $user;
        });

        return app(AuthenticatedSessionController::class)->login($request, $user, $portal, $pending['remember'], true);
    }
}
