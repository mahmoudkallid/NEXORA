<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register our named, guard-specific routes once in routes/auth.php.
        Fortify::ignoreRoutes();
    }

    public function boot(): void
    {
        RateLimiter::for('nexora-login', function (Request $request) {
            return Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->route('portal').'|'.$request->ip());
        });

        RateLimiter::for('nexora-two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->getId().'|'.$request->ip());
        });
    }
}
