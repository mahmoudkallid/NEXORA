<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Mall;
use App\Models\Admin;
use App\Models\Store;
use App\Models\Product;
use App\Models\Floor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OwnerMallDeletionController extends Controller
{
    public function preview(Mall $mall)
    {
        Gate::authorize('mall.update');

        abort_unless(
            $mall->trashed(),
            409,
            'انقل المول إلى المحذوفات أولاً.'
        );

        $stores = DB::table('stores')
            ->where('mall_id', $mall->id)
            ->pluck('id');

        $products = DB::table('products')
            ->whereIn('store_id', $stores)
            ->pluck('id');

        $subOrders = DB::table('sub_orders')
            ->where('mall_id', $mall->id)
            ->orWhereIn('store_id', $stores);

        $orderIds = (clone $subOrders)
            ->distinct()
            ->pluck('order_id');

        return response()->json([
            'mall' => [
                'id' => $mall->id,
                'name' => $mall->name,
                'version' => $mall->version,
            ],
            'message' => 'سيُحذف أيضاً '.$orderIds->count().' طلب وجميع السجلات المالية والعقود المرتبطة بالمول نهائياً. لا يمكن التراجع. ستُعطّل حسابات موظفي المول وتُفصل حسابات تجاره عن المتاجر.',
            'counts' => [
                'stores' => $stores->count(),
                'products' => $products->count(),
                'floors' => DB::table('floors')
                    ->where('mall_id', $mall->id)->count(),
                'orders' => $orderIds->count(),
                'sub_orders' => (clone $subOrders)->count(),
                'cart_items' => DB::table('cart_items')
                    ->whereIn('product_id', $products)->count(),
                'favorites' => DB::table('favorites')
                    ->whereIn('product_id', $products)->count(),
                'admins' => DB::table('admins')
                    ->where('mall_id', $mall->id)->count(),
                'users' => DB::table('users')
                    ->whereIn('store_id', $stores)->count(),
                'earnings' => DB::table('vendor_earnings')
                    ->where('mall_id', $mall->id)->count(),
                'payouts' => DB::table('vendor_payouts')
                    ->where('mall_id', $mall->id)->count(),
                'order_events' => DB::table('order_events')
                    ->whereIn('order_id', $orderIds)->count(),
            ],
        ])->header('Cache-Control', 'no-store');
    }
    public function destroy(Request $request, Mall $mall)
    {
        Gate::authorize('mall.update');
        $data = $request->validate([
            'version' => ['required', 'integer', 'min:0'],
            'confirm' => ['required', 'accepted'],
        ]);
        $paths = DB::transaction(function () use ($request, $mall, $data) {
            $mall = Mall::withTrashed()->lockForUpdate()->findOrFail($mall->id);
            $owner = Admin::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($owner->canEnterPortal('owner'), 403);
            Gate::forUser($owner)->authorize('mall.update');
            abort_unless($mall->trashed(), 409, 'انقل المول إلى المحذوفات أولاً.');
            abort_unless($mall->version === (int) $data['version'], 409, 'تغيّرت بيانات المول. حدّث الصفحة وراجع الحذف مجدداً.');
            // Include soft-deleted stores and products, which Eloquent normally hides.
            $stores = DB::table('stores')->where('mall_id', $mall->id)->orderBy('id')->lockForUpdate()->pluck('id');
            $admins = DB::table('admins')->where('mall_id', $mall->id)->orderBy('id')->lockForUpdate()->pluck('id');
            $users = DB::table('users')->whereIn('store_id', $stores)->orderBy('id')->lockForUpdate()->pluck('id');
            abort_if($admins->contains($owner->id), 409, 'لا يمكن حذف مول مرتبط بحساب مالك المنصة الحالي.');
            $branchQuery = DB::table('sub_orders')->where(fn ($q) => $q->where('mall_id', $mall->id)->orWhereIn('store_id', $stores));
            $orderIds = (clone $branchQuery)->pluck('order_id')->unique();
            DB::table('orders')->whereIn('id', $orderIds)->orderBy('id')->lockForUpdate()->get();
            $branches = (clone $branchQuery)->orderBy('id')->lockForUpdate()->pluck('id');
            // Never erase another mall's branch or change its historical order totals.
            abort_if(DB::table('sub_orders')->whereIn('order_id', $orderIds)->whereNotIn('id', $branches)->exists(), 409,
                'يوجد طلب مشترك مع مول آخر؛ لا يمكن حذفه نهائياً من هذه النافذة.');
            $products = DB::table('products')->whereIn('store_id', $stores)->orderBy('id')->lockForUpdate()->get();
            $productIds = $products->pluck('id');
            DB::table('product_variants')->whereIn('product_id', $productIds)->orderBy('id')->lockForUpdate()->get();
            $floors = DB::table('floors')->where('mall_id', $mall->id)->pluck('id');
            $offers = DB::table('offers')->where('mall_id', $mall->id)->orWhereIn('store_id', $stores)->pluck('id');
            $contracts = DB::table('store_contracts')->where('mall_id', $mall->id)->orWhereIn('store_id', $stores)->pluck('id');
            $paths = $products->pluck('image_path')->push($mall->cover_path);
            foreach (DB::table('store_preferences')->whereIn('store_id', $stores)->get() as $preference) {
                $paths->push($preference->logo_path, $preference->hero_path);
            }
            $events = DB::table('operation_events')->where(function ($q) use ($mall, $stores, $productIds, $orderIds, $branches, $offers) {
                $q->where('context->mall_id', $mall->id)->orWhereIn('context->store_id', $stores)
                    ->orWhereIn('context->product_id', $productIds)->orWhereIn('context->order_id', $orderIds)
                    ->orWhereIn('context->sub_order_id', $branches)->orWhereIn('context->offer_id', $offers);
            })->pluck('id');
            DB::table('portal_notices')->where('mall_id', $mall->id)->orWhereIn('store_id', $stores)->orWhereIn('operation_event_id', $events)->delete();
            DB::table('operation_events')->whereIn('id', $events)->delete();
            DB::table('vendor_earnings')->where('mall_id', $mall->id)->orWhereIn('store_id', $stores)->delete();
            DB::table('vendor_payouts')->where('mall_id', $mall->id)->orWhereIn('store_id', $stores)->delete();
            DB::table('order_cash_receipts')->whereIn('order_id', $orderIds)->delete();
            DB::table('fulfillment_receipts')->whereIn('sub_order_id', $branches)->delete();
            DB::table('order_events')->whereIn('order_id', $orderIds)->delete();
            DB::table('order_items')->whereIn('sub_order_id', $branches)->delete();
            DB::table('sub_orders')->whereIn('id', $branches)->delete();
            DB::table('orders')->whereIn('id', $orderIds)->delete();
            DB::table('offer_reviews')->whereIn('offer_id', $offers)->delete();
            DB::table('offers')->whereIn('id', $offers)->delete();
            DB::table('contract_revisions')->whereIn('store_contract_id', $contracts)->delete();
            DB::table('store_contracts')->whereIn('id', $contracts)->update(['renewed_from_id' => null]);
            DB::table('store_contracts')->whereIn('id', $contracts)->delete();
            DB::table('commission_rates')->where('mall_id', $mall->id)->delete();
            DB::table('mall_preferences')->where('mall_id', $mall->id)->delete();
            DB::table('store_preferences')->whereIn('store_id', $stores)->delete();
            $carts = DB::table('cart_items')->whereIn('product_id', $productIds)->pluck('shopping_cart_id')
                ->merge(DB::table('favorites')->whereIn('product_id', $productIds)->pluck('shopping_cart_id'))->unique();
            DB::table('shopping_carts')->whereIn('id', $carts)->increment('version');
            DB::table('cart_items')->whereIn('product_id', $productIds)->delete();
            DB::table('favorites')->whereIn('product_id', $productIds)->delete();
            DB::table('product_variants')->whereIn('product_id', $productIds)->delete();
            DB::table('product_colors')->whereIn('product_id', $productIds)->delete();
            foreach ([[new Mall, [$mall->id]], [new Store, $stores], [new Product, $productIds], [new Floor, $floors]] as [$model, $ids]) {
                DB::table('content_translations')->where('translatable_type', $model->getMorphClass())->whereIn('translatable_id', $ids)->delete();
            }
            DB::table('products')->whereIn('id', $productIds)->delete();
            // Keep identities/passwords/2FA; revoke access to the removed workplace.
            DB::table('admins')->whereIn('id', $admins)->update(['mall_id' => null, 'status' => 'inactive', 'version' => DB::raw('version + 1'), 'remember_token' => null]);
            DB::table('users')->whereIn('id', $users)->update(['store_id' => null, 'version' => DB::raw('version + 1'), 'remember_token' => null]);
            DB::table('stores')->whereIn('id', $stores)->delete();
            DB::table('floors')->whereIn('id', $floors)->delete();
            DB::table('malls')->where('id', $mall->id)->delete();

            return $paths->filter()->unique()->values()->all();
        }, 3);
        // Files are removed only after the database transaction has committed.
        foreach ($paths as $path) {
            try { Storage::disk('local')->delete($path); } catch (\Throwable $exception) { report($exception); }
        }

        return response()->json(['deleted' => true])->header('Cache-Control', 'no-store');
    }
}