<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Mall;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class CustomerPageController extends Controller
{
    public function create(Request $request)
    {
        $user = Auth::guard('web')->user();
        if ($user?->canEnterPortal('customer') && (! $user->hasEnabledTwoFactorAuthentication()
            || $request->session()->get('nexora.two_factor.web') === (string) $user->id)) {
            return redirect()->route('customer.account');
        }

        return response()->view('front.customer.auth')->header('Cache-Control', 'no-store');
    }

    public function challenge(Request $request)
    {
        $pending = $request->session()->get('nexora.login');
        if (! $pending || $pending['portal'] !== 'customer' || $pending['guard'] !== 'web'
            || $pending['expires_at'] < now()->timestamp) {
            return redirect()->route('customer.auth')->with('status', 'أعد تسجيل الدخول لبدء محاولة تحقق جديدة.');
        }

        return response()->view('front.customer.challenge')->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, string $page)
    {
        if ($page !== 'cart') {
            Gate::authorize('customer.account');
        }
        $user = Auth::guard('web')->user();
        $verified = $user?->canEnterPortal('customer') && (! $user->hasEnabledTwoFactorAuthentication()
            || $request->session()->get('nexora.two_factor.web') === (string) $user->id);
        if ($page === 'checkout') {
            Gate::authorize('checkout.create');
        }
        $orderState = in_array($page, ['orders', 'tracking', 'success'], true)
            ? app(OrderController::class)->pageData($request) : ['orders' => [], 'pagination' => null];

        return response()->view('front.customer.'.$page, [
            'customer' => $verified ? $user : null,
            'publicCatalog' => Mall::catalogData(productIds: []),
            'orderState' => $orderState,
        ])->header('Cache-Control', 'no-store');
    }
}
