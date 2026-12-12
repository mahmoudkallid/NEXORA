<?php

namespace App\Providers;

use App\Models\Mall;
use App\Models\OperationEvent;
use App\Models\Product;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Authentication pages return to the currently browsed, still-published mall.
        View::composer('layouts.website.customer-auth', function ($view) {
            $request = request();
            $mall = null;
            if ($request->query->has('mall')) {
                $key = $request->query('mall');
                if (is_string($key) && $key !== '' && strlen($key) <= 100) {
                    $mall = Mall::published()->where(fn ($query) => $query->where('slug', $key)
                        ->when(ctype_digit($key), fn ($query) => $query->orWhere('id', $key)))->first();
                }
            } elseif ($id = $request->session()->get('nexora.browsing_mall')) {
                $mall = Mall::published()->find($id);
            }

            if ($mall) {
                $request->session()->put('nexora.browsing_mall', $mall->id);
            } else {
                $request->session()->forget('nexora.browsing_mall');
            }
            $view->with('returnMall', $mall);
        });

        ResetPassword::createUrlUsing(fn ($user, string $token) => rtrim(config('app.url'), '/')
            .route('customer.password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false));

        Product::updated(function (Product $product) {
            if (! $product->wasChanged('stock') || $product->stock >= (int) $product->getPrevious()['stock']) {
                return;
            }
            $mall = $product->store?->mall;
            if ($mall && $product->stock <= ($mall->preference?->low_stock ?? 3)) {
                OperationEvent::record('stock:'.$product->id.':'.$product->version.':'.$product->stock, 'stock.low', ['product_id' => $product->id]);
            }
        });
    }
}
