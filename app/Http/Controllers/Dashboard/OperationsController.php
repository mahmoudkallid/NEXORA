<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class OperationsController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('store.view');

        return response()->json($this->data($request))->header('Cache-Control', 'no-store');
    }

    public function data(Request $request): array
    {
        if (! Gate::allows('store.view')) {
            return ['goods' => [], 'offers' => []];
        }
        $mall = $request->user()->mall_id;
        $goods = Product::whereHas('store', fn ($q) => $q->where('mall_id', $mall))->with(['store.mall.preference', 'colors', 'variants'])->latest('id')->get()->map(function ($product) {
            $data = $product->vendorData();
            $data['image'] = $product->image_path ? route('dashboard.products.image', ['product' => $product->id, 'v' => $product->version], false) : $data['image'];

            return $data;
        })->all();
        $offers = Offer::where('mall_id', $mall)->with('product.store.mall.preference')->latest('id')->get()->map->data()->all();

        return ['goods' => $goods, 'offers' => $offers];
    }

    public function image(Request $request, int $product)
    {
        Gate::authorize('store.view');
        $record = Product::whereHas('store', fn ($q) => $q->where('mall_id', $request->user()->mall_id))->findOrFail($product);
        abort_unless($record->image_path && Storage::disk('local')->exists($record->image_path), 404);

        return response()->file(Storage::disk('local')->path($record->image_path), ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
