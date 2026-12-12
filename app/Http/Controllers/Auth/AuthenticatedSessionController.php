<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ShoppingCart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    public function store(Request $request, string $portal)
    {
        $request->session()->forget('nexora.login');
        $data = $request->validate([
            'email' => ['required', 'email', 'max:140'],
            'password' => ['required', 'string', 'max:128'],
            'remember' => ['sometimes', 'boolean'],
        ]);
        $guard = config("nexora.portals.$portal.guard");
        $provider = Auth::guard($guard)->getProvider();
        $user = $provider->retrieveByCredentials(['email' => Str::lower(trim($data['email']))]);

        if (! $user || ! $provider->validateCredentials($user, ['password' => $data['password']])) {
            throw ValidationException::withMessages(['email' => 'بيانات الدخول غير صحيحة أو الحساب غير متاح لهذه البوابة.']);
        }
        if ($portal === 'admin' && ! $user->mall) {
            throw ValidationException::withMessages(['email' => $user->hasAbility('platform.view')
                ? 'هذا حساب مالك المنصة. استخدم بوابة المالك، وأنشئ حساب مدير مرتبطًا بالمول من تفاصيله.'
                : 'هذا الحساب غير مرتبط بمول. راجع مالك المنصة لربطه قبل تسجيل الدخول.']);
        }
        if (! $user->canEnterPortal($portal)) {
            throw ValidationException::withMessages(['email' => 'بيانات الدخول غير صحيحة أو الحساب غير متاح لهذه البوابة.']);
        }

        if (Hash::needsRehash($user->getAuthPassword())) {
            $user->forceFill(['password' => Hash::make($data['password'])])->save();
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->regenerate();
            $request->session()->put('nexora.login', [
                'id' => $user->getAuthIdentifier(), 'guard' => $guard, 'portal' => $portal,
                'remember' => $request->boolean('remember'), 'expires_at' => now()->addMinutes(5)->timestamp,
                'account_version' => (int) ($user->version ?? 0),
            ]);

            return response()->json(['two_factor_required' => true, 'csrf_token' => csrf_token()])->header('Cache-Control', 'no-store');
        }

        return $this->login($request, $user, $portal, $request->boolean('remember'));
    }

    public function login(Request $request, $user, string $portal, bool $remember, bool $twoFactorVerified = false)
    {
        $guard = config("nexora.portals.$portal.guard");
        $intended = $request->session()->get('nexora.customer.intended');
        $shoppingNotices = $portal === 'customer' ? ShoppingCart::mergeGuest($request, $user, $twoFactorVerified) : [];
        Auth::guard('web')->logout();
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Auth::guard($guard)->login($user, $remember);
        Auth::shouldUse($guard);
        $request->session()->regenerate();
        if ($shoppingNotices) {
            $request->session()->put('nexora.shopping.notices', $shoppingNotices);
        }
        if (in_array($portal, ['admin', 'fulfillment'], true)) {
            $request->session()->put('nexora.'.$portal.'.version', (int) $user->version);
        }
        if (in_array($portal, ['vendor', 'customer'], true)) {
            $request->session()->put('nexora.'.$portal.'.version', (int) $user->version);
        }
        if ($twoFactorVerified) {
            $request->session()->put("nexora.two_factor.$guard", (string) $user->getAuthIdentifier());
        }

        $response = $this->show($request, $portal);
        if ($portal === 'customer') {
            $destination = is_string($intended) && preg_match('~^/customer/(?:account|checkout|orders|tracking|success|security)\.html(?:\?[^\r\n]*)?$~D', $intended)
                ? $intended : route('customer.account', [], false);
            $response->setData($response->getData(true) + ['redirect_url' => $destination]);
        }
        if ($portal === 'owner') {
            $response->setData($response->getData(true) + ['redirect_url' => route(
                $user->hasEnabledTwoFactorAuthentication() ? 'owner.dashboard' : 'owner.security', [], false
            )]);
        }
        if ($portal === 'admin') {
            $response->setData($response->getData(true) + ['redirect_url' => route(
                ! $user->hasEnabledTwoFactorAuthentication() && $user->requiresTwoFactor() ? 'dashboard.security' : 'dashboard.index', [], false
            )]);
        }
        if ($portal === 'vendor') {
            $response->setData($response->getData(true) + ['redirect_url' => route(
                ! $user->hasEnabledTwoFactorAuthentication() && $user->requiresTwoFactor() ? 'vendor.security' : 'vendor.dashboard', [], false
            )]);
        }

        if ($portal === 'fulfillment') {
            $response->setData($response->getData(true) + ['redirect_url' => route(! $user->hasEnabledTwoFactorAuthentication() && $user->requiresTwoFactor() ? 'fulfillment.security' : 'fulfillment.dashboard', [], false)]);
        }

        return $response;
    }

    public function show(Request $request, string $portal)
    {
        $guard = config("nexora.portals.$portal.guard");
        $user = Auth::guard($guard)->user();

        return response()->json([
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            'portal' => $portal,
            'abilities' => $user->allowedAbilities(),
            'two_factor_enabled' => $user->hasEnabledTwoFactorAuthentication(),
            'two_factor_setup_required' => $user->requiresTwoFactor() && ! $user->hasEnabledTwoFactorAuthentication(),
            'two_factor_verification_required' => $user->hasEnabledTwoFactorAuthentication() && $request->session()->get("nexora.two_factor.$guard") !== (string) $user->id,
            'csrf_token' => csrf_token(),
        ])->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'تم تسجيل الخروج.', 'csrf_token' => csrf_token()]);
    }
}
