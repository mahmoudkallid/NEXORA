<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class FulfillmentPageController extends Controller
{
    public function create(Request $request)
    {
        $officer = Auth::guard('admin')->user();
        if ($officer?->canEnterPortal('fulfillment')) {
            if ($officer->version !== (int) $request->session()->get('nexora.fulfillment.version', 0)) {
                $this->logout($request);
            } elseif (! $officer->hasEnabledTwoFactorAuthentication() && $officer->requiresTwoFactor()) {
                return redirect()->route('fulfillment.security');
            } elseif (! $officer->hasEnabledTwoFactorAuthentication() || $request->session()->get('nexora.two_factor.admin') === (string) $officer->id) {
                return redirect()->route('fulfillment.dashboard');
            }
        }

        return $this->page('index', ['fulfillmentMode' => 'login']);
    }

    public function index(Request $request)
    {
        Gate::authorize('fulfillment.view');

        return $this->page('index', ['fulfillmentMode' => 'dashboard', 'officer' => $request->user(),
            'fulfillmentOrders' => app(FulfillmentController::class)->rows($request)]);
    }

    public function security(Request $request)
    {
        Gate::authorize('fulfillment.view');
        $officer = $request->user();
        if ($officer->hasEnabledTwoFactorAuthentication() && $request->session()->get('nexora.two_factor.admin') !== (string) $officer->id) {
            $this->logout($request);

            return redirect()->route('fulfillment.auth')->with('status', 'سجّل دخول الموظف وأكمل التحقق أولًا.');
        }

        return $this->page('security', ['officer' => $officer, 'mall' => $officer->mall,
            'fulfillmentMode' => $officer->hasEnabledTwoFactorAuthentication() ? 'security' : 'setup']);
    }

    public function challenge(Request $request)
    {
        $pending = $request->session()->get('nexora.login');
        if (! $pending || $pending['portal'] !== 'fulfillment' || $pending['guard'] !== 'admin' || $pending['expires_at'] < now()->timestamp) {
            return redirect()->route('fulfillment.auth')->with('status', 'أعد تسجيل الدخول لبدء تحقق جديد.');
        }

        return $this->page('challenge', ['fulfillmentMode' => 'challenge']);
    }

    protected function logout(Request $request): void
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    protected function page(string $view, array $data)
    {
        return response()->view('dashboard.pages.fulfillment.'.$view, $data)->header('Cache-Control', 'no-store')
            ->header('X-Frame-Options', 'SAMEORIGIN')->header('Content-Security-Policy', "frame-ancestors 'self'");
    }
}
