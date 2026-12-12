<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Mall;
use App\Models\Offer;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    private Mall $mall;

    private Store $store;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        foreach (['electronics', 'fashion'] as $code) {
            Category::firstOrCreate(['code' => $code], ['name' => $code, 'is_visible' => true]);
        }
        $this->mall = Mall::create(['name' => 'مول الحمرا', 'slug' => 'alhamra', 'city' => 'الدانا', 'status' => 'active']);
        $floor = $this->mall->floors()->create(['name' => 'الأرضي', 'capacity' => 0]);
        $this->store = $this->mall->stores()->create(['name' => 'متجر السعادة', 'slug' => 'happy', 'status' => 'active', 'category' => 'electronics', 'floor_id' => $floor->id, 'unit' => 'A-1']);
        $this->product = $this->store->products()->create(['name' => 'منتج علي', 'category' => 'الإلكترونيات', 'price' => '10.10', 'description' => 'وصف المنتج']);
    }

    public function test_guest_can_follow_home_mall_store_and_product_from_real_data(): void
    {
        $this->get('/')->assertOk()->assertSee('متجر السعادة')->assertSee('/mall/store.html?id='.$this->store->id, false);
        $this->get('/mall/index.html')->assertOk()->assertViewHas('mall', fn ($mall) => $mall->id === $this->mall->id);
        $this->get('/mall/store.html?id='.$this->store->id)->assertOk()->assertViewHas('publicCatalog', function ($data) {
            $this->assertSame('متجر السعادة', $data['stores'][0]['name']);
            $this->assertSame('مول الحمرا', $data['stores'][0]['mallName']);
            $this->assertSame('10.10', $data['products'][0]['price']);
            $this->assertSame(0, $data['products'][0]['stock']);
            $this->assertArrayNotHasKey('mapId', $data['stores'][0]);

            return true;
        });
        $this->get('/mall/product.html?id='.$this->product->id)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_each_mall_has_its_own_floors_stores_and_links(): void
    {
        $other = Mall::create(['name' => 'مول ثان', 'slug' => 'another', 'city' => 'حلب', 'status' => 'active']);
        $store = $other->stores()->create(['name' => 'فرع آخر', 'slug' => 'other', 'status' => 'active']);
        $this->get('/mall/index.html?mall='.$other->id)->assertOk()->assertViewHas('publicCatalog', function ($data) use ($other, $store) {
            $this->assertSame((string) $other->id, $data['mall']['id']);
            $this->assertSame([], $data['floors']);
            $row = collect($data['stores'])->firstWhere('id', (string) $store->id);
            $this->assertStringContainsString('mall='.$other->id, $row['mallUrl']);
            $this->assertSame('الطابق غير محدد', $row['floorName']);

            return true;
        });
        $this->get('/mall/index.html?mall=another')->assertOk();
        $this->get('/mall/index.html?mall=unknown')->assertNotFound();
    }

    public function test_paused_and_deleted_products_are_absent_from_public_snapshots_and_direct_routes(): void
    {
        foreach (['inactive', 'deleted'] as $state) {
            $product = $this->store->products()->create(['name' => 'منتج مخفي '.$state, 'category' => 'ملابس', 'price' => '5.00', 'status' => $state === 'inactive' ? 'inactive' : 'active']);
            if ($state === 'deleted') {
                $product->delete();
            }
            $this->get('/mall/product.html?id='.$product->id)->assertNotFound();
            $this->get('/')->assertViewHas('publicCatalog', fn ($data) => count($data['products']) === 1);
        }
    }

    public function test_parent_pause_pending_and_soft_deletion_hide_descendants_and_their_images(): void
    {
        Storage::disk('local')->put('products/secret.png', 'image');
        $this->product->forceFill(['image_path' => 'products/secret.png'])->save();
        foreach (['inactive', 'pending', 'deleted'] as $state) {
            $this->store->forceFill(['status' => $state === 'inactive' ? 'inactive' : 'active', 'pending_approval' => $state === 'pending', 'deleted_at' => $state === 'deleted' ? now() : null])->save();
            $this->get('/mall/store.html?id='.$this->store->id)->assertNotFound();
            $this->get('/mall/product.html?id='.$this->product->id)->assertNotFound();
            $this->get('/mall/products/'.$this->product->id.'/image')->assertNotFound();
            $this->get('/')->assertViewHas('publicCatalog', fn ($data) => $data['stores'] === [] && $data['products'] === []);
        }
        $this->store->forceFill(['status' => 'active', 'pending_approval' => false, 'deleted_at' => null])->save();
        foreach (['inactive', 'deleted'] as $state) {
            $this->mall->forceFill(['status' => $state === 'inactive' ? 'inactive' : 'active', 'deleted_at' => $state === 'deleted' ? now() : null])->save();
            $this->get('/mall/index.html?mall='.$this->mall->id)->assertNotFound();
            $this->get('/mall/store.html?id='.$this->store->id)->assertNotFound();
            $this->get('/mall/products/'.$this->product->id.'/image')->assertNotFound();
            $this->get('/')->assertViewHas('publicCatalog', fn ($data) => $data['malls'] === [] && $data['products'] === []);
        }
    }

    public function test_public_photos_are_gated_on_current_publication_with_no_storage_path_exposure(): void
    {
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
        Storage::disk('local')->put('products/private.png', $bytes);
        $this->product->forceFill(['image_path' => 'products/private.png'])->save();
        Storage::disk('local')->put('malls/private.png', $bytes);
        $this->mall->forceFill(['cover_path' => 'malls/private.png'])->save();
        $image = $this->get('/mall/products/'.$this->product->id.'/image')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Cache-Control', 'no-cache, private');
        $this->get('/mall/products/'.$this->product->id.'/image', ['If-None-Match' => $image->headers->get('ETag')])->assertStatus(304);
        $this->get('/mall/malls/'.$this->mall->id.'/cover')->assertOk();
        $photo = '/mall/products/'.$this->product->id.'/image/1.png';
        $this->get($photo)->assertOk();
        $this->get('/mall/products/'.$this->product->id.'/image/2.png')->assertNotFound();
        $this->get('/mall/products/'.$this->product->id.'/image/1.jpg')->assertNotFound();
        $this->get('/')->assertDontSee('products/private.png')->assertDontSee('malls/private.png')->assertDontSee('two_factor_secret')->assertDontSee('image_path');
        $this->product->update(['status' => 'inactive']);
        $this->get('/mall/products/'.$this->product->id.'/image?v=1')->assertNotFound();
        $this->get($photo)->assertNotFound();
        $this->mall->update(['status' => 'inactive']);
        $this->get('/mall/malls/'.$this->mall->id.'/cover?v=1')->assertNotFound();
    }

    public function test_real_option_quantities_are_published_without_retired_variants(): void
    {
        $this->product->syncOptions([['name' => 'أحمر', 'hex' => '#ff0000']], ['S', 'M'], 5);
        $this->product->save();
        $this->get('/mall/product.html?id='.$this->product->id)->assertViewHas('publicCatalog', function ($data) {
            $p = $data['products'][0];
            $this->assertSame(5, $p['stock']);
            $this->assertSame([3, 2], array_values((array) $p['variantStock']));
            $this->assertSame(['S', 'M'], $p['sizes']);
            $this->assertFalse($p['isDemo']);

            return true;
        });
        $this->assertDatabaseCount('products', 1);
    }

    public function test_search_filters_only_published_results_and_preserves_pagination_query(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $this->store->products()->create(['name' => 'سماعات '.$i, 'category' => 'صوتيات', 'price' => '19.90']);
        }
        $this->store->products()->create(['name' => 'سماعات مخفية', 'category' => 'صوتيات', 'price' => '19.90', 'status' => 'inactive']);
        $this->get('/mall/search.html?q='.urlencode('سماعات').'&category=electronics')->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 25 && $products->count() === 24)
            ->assertSee('page=2', false)->assertViewHas('stores', fn ($stores) => $stores->isEmpty());
        $this->get('/mall/search.html?q='.urlencode('مول الحمرا'))->assertViewHas('malls', fn ($malls) => $malls->count() === 1);
        $this->get('/mall/search.html?q='.urlencode('السعادة'))->assertViewHas('stores', fn ($stores) => $stores->count() === 1);
        $this->get('/mall/search.html?category=fashion')->assertViewHas('products', fn ($products) => $products->total() === 0);
        $this->getJson('/mall/search.html?q[]=bad')->assertUnprocessable();
        $this->getJson('/mall/search.html?category=bad')->assertUnprocessable();
    }

    public function test_rendered_names_and_json_do_not_allow_stored_markup_execution(): void
    {
        $this->store->update(['name' => '<img src=x onerror=alert(1)>']);
        $this->product->update(['name' => '</script><script>alert(2)</script>']);
        $this->get('/')->assertOk()->assertDontSee('<img src=x', false)->assertDontSee('</script><script>alert(2)', false)
            ->assertSee('&lt;img src=x', false)->assertSee('nexora-public-data');
    }

    private function publicOffer(Product $product, array $overrides = []): Offer
    {
        return Offer::forceCreate(array_replace([
            'reference' => 'OF-'.Str::ulid(), 'mall_id' => $product->store->mall_id, 'store_id' => $product->store_id,
            'product_id' => $product->id, 'type' => 'percent', 'value' => '20.00',
            'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(),
            'creation_token' => Str::uuid(), 'request_hash' => str_repeat('a', 64),
        ], $overrides));
    }

    public function test_homepage_offer_total_matches_search_beyond_preview_and_counts_each_product_once(): void
    {
        $this->publicOffer($this->product);
        $this->publicOffer($this->product, ['value' => '25.00']);
        for ($i = 0; $i < 25; $i++) {
            $recent = $this->store->products()->create(['name' => 'Recent '.$i, 'category' => 'Electronics', 'price' => '10.00']);
        }
        $this->publicOffer($recent);
        $this->get('/')->assertOk()->assertViewHas('publicCatalog', function ($data) {
            $this->assertSame(2, $data['totals']['offers']);
            $this->assertCount(24, $data['products']);
            $this->assertCount(1, $data['offers']);
            return true;
        })->assertSee('إحصاءات فعلية')->assertDontSee('أرقام استعراضية مؤقتة');
        $this->get('/mall/search.html?offers=1')->assertOk()->assertViewHas('products', function ($products) use ($recent) {
            $this->assertSame(2, $products->total());
            $this->assertEqualsCanonicalizing([$this->product->id, $recent->id], $products->pluck('id')->all());
            return true;
        });
    }

    public function test_homepage_and_offers_exclude_ineligible_discounts_and_unpublished_products(): void
    {
        $this->freezeTime();
        $this->publicOffer($this->product);
        $invalid = [
            ['enabled' => false], ['starts_at' => now()->addMinute()], ['ends_at' => now()],
            ['requires_review' => true], ['decision' => 'rejected'], ['decision' => 'stopped'],
            ['requires_review' => true, 'decision' => 'approved', 'reviewed_version' => 1, 'content_version' => 2],
            ['type' => 'fixed', 'value' => '10.00'], ['value' => '0.00'],
        ];
        foreach ($invalid as $index => $overrides) {
            $product = $this->store->products()->create(['name' => 'Ineligible '.$index, 'category' => 'Electronics', 'price' => '10.00']);
            $this->publicOffer($product, $overrides);
        }
        $hidden = $this->store->products()->create(['name' => 'Hidden', 'category' => 'Electronics', 'price' => '10.00', 'status' => 'inactive']);
        $this->publicOffer($hidden);
        $this->get('/')->assertOk()->assertViewHas('publicCatalog', fn ($data) => $data['totals']['offers'] === 1);
        $this->get('/mall/search.html?offers=1')->assertOk()->assertViewHas('products', fn ($products) => $products->total() === 1);
        $this->store->update(['pending_approval' => true]);
        $this->get('/')->assertOk()->assertViewHas('publicCatalog', fn ($data) => $data['totals']['offers'] === 0);
        $this->get('/mall/search.html?offers=1')->assertOk()->assertViewHas('products', fn ($products) => $products->total() === 0);
    }

    public function test_no_static_catalog_html_copy_can_bypass_visibility_checks(): void
    {
        foreach (['index', 'store', 'product'] as $name) {
            $this->assertFileDoesNotExist(public_path('mall/'.$name.'.html'));
        }
        $this->get('/mall/store.html?id=99999')->assertNotFound();
        $this->get('/mall/product.html?id=99999')->assertNotFound();
        $this->get('/mall/products/99999/image')->assertNotFound();
    }
}
