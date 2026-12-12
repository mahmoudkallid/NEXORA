<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthPortalGuard
{
    public function handle(Request $request, Closure $next, ?string $portal = null)
    {
        $portal ??= $request->route('portal');
        $guard = config("nexora.portals.$portal.guard");
        abort_unless($guard, 404);
        Auth::shouldUse($guard);

        if (! Auth::guard($guard)->check()) {
            if ($portal === 'customer' && ! $request->expectsJson()) {
                $request->session()->put('nexora.customer.intended', $request->getRequestUri());

                return redirect()->route('customer.auth');
            }
            if ($portal === 'owner' && ! $request->expectsJson()) {
                return redirect()->route('owner.auth');
            }
            if ($portal === 'admin' && ! $request->expectsJson()) {
                return redirect()->route('dashboard.auth');
            }
            if ($portal === 'fulfillment' && ! $request->expectsJson()) {
                return redirect()->route('fulfillment.auth');
            }
            if ($portal === 'vendor' && ! $request->expectsJson()) {
                return redirect()->route('vendor.auth');
            }

            return response()->json(['message' => 'يجب تسجيل الدخول أولًا.'], 401);
        }

        return $next($request);
    }
}
