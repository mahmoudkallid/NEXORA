<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Mall;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OrderSettingsController extends Controller
{
    public function edit(Request $request)
    {
        Gate::authorize('order.configure');
        $mall = Mall::accessibleTo($request->user())->whereKey($request->user()->mall_id)->firstOrFail();

        return response()->json(['html' => view('dashboard.pages.admin.order-settings._form', ['mall' => $mall])->render()])
            ->header('Cache-Control', 'no-store');
    }

    public function update(Request $request)
    {
        Gate::authorize('order.configure');
        $data = $this->validated($request);
        DB::transaction(function () use ($request, $data) {
            $mall = Mall::whereKey($request->user()->mall_id)->lockForUpdate()->firstOrFail();
            abort_unless($mall->version === (int) $data['version'], 409, 'تغيّرت إعدادات المول. أعد فتح النموذج.');
            $mall->delivery_fee = $data['delivery_fee'];
            $mall->version++;
            $mall->save();
        });

        return response()->json(['message' => 'حُفظت رسوم توصيل المول.'])->header('Cache-Control', 'no-store');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'version' => ['required', 'integer', 'min:0'],
            'delivery_fee' => ['required', 'regex:/^\d{1,7}(?:\.\d{1,2})?$/D', 'numeric', 'min:0', 'max:1000000'],
            'mall_id' => ['prohibited'], 'currency' => ['prohibited'], 'payment_method' => ['prohibited'],
        ]);
    }
}
