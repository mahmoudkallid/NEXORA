<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Mall;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['mall' => ['nullable', 'string', 'max:100']]);
        $key = $data['mall'] ?? 'alhamra';
        $mall = Mall::published()->where(fn ($query) => $query->where('slug', $key)
            ->when(ctype_digit($key), fn ($query) => $query->orWhere('id', $key)))->firstOrFail();

        $request->session()->put('nexora.browsing_mall', $mall->id);

        return response()->view('front.catalog.mall', [
            'mall' => $mall, 'publicCatalog' => Mall::catalogData($mall),
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request)
    {
        $data = $request->validate(['id' => ['required', 'integer', 'min:1']]);
        $store = Store::published()->with('mall')->findOrFail($data['id']);

        $request->session()->put('nexora.browsing_mall', $store->mall_id);

        return response()->view('front.catalog.store', [
            'publicCatalog' => Mall::catalogData($store->mall, storeId: $store->id),
        ])->header('Cache-Control', 'no-store');
    }

    public function product(Request $request)
    {
        $data = $request->validate(['id' => ['required', 'integer', 'min:1']]);
        $product = Product::published()->with('store.mall')->findOrFail($data['id']);

        $request->session()->put('nexora.browsing_mall', $product->store->mall_id);

        return response()->view('front.catalog.product', [
            'publicCatalog' => Mall::catalogData($product->store->mall, productIds: Product::published()->where('store_id', $product->store_id)->where('id', '<>', $product->id)->latest('id')->limit(12)->pluck('id')->push($product->id)->all(), storeId: $product->store_id),
        ])->header('Cache-Control', 'no-store');
    }

    public function search(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'offers' => ['nullable', 'boolean'],
            
'category' => [
    'nullable',
    Rule::exists('categories', 'code')
        ->where('is_visible', true)
        ->whereNull('deleted_at'),
],

        ]);
        $q = trim($data['q'] ?? '');
        $category = $data['category'] ?? null;
        $offersOnly = $request->boolean('offers');
        $malls = Mall::published();
        $stores = Store::published()->with(['mall', 'preference']);
        $products = Product::published()->with('store');
        if ($q !== '') {
            $malls->searchText($q, ['name', 'city']);
            $stores->searchText($q, ['name']);
            $products->searchText($q, ['name', 'category']);
        }
        if ($category) {
            $stores->where('category', $category);
            $products->whereHas('store', fn ($store) => $store->where('category', $category));
            $malls->whereHas('stores', fn ($store) => $store->published()->where('category', $category));
        }

        if ($offersOnly) {
            $products->discounted();
        }

        $pageProducts = $products->latest('id')->paginate(24)->withQueryString();

        return response()->view('front.catalog.search', [
            'q' => $q, 'category' => $category, 'offersOnly' => $offersOnly, 'publicCatalog' => Mall::catalogData(productIds: $pageProducts->pluck('id')->all()),
            'malls' => $offersOnly ? collect() : $malls->orderBy('id')->get(), 'stores' => $offersOnly ? collect() : $stores->orderBy('name')->get(),
            'products' => $pageProducts,
        ])->header('Cache-Control', 'no-store');
    }

    public function image(int $product)
    {
        $record = Product::published()->without(['offers', 'contentTranslations'])->findOrFail($product);

        return $this->media($record->image_path);
    }

    public function cover(int $mall)
    {
        $record = Mall::published()->without('contentTranslations')->findOrFail($mall);

        return $this->media($record->cover_path);
    }

    public function photo(int $product, int $version, string $extension)
    {
        $record = Product::published()->without(['offers', 'contentTranslations'])->findOrFail($product);
        // The approved photo styles recognize JPEG URLs. Keep the validated extension
        // and version in the URL, while the server alone chooses the private file.
        abort_unless($version === $record->version && $record->image_path
            && $extension === pathinfo($record->image_path, PATHINFO_EXTENSION), 404);

        return $this->media($record->image_path);
    }

    protected function media(?string $path)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $file = Storage::disk('local')->path($path);
        $response = response()->file($file, [
            'Cache-Control' => 'private, no-cache', 'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
        ])->setPrivate();
        $response->setEtag(hash('sha256', $path.'|'.filemtime($file).'|'.filesize($file)));
        $response->isNotModified(request());

        return $response;
    }
}
