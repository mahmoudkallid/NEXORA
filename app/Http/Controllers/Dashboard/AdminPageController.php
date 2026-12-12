<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class AdminPageController extends Controller
{
    public function create(Request $request)
    {
        $manager = Auth::guard('admin')->user();
        if ($manager?->canEnterPortal('owner') && ! $manager->mall) {
            return redirect()->route('owner.auth');
        }
        if ($manager?->canEnterPortal('admin') && $manager->mall) {
            if (! $manager->hasEnabledTwoFactorAuthentication() && $manager->requiresTwoFactor()) {
                return redirect()->route('dashboard.security');
            }
            if (! $manager->hasEnabledTwoFactorAuthentication() || $request->session()->get('nexora.two_factor.admin') === (string) $manager->id) {
                return redirect()->route('dashboard.index');
            }
        }

        return $this->page('index', ['adminMode' => 'login']);
    }

    public function index(Request $request)
    {
        Gate::authorize('mall.dashboard');
        $manager = $request->user();
        $mall = $manager->mall;
        if (! $mall && $manager->canEnterPortal('owner')) {
            return redirect()->route('owner.auth');
        }
        abort_unless($mall, 403, 'هذا الحساب غير مرتبط بمول. استخدم بوابة المالك لإدارة المنصة.');
        $stores = Gate::allows('store.view') ? $mall->stores()->orderBy('name')->get()->map->managerData()->values()->all() : [];
        $floors = Gate::allows('store.view') ? $mall->floors()->orderBy('id')->get()->map->managerData()->values()->all() : [];
        $accounts = Gate::allows('staff.manage') ? User::whereHas('store', fn ($query) => $query->where('mall_id', $mall->id))
            ->whereHas('roles', fn ($query) => $query->where('name', 'vendor'))
            ->whereDoesntHave('roles', fn ($query) => $query->where('name', '<>', 'vendor'))
            ->with('store')->orderBy('name')->get()->map->vendorData()->values()->all() : [];
        if (Gate::allows('staff.manage')) {
            $accounts = array_merge($accounts, Admin::officers($mall->id)->orderBy('name')->get()->map->officerData()->all());
        }
        $accountStores = Gate::allows('staff.manage') ? $mall->stores()->orderBy('name')->get(['id', 'name']) : collect();
        $operations = app(OperationsController::class)->data($request);
        $canFinance = Gate::allows('contract.manage') || Gate::allows('report.view');
        $mall->load('preference', 'commissionRates', 'contracts.revisions');
        $rates = $canFinance ? $mall->stores()->with('mall')->get()->mapWithKeys(function ($store) use ($mall) {
            $store->setRelation('mall', $mall);
            return [(string) $store->id => \App\Models\CommissionRate::percent(\App\Models\CommissionRate::snapshotFor($store, now())['basis_points'])];
        })->all() : [];

        return $this->page('index', [
            'adminMode' => 'dashboard', 'manager' => $manager, 'mall' => $mall,
            'floors' => $floors,
            'accountStores' => $accountStores,
            'adminData' => [
                'd' => [
                    'version' => 1, 'revision' => $mall->finance_version, 'stores' => new \stdClass, 'floors' => new \stdClass,
                    'contracts' => Gate::allows('contract.manage') ? app(ContractController::class)->rows($mall->id) : new \stdClass,
                    'reviews' => new \stdClass, 'defaults' => $canFinance ? $mall->commissionRates->map(fn ($rate) => ['at' => $rate->effective_at->getTimestampMs(), 'rate' => \App\Models\CommissionRate::percent($rate->basis_points)])->all() : [], 'accounts' => $accounts,
                    'settings' => ['name' => $mall->name, 'contact' => $mall->preference?->contact ?? '', 'review' => $mall->preference?->review_offers ?? false,
                        'alerts' => $mall->preference?->show_alerts ?? true, 'low' => $mall->preference?->low_stock ?? 3],
                ],
                'currentRates' => (object) $rates,
                'finance' => Gate::allows('report.view') ? app(FinanceController::class)->data($mall) : ['wallets' => new \stdClass],
                
'stores' => $stores,
'floors' => $floors,

'categories' => \App\Models\Category::query()
    ->where(function ($query) use ($stores) {
        $query->where('is_visible', true)
            ->orWhereIn(
                'code',
                array_values(array_filter(array_column($stores, 'category')))
            );
    })
    ->orderBy('sort_order')
    ->orderBy('id')
    ->get()
    ->map(fn ($category) => [
        'id' => $category->code,
        'name' => $category->getTranslation('name'),
        'isVisible' => (bool) $category->is_visible,
    ])
    ->all(),

                'orders' => Gate::allows('order.view') ? app(OrderController::class)->rows($request) : [],
                'goods' => $operations['goods'], 'offers' => $operations['offers'],
                'vendors' => (object) collect($stores)->mapWithKeys(fn ($store) => [$store['id'] => [
                    'rates' => [], 'settings' => new \stdClass, 'offers' => new \stdClass,
                ]])->all(),
            ],
        ]);
    }

    public function challenge(Request $request)
    {
        $pending = $request->session()->get('nexora.login');
        if (! $pending || $pending['portal'] !== 'admin' || $pending['guard'] !== 'admin' || $pending['expires_at'] < now()->timestamp) {
            return redirect()->route('dashboard.auth')->with('status', 'أعد تسجيل الدخول لبدء محاولة تحقق جديدة.');
        }
        $account = Admin::find($pending['id']);
        if (! $account?->mall) {
            $request->session()->forget('nexora.login');

            return redirect()->route($account?->canEnterPortal('owner') ? 'owner.auth' : 'dashboard.auth')
                ->with('status', 'استخدم حساب مدير مرتبط بالمول للدخول إلى بوابة إدارة المول.');
        }

        return $this->page('challenge', ['adminMode' => 'challenge']);
    }

    public function security(Request $request)
    {
        Gate::authorize('mall.dashboard');
        $manager = $request->user();
        if (! $manager->mall && $manager->canEnterPortal('owner')) {
            return redirect()->route('owner.auth');
        }
        abort_unless($manager->mall, 403, 'الحساب غير مرتبط بمول.');
        if ($manager->hasEnabledTwoFactorAuthentication() && $request->session()->get('nexora.two_factor.admin') !== (string) $manager->id) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('dashboard.auth')->with('status', 'سجّل دخولك وأكمل التحقق قبل إدارة أكواد الاسترداد.');
        }

        return $this->page('security', [
            'adminMode' => $manager->hasEnabledTwoFactorAuthentication() ? 'security' : 'setup',
            'manager' => $manager, 'mall' => $manager->mall,
        ]);
    }

    protected function page(string $view, array $data)
    {
        return response()->view('dashboard.pages.admin.'.$view, $data)
            ->header('Cache-Control', 'no-store')->header('X-Frame-Options', 'SAMEORIGIN')
            ->header('Content-Security-Policy', "frame-ancestors 'self'");
    }
}
