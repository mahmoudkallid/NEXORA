<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Mall;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class OwnerPageController extends Controller
{
    public function create(Request $request)
    {
        $user = Auth::guard('admin')->user();
        if ($user?->canEnterPortal('owner')) {
            if (! $user->hasEnabledTwoFactorAuthentication()) {
                return redirect()->route('owner.security');
            }
            if ($request->session()->get('nexora.two_factor.admin') === (string) $user->id) {
                return redirect()->route('owner.dashboard');
            }
        }

        return $this->page('index', ['ownerMode' => 'login']);
    }

    public function login()
    {
        return $this->page('login', ['ownerMode' => 'login']);
    }

    public function index()
    {
        Gate::authorize('platform.view');

        return $this->page('index', [
            'ownerMode' => 'dashboard',
            'owner' => Auth::guard('admin')->user(),
            'ownerSnapshot' => app(OwnerDataController::class)->snapshot(),
            'ownerMalls' => Gate::allows('mall.view') ? Mall::withTrashed()->orderBy('name')->orderBy('id')->get()->map->ownerData() : [],
        ]);
    }

    public function challenge(Request $request)
    {
        $pending = $request->session()->get('nexora.login');
        if (! $pending || $pending['portal'] !== 'owner' || $pending['guard'] !== 'admin' || $pending['expires_at'] < now()->timestamp) {
            return redirect()->route('owner.auth')->with('status', 'أعد تسجيل الدخول لبدء محاولة تحقق جديدة.');
        }

        return $this->page('challenge', ['ownerMode' => 'challenge']);
    }

    public function security(Request $request)
    {
        Gate::authorize('platform.view');
        $user = $request->user();
        if ($user->hasEnabledTwoFactorAuthentication() && $request->session()->get('nexora.two_factor.admin') !== (string) $user->id) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('owner.auth')->with('status', 'سجّل دخولك وأكمل التحقق قبل إدارة أكواد الاسترداد.');
        }

        return $this->page('security', ['ownerMode' => $user->hasEnabledTwoFactorAuthentication() ? 'security' : 'setup', 'owner' => $user]);
    }

    protected function page(string $view, array $data = [])
    {
        return response()->view('dashboard.pages.owner.'.$view, $data)
            ->header('Cache-Control', 'no-store')
            ->header('X-Frame-Options', 'SAMEORIGIN')
            ->header('Content-Security-Policy', "frame-ancestors 'self'");
    }
}
