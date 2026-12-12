<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RequireTwoFactor
{
    public function handle(Request $request, Closure $next, ?string $portal = null)
    {
        $portal ??= $request->route('portal');
        $user = $request->user();
        $guard = config("nexora.portals.$portal.guard");
        $enabled = $user->hasEnabledTwoFactorAuthentication();

        if (! $enabled && $user->requiresTwoFactor()) {
            if ($portal === 'owner' && ! $request->expectsJson()) {
                return redirect()->route('owner.security');
            }
            if ($portal === 'admin' && ! $request->expectsJson()) {
                return redirect()->route('dashboard.security');
            }
            if ($portal === 'fulfillment' && ! $request->expectsJson()) {
                return redirect()->route('fulfillment.security');
            }
            if ($portal === 'vendor' && ! $request->expectsJson()) {
                return redirect()->route('vendor.security');
            }

            return response()->json(['message' => 'فعّل التحقق بخطوتين قبل الدخول إلى لوحة العمل.', 'two_factor_setup_required' => true], 423);
        }

        if ($enabled && $request->session()->get("nexora.two_factor.$guard") !== (string) $user->getAuthIdentifier()) {
            Auth::guard($guard)->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($portal === 'customer' && ! $request->expectsJson()) {
                $request->session()->put('nexora.customer.intended', $request->getRequestUri());

                return redirect()->route('customer.auth')->with('status', 'سجّل دخولك مجددًا وأكمل التحقق بخطوتين.');
            }
            if ($portal === 'owner' && ! $request->expectsJson()) {
                return redirect()->route('owner.auth')->with('status', 'سجّل دخولك مجددًا وأكمل التحقق بخطوتين.');
            }
            if ($portal === 'admin' && ! $request->expectsJson()) {
                return redirect()->route('dashboard.auth')->with('status', 'سجّل دخولك مجددًا وأكمل التحقق بخطوتين.');
            }
            if ($portal === 'fulfillment' && ! $request->expectsJson()) {
                return redirect()->route('fulfillment.auth')->with('status', 'أعد تسجيل الدخول وأكمل التحقق.');
            }
            if ($portal === 'vendor' && ! $request->expectsJson()) {
                return redirect()->route('vendor.auth')->with('status', 'سجّل دخولك مجددًا وأكمل التحقق بخطوتين.');
            }

            return response()->json(['message' => 'سجّل دخولك مجددًا وأكمل التحقق بخطوتين.'], 401);
        }

        return $next($request);
    }
}
