<?php

namespace Tests\Feature;

use App\Models\Mall;
use App\Models\Offer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FinalIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function catalog(string $slug = 'first'): array
    {
        $mall = Mall::create(['name' => 'مول '.$slug, 'slug' => $slug, 'city' => 'حلب', 'status' => 'active']);
        $store = $mall->stores()->create(['name' => 'متجر '.$slug, 'slug' => $slug, 'category' => 'fashion', 'status' => 'active']);
        $product = $store->products()->create(['name' => 'قميص '.$slug, 'category' => 'ألبسة', 'price' => '89.10', 'status' => 'active']);
        $product->forceFill(['stock' => 10])->save();

        return [$mall, $store, $product];
    }

    private function offer(Product $product, array $changes = []): Offer
    {
        $offer = $product->offers()->make(array_replace(['reference' => (string) Str::ulid(), 'mall_id' => $product->store->mall_id,
            'type' => 'percent', 'value' => '10.00', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(),
            'creation_token' => (string) Str::uuid(), 'request_hash' => hash('sha256', (string) Str::uuid())], $changes));
        $offer->forceFill(['store_id' => $product->store_id])->save();

        return $offer;
    }

    public function test_mall_promotions_use_effective_published_prices_without_cross_mall_or_duplicate_offers(): void
    {
        [$mall, $store, $product] = $this->catalog();
        [, , $otherProduct] = $this->catalog('other');
        $this->offer($product);
        $this->offer($product, ['type' => 'fixed', 'value' => '5.00']);
        $this->offer($otherProduct);
        $page = $this->get('/mall/index.html?mall='.$mall->id)->assertOk();
        $offers = $page->viewData('publicCatalog')['offers'];
        $this->assertCount(1, $offers);
        $this->assertSame((string) $store->id, $offers[0]['storeId']);
        $this->assertSame((string) $product->id, $offers[0]['productId']);
        $this->assertSame('89.10 USD → 80.19 USD', $offers[0]['description']);
        $this->assertSame(10.0, $offers[0]['percent']);
        $this->assertArrayNotHasKey('reason', $offers[0]);
    }

    public function test_expired_pending_inactive_and_unpublished_promotions_are_not_advertised(): void
    {
        [$mall, $store, $product] = $this->catalog();
        $offer = $this->offer($product, ['ends_at' => now()]);
        $this->assertSame([], Mall::catalogData($mall)['offers']);
        $offer->forceFill(['ends_at' => now()->addDay(), 'requires_review' => true])->save();
        $this->assertSame([], Mall::catalogData($mall)['offers']);
        $offer->forceFill(['requires_review' => false, 'enabled' => false])->save();
        $this->assertSame([], Mall::catalogData($mall)['offers']);
        $offer->forceFill(['enabled' => true])->save();
        $store->update(['status' => 'inactive']);
        $this->assertSame([], Mall::catalogData($mall)['offers']);
    }

    public function test_english_search_matches_only_current_scoped_translations_and_keeps_category_filters(): void
    {
        [$mall, $store, $product] = $this->catalog();
        foreach ([[$mall, 'name', 'Cedar mall'], [$mall, 'city', 'Aleppo'], [$store, 'name', 'Cedar boutique'], [$product, 'name', 'Cedar shirt']] as [$record, $field, $value]) {
            $record->contentTranslations()->create(['field' => $field, 'locale' => 'en', 'source_hash' => hash('sha256', $record->$field), 'value' => $value, 'method' => 'reviewed']);
        }
        $page = $this->withSession(['locale' => 'en'])->get('/mall/search.html?q=Cedar')->assertOk();
        $this->assertCount(1, $page->viewData('malls'));
        $this->assertCount(1, $page->viewData('stores'));
        $this->assertSame(1, $page->viewData('products')->total());
        $this->assertSame(0, $this->get('/mall/search.html?q=Cedar&category=beauty')->assertOk()->viewData('products')->total());
        $product->update(['name' => 'اسم جديد']);
        $this->assertSame(0, $this->get('/mall/search.html?q=Cedar')->assertOk()->viewData('products')->total());
        $this->assertSame(1, $this->get('/mall/search.html?q='.urlencode('اسم جديد'))->assertOk()->viewData('products')->total());
        $store->update(['status' => 'inactive']);
        $this->assertCount(0, $this->get('/mall/search.html?q=Cedar')->assertOk()->viewData('stores'));
    }

    public function test_mall_metadata_uses_its_own_city_instead_of_the_original_case_study_city(): void
    {
        [$mall] = $this->catalog();
        $this->get('/mall/index.html?mall='.$mall->id)->assertOk()->assertSee('مول first — حلب | NEXORA', false)
            ->assertDontSee('الطلبات الفعلية قيد الربط')->assertDontSee('سيتم عرض عروض المتاجر بعد ربط إدارة العروض.');
    }
}
