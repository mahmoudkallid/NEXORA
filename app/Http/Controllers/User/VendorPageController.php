<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class VendorPageController extends Controller
{
    public function create(Request $request)
    {
        $vendor = Auth::guard('web')->user();
        if ($vendor?->canEnterPortal('vendor')) {
            if ((int) $vendor->version !== (int) $request->session()->get('nexora.vendor.version', 0)) {
                $this->logout($request);
            } elseif (! $vendor->hasEnabledTwoFactorAuthentication()) {
                return redirect()->route($vendor->requiresTwoFactor() ? 'vendor.security' : 'vendor.dashboard');
            } elseif ($request->session()->get('nexora.two_factor.web') === (string) $vendor->id) {
                return redirect()->route('vendor.dashboard');
            }
        }

        return $this->page('index', ['vendorMode' => 'login']);
    }

    public function index(Request $request)
    {
        Gate::authorize('vendor.dashboard');
        $vendor = $request->user();
        $store = $vendor->store()->with('mall')->firstOrFail();
        $image = '../assets/category-'.(array_key_exists($store->category ?? '', Store::CATEGORIES) ? $store->category : 'fashion').'.jpg';

        return $this->page('index', [
            'vendorMode' => 'dashboard', 'vendor' => $vendor,
            'vendorOffers' => Gate::allows('offer.manage') ? app(OfferController::class)->rows($store->id) : new \stdClass,
            'vendorWallet' => Gate::allows('wallet.view') ? $store->walletData() : null,
            'vendorProducts' => Gate::allows('product.view') ? $store->products()->with(['store', 'colors', 'variants'])->latest('id')->get()->map->vendorData()->values()->all() : [],
            'vendorOrders' => Gate::allows('suborder.view') ? $store->subOrders()->with(['order', 'items'])->latest('id')->get()->map->vendorData()->values()->all() : [],
            'vendorStore' => [
                'id' => (string) $store->id, 'version' => (int) $store->version, 'name' => $store->name, 'description' => $store->description ?? '',
                'category' => $store->category ?? '', 'floor' => (string) $store->floor_id, 'unit' => $store->unit ?? '',
                'mallName' => $store->mall->name, 'monogram' => 'NX', 'image' => $store->brandingData()['hero'] ?: $image, 'hero' => $store->brandingData()['hero'] ?: $image,
                'logo' => $store->brandingData()['logo'], 'contact' => $store->brandingData()['contact'], 'hours' => $store->brandingData()['hours'], 'compact' => $store->brandingData()['compact'],
            ],
        ]);
    }

    public function security(Request $request)
    {
        Gate::authorize('vendor.dashboard');
        $vendor = $request->user();
        if ($vendor->hasEnabledTwoFactorAuthentication() && $request->session()->get('nexora.two_factor.web') !== (string) $vendor->id) {
            $this->logout($request);

            return redirect()->route('vendor.auth')->with('status', 'سجّل دخولك وأكمل التحقق قبل إدارة أكواد الاسترداد.');
        }

        return $this->page('security', [
            'vendorMode' => $vendor->hasEnabledTwoFactorAuthentication() ? 'security' : 'setup',
            'vendor' => $vendor,
        ]);
    }

    public function challenge(Request $request)
    {
        $pending = $request->session()->get('nexora.login');
        if (! $pending || $pending['portal'] !== 'vendor' || $pending['guard'] !== 'web' || $pending['expires_at'] < now()->timestamp) {
            return redirect()->route('vendor.auth')->with('status', 'أعد تسجيل الدخول لبدء محاولة تحقق جديدة.');
        }
        $vendor = User::find($pending['id']);
        if (! $vendor?->canEnterPortal('vendor') || (int) $vendor->version !== (int) ($pending['account_version'] ?? 0)) {
            $request->session()->forget('nexora.login');

            return redirect()->route('vendor.auth')->with('status', 'الحساب أو المتجر غير متاح. أعد تسجيل الدخول أو راجع إدارة المول.');
        }

        return $this->page('challenge', ['vendorMode' => 'challenge']);
    }

    protected function logout(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    protected function page(string $view, array $data)
    {
        return response()->view('user.pages.vendor.'.$view, $data)
            ->header('Cache-Control', 'no-store')->header('X-Frame-Options', 'SAMEORIGIN')
            ->header('Content-Security-Policy', "frame-ancestors 'self'");
    }
}
