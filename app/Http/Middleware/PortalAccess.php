<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalAccess
{
    public function handle(Request $request, Closure $next, ?string $portal = null)
    {
        $portal ??= $request->route('portal');
        abort_unless($request->user()?->canEnterPortal($portal), 403, 'لا تملك صلاحية الدخول إلى هذه البوابة أو أن الحساب موقوف.');
        if (in_array($portal, ['admin', 'vendor', 'fulfillment', 'customer'], true) && (int) $request->user()->version !== (int) $request->session()->get('nexora.'.$portal.'.version', 0)) {
            Auth::guard(config("nexora.portals.$portal.guard"))->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if (! $request->expectsJson()) {
                return redirect()->route(match ($portal) {'fulfillment' => 'fulfillment.auth', 'vendor' => 'vendor.auth', 'customer' => 'customer.auth', default => 'dashboard.auth'})->with('status', 'تغيّرت بيانات حسابك. سجّل الدخول مجددًا.');
            }

            return response()->json(['message' => 'تغيّرت بيانات حسابك. سجّل الدخول مجددًا.'], 401);
        }

        return $next($request);
    }
}
