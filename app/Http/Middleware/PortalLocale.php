<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Melbedran\Multira\Facades\Multira;

class PortalLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale', $request->cookie('locale', 'ar'));
        if (! in_array($locale, ['ar', 'en'], true)) {
            $locale = 'ar';
        }
        Multira::setLocale($locale);

        return $next($request);
    }
}
