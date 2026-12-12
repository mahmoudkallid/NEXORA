<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;

class TwoFactorAuthenticationController extends Controller
{
    protected function confirmPassword(Request $request): void
    {
        $data = $request->validate(['password' => ['required', 'string', 'max:128']]);
        if (! Hash::check($data['password'], $request->user()->getAuthPassword())) {
            throw ValidationException::withMessages(['password' => 'كلمة المرور الحالية غير صحيحة.']);
        }
    }

    public function store(Request $request, EnableTwoFactorAuthentication $enable)
    {
        $this->confirmPassword($request);
        abort_if($request->user()->hasEnabledTwoFactorAuthentication(), 409, 'التحقق بخطوتين مفعّل مسبقًا.');
        $enable($request->user());

        return response()->json(['qr_code' => $request->user()->twoFactorQrCodeSvg()])
            ->header('Cache-Control', 'no-store');
    }

    public function confirm(Request $request, string $portal, ConfirmTwoFactorAuthentication $confirm)
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        abort_if($request->user()->hasEnabledTwoFactorAuthentication(), 409, 'تم تأكيد التحقق مسبقًا.');
        $confirm($request->user(), $data['code']);
        $guard = config("nexora.portals.$portal.guard");
        $request->session()->put("nexora.two_factor.$guard", (string) $request->user()->getAuthIdentifier());

        return response()->json(['message' => 'تم تفعيل التحقق بخطوتين.', 'recovery_codes' => $request->user()->recoveryCodes()])
            ->header('Cache-Control', 'no-store');
    }

    public function recoveryCodes(Request $request, GenerateNewRecoveryCodes $generate)
    {
        $this->confirmPassword($request);
        abort_unless($request->user()->hasEnabledTwoFactorAuthentication(), 409);
        $generate($request->user());

        return response()->json(['recovery_codes' => $request->user()->recoveryCodes()])->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request, string $portal, DisableTwoFactorAuthentication $disable)
    {
        $this->confirmPassword($request);
        abort_if($request->user()->requiresTwoFactor(), 403, 'التحقق بخطوتين إلزامي لهذا الحساب.');
        $disable($request->user());
        $request->session()->forget('nexora.two_factor.'.config("nexora.portals.$portal.guard"));

        return response()->json(['message' => 'تم تعطيل التحقق بخطوتين.']);
    }
}
