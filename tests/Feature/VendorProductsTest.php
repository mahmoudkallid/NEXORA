<?php

namespace Tests\Feature;

use App\Models\Mall;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;
use Tests\TestCase;

class VendorProductsTest extends TestCase
{
    use RefreshDatabase;

    private User $vendor;

    private Store $store;

    private Mall $mall;

    private string $base = '/user/products';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
        $this->mall = Mall::create(['name' => 'مول الاختبار', 'slug' => 'test', 'city' => 'حلب', 'status' => 'active']);
        $this->store = $this->mall->stores()->create(['name' => 'متجر التاجر', 'slug' => 'test', 'category' => 'fashion', 'status' => 'active']);
        $this->vendor = User::create(['name' => 'تاجر', 'email' => 'vendor@example.test', 'store_id' => $this->store->id, 'password' => 'Private-password-123', 'status' => 'active']);
        $this->vendor->roles()->sync([Role::where('name', 'vendor')->value('id')]);
        $this->actingAs($this->vendor, 'web');
    }

    private function fields(array $changes = []): array
    {
        return array_replace(['name' => 'منتج الاختبار', 'category' => 'ملابس', 'description' => 'وصف المنتج', 'price' => '89.10', 'stock' => 10, 'state' => 'active', 'colors' => [], 'sizes' => []], $changes);
    }

    private function createProduct(array $changes = []): Product
    {
        $id = $this->postJson($this->base, $this->fields($changes))->assertCreated()->json('product.id');

        return Product::findOrFail($id);
    }

    private function photo(string $name = 'photo.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }

    private function colors(): array
    {
        return [['name' => 'أحمر', 'hex' => '#ff0000'], ['name' => 'أسود', 'hex' => '#000000']];
    }

    public function test_vendor_creates_lists_edits_and_pauses_a_real_product_with_exact_decimal_price(): void
    {
        $product = $this->createProduct();
        $this->assertSame($this->store->id, $product->store_id);
        $this->assertSame('89.10', $product->price);
        $this->getJson($this->base)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.stock', 10);
        $this->getJson($this->base.'?name[]=invalid')->assertUnprocessable();
        $this->putJson($this->base.'/'.$product->id, $this->fields(['name' => 'اسم معدل', 'price' => '999999.99', 'stock' => 12, 'state' => 'paused', 'version' => 1]))
            ->assertOk()->assertJsonPath('product.price', '999999.99')->assertJsonPath('product.version', 2)->assertJsonPath('product.state', 'paused');
        $this->assertSame('999999.99', $product->fresh()->price);
        $this->get('/vendor/dashboard')->assertOk()->assertViewHas('vendorProducts', fn ($products) => $products[0]['name'] === 'اسم معدل' && $products[0]['stock'] === 12);
        $this->assertDatabaseCount('product_variants', 0);
    }

    public function test_initial_quantity_is_distributed_once_and_variant_sum_is_the_product_total(): void
    {
        $product = $this->createProduct(['stock' => 11, 'colors' => $this->colors(), 'sizes' => ['S', 'M']]);
        $this->assertSame(11, $product->stock);
        $this->assertSame([3, 3, 3, 2], $product->variants->pluck('stock')->all());
        $this->assertSame(11, $product->variants->sum('stock'));
        $this->getJson($this->base.'/'.$product->id)->assertOk()->assertJsonCount(2, 'product.colors')->assertJsonCount(2, 'product.sizes')->assertJsonCount(4, 'product.variantStock');
    }

    public function test_color_only_and_size_only_products_have_authoritative_variant_quantities(): void
    {
        $colored = $this->createProduct(['stock' => 5, 'colors' => $this->colors()]);
        $sized = $this->createProduct(['stock' => 5, 'sizes' => ['S', 'M']]);
        $this->assertSame([3, 2], $colored->variants->pluck('stock')->all());
        $this->assertSame([3, 2], $sized->variants->pluck('stock')->all());
        $this->assertSame(['|S', '|M'], $sized->variants->pluck('variant_key')->all());
    }

    public function test_editing_metadata_preserves_color_ids_and_custom_inventory(): void
    {
        $product = $this->createProduct(['colors' => $this->colors(), 'sizes' => ['S', 'M']]);
        $data = $product->vendorData();
        $quantities = array_fill_keys(array_keys((array) $data['variantStock']), 2);
        $this->patchJson($this->base.'/'.$product->id.'/stock', ['version' => 1, 'quantities' => $quantities])->assertOk()->assertJsonPath('product.stock', 8);
        $this->putJson($this->base.'/'.$product->id, $this->fields(['name' => 'اسم جديد', 'stock' => 8, 'colors' => $data['colors'], 'sizes' => ['S', 'M'], 'version' => 2]))->assertOk();
        $fresh = $product->fresh()->vendorData();
        $this->assertSame(array_column($data['colors'], 'id'), array_column($fresh['colors'], 'id'));
        $this->assertSame($quantities, (array) $fresh['variantStock']);
        $this->putJson($this->base.'/'.$product->id, $this->fields(['stock' => 7, 'colors' => $data['colors'], 'sizes' => ['S', 'M'], 'version' => 3]))->assertUnprocessable()->assertJsonValidationErrors('stock');
    }

    public function test_adding_options_preserves_stock_and_removing_occupied_options_rolls_back(): void
    {
        $product = $this->createProduct(['colors' => $this->colors(), 'sizes' => ['S']]);
        $original = $product->vendorData();
        $this->putJson($this->base.'/'.$product->id, $this->fields(['colors' => $original['colors'], 'sizes' => ['S', 'M'], 'version' => 1]))->assertOk()->assertJsonPath('product.stock', 10);
        $this->assertSame([5, 5, 0, 0], $product->fresh()->variants->pluck('stock')->all());
        $this->putJson($this->base.'/'.$product->id, $this->fields(['name' => 'يجب ألا يحفظ', 'colors' => [$original['colors'][0]], 'sizes' => ['S', 'M'], 'version' => 2]))->assertUnprocessable();
        $this->assertSame('منتج الاختبار', $product->fresh()->name);
        $this->assertCount(2, $product->fresh()->colors);
        $this->assertSame(2, $product->fresh()->version);
    }

    public function test_empty_options_can_be_retired_without_deleting_historical_rows(): void
    {
        $product = $this->createProduct(['stock' => 0, 'colors' => $this->colors(), 'sizes' => ['S']]);
        $this->putJson($this->base.'/'.$product->id, $this->fields(['stock' => 0, 'version' => 1]))->assertOk()->assertJsonCount(0, 'product.colors')->assertJsonCount(0, 'product.variantStock');
        $this->assertCount(0, $product->fresh()->variants);
        $this->assertSame(2, $product->allColors()->count());
        $this->assertSame(2, $product->allVariants()->count());
        $this->patchJson($this->base.'/'.$product->id.'/stock', ['version' => 2, 'stock' => 4])->assertOk()->assertJsonPath('product.stock', 4);
    }

    public function test_inventory_requires_all_current_variant_keys_and_rejects_unknown_or_missing_options(): void
    {
        $product = $this->createProduct(['sizes' => ['S', 'M']]);
        foreach ([['|S' => 2], ['|S' => 2, '|M' => 3, '|L' => 1], ['|S' => -1, '|M' => 3], ['|S' => 1.5, '|M' => 3], ['|S' => 100000, '|M' => 1]] as $quantities) {
            $this->patchJson($this->base.'/'.$product->id.'/stock', ['version' => 1, 'quantities' => $quantities])->assertUnprocessable();
        }
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame(1, $product->fresh()->version);
        $this->patchJson($this->base.'/'.$product->id.'/stock', ['version' => 1, 'quantities' => ['|S' => 0, '|M' => 3]])->assertOk()->assertJsonPath('product.stock', 3)->assertJsonPath('product.version', 2);
    }

    public function test_simple_stock_updates_are_versioned_and_cannot_accept_a_variant_map(): void
    {
        $product = $this->createProduct();
        $this->patchJson($this->base.'/'.$product->id.'/stock', ['version' => 1, 'quantities' => ['|' => 5]])->assertUnprocessable();
        $this->patchJson($this->base.'/'.$product->id.'/stock', ['version' => 1, 'stock' => 0])->assertOk()->assertJsonPath('product.stock', 0);
        $this->patchJson($this->base.'/'.$product->id.'/stock', ['version' => 1, 'stock' => 8])->assertConflict();
        $this->assertSame(0, $product->fresh()->stock);
    }

    public function test_stale_product_edits_deletions_and_stock_changes_cannot_overwrite_new_data(): void
    {
        $product = $this->createProduct();
        $this->putJson($this->base.'/'.$product->id, $this->fields(['version' => 1, 'name' => 'الأحدث']))->assertOk();
        $this->putJson($this->base.'/'.$product->id, $this->fields(['version' => 1]))->assertConflict();
        $this->deleteJson($this->base.'/'.$product->id, ['version' => 1])->assertConflict();
        $this->patchJson($this->base.'/'.$product->id.'/stock', ['version' => 1, 'stock' => 0])->assertConflict();
        $this->assertSame('الأحدث', $product->fresh()->name);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_another_store_cannot_read_edit_delete_or_fetch_a_product_image(): void
    {
        $product = $this->createProduct(['photo' => $this->photo()]);
        $another = $this->mall->stores()->create(['name' => 'متجر آخر', 'slug' => 'another', 'status' => 'active']);
        $this->vendor->store()->associate($another)->save();
        $this->getJson($this->base)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($this->base.'/'.$product->id)->assertNotFound();
        $this->putJson($this->base.'/'.$product->id, $this->fields(['version' => 1]))->assertNotFound();
        $this->patchJson($this->base.'/'.$product->id.'/stock', ['version' => 1, 'stock' => 0])->assertNotFound();
        $this->deleteJson($this->base.'/'.$product->id, ['version' => 1])->assertNotFound();
        $this->get($this->base.'/'.$product->id.'/image')->assertNotFound();
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_custom_vendor_permissions_protect_every_product_operation_and_rendering(): void
    {
        $product = $this->createProduct(['photo' => $this->photo()]);
        $role = Role::where('name', 'vendor')->firstOrFail();
        $role->updateWithAbilities(['name' => 'vendor', 'abilities' => ['vendor.dashboard' => 'allow', 'product.view' => 'allow']]);
        $this->getJson($this->base)->assertOk();
        $this->postJson($this->base, $this->fields())->assertForbidden();
        $this->putJson($this->base.'/'.$product->id, $this->fields(['version' => 1]))->assertForbidden();
        $this->patchJson($this->base.'/'.$product->id.'/stock', ['version' => 1, 'stock' => 0])->assertForbidden();
        $this->deleteJson($this->base.'/'.$product->id, ['version' => 1])->assertForbidden();
        $this->get('/vendor/dashboard')->assertOk()->assertDontSee('id="vendorProductFields"', false)->assertDontSee('id="vendorStockFields"', false);
        $role->updateWithAbilities(['name' => 'vendor', 'abilities' => ['vendor.dashboard' => 'allow']]);
        $this->getJson($this->base)->assertForbidden();
        $this->get($this->base.'/'.$product->id.'/image')->assertForbidden();
        $this->get('/vendor/dashboard')->assertViewHas('vendorProducts', []);
    }

    public function test_private_images_are_validated_replaced_and_never_serialized_as_storage_paths(): void
    {
        $product = $this->createProduct(['photo' => $this->photo()]);
        $oldPath = $product->image_path;
        Storage::disk('local')->assertExists($oldPath);
        $this->get($this->base.'/'.$product->id.'/image')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->getJson($this->base.'/'.$product->id)->assertDontSee('image_path')->assertDontSee($oldPath);
        $this->putJson($this->base.'/'.$product->id, $this->fields(['version' => 1, 'photo' => $this->photo('replacement.png')]))->assertOk();
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($product->fresh()->image_path);
    }

    public function test_invalid_oversize_or_nonimage_uploads_leave_records_and_files_unchanged(): void
    {
        $product = $this->createProduct(['photo' => $this->photo()]);
        foreach ([UploadedFile::fake()->createWithContent('bad.png', '<?php echo 1;'), UploadedFile::fake()->createWithContent('bad.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'), $this->photo()->size(7813)] as $photo) {
            $this->putJson($this->base.'/'.$product->id, $this->fields(['version' => 1, 'photo' => $photo]))->assertUnprocessable();
        }
        $this->assertSame(1, $product->fresh()->version);
        $this->assertCount(1, Storage::disk('local')->files('product-images'));
    }

    public function test_failed_variant_edit_cleans_the_new_upload_and_preserves_the_old_image(): void
    {
        $product = $this->createProduct(['colors' => $this->colors(), 'photo' => $this->photo()]);
        $path = $product->image_path;
        $this->putJson($this->base.'/'.$product->id, $this->fields(['colors' => [], 'version' => 1, 'photo' => $this->photo('new.png')]))->assertUnprocessable();
        $this->assertSame($path, $product->fresh()->image_path);
        $this->assertSame(1, $product->fresh()->version);
        $this->assertCount(1, Storage::disk('local')->files('product-images'));
    }

    public function test_product_deletion_is_soft_and_retains_option_history(): void
    {
        $product = $this->createProduct(['colors' => $this->colors(), 'photo' => $this->photo()]);
        $this->deleteJson($this->base.'/'.$product->id, ['version' => 1])->assertOk();
        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->getJson($this->base)->assertJsonCount(0, 'data');
        $this->getJson($this->base.'/'.$product->id)->assertNotFound();
        $this->get($this->base.'/'.$product->id.'/image')->assertNotFound();
        $this->assertSame(2, $product->allVariants()->count());
        Storage::disk('local')->assertExists($product->image_path);
    }

    public function test_price_option_shape_and_stock_boundaries_are_checked_on_the_server(): void
    {
        foreach (['0', '-1', '1.234', '1e3', '1000000.01'] as $price) {
            $this->postJson($this->base, $this->fields(['price' => $price]))->assertUnprocessable()->assertJsonValidationErrors('price');
        }
        foreach ([['sizes' => ['S', 's']], ['sizes' => ['S|M']], ['colors' => [['name' => 'Red', 'hex' => '#fff']]], ['colors' => [['name' => 'Red', 'hex' => '#ffffff'], ['name' => 'red', 'hex' => '#000000']]], ['stock' => -1], ['stock' => 100001], ['colors' => 'bad-json']] as $fields) {
            $this->postJson($this->base, $this->fields($fields))->assertUnprocessable();
        }
        $this->assertDatabaseCount('products', 0);
        $this->createProduct(['price' => '0.01', 'stock' => 0]);
        $this->createProduct(['price' => '1000000.00', 'stock' => 100000]);
    }

    public function test_store_ids_storage_paths_and_foreign_color_ids_cannot_be_injected(): void
    {
        foreach (['store_id' => $this->store->id, 'id' => 99, 'image_path' => 'private/path.png', 'status' => 'active', 'variantStock' => ['|' => 100]] as $key => $value) {
            $this->postJson($this->base, $this->fields([$key => $value]))->assertUnprocessable()->assertJsonValidationErrors($key);
        }
        $first = $this->createProduct(['colors' => $this->colors()]);
        $second = $this->createProduct();
        $color = $first->vendorData()['colors'][0];
        $this->putJson($this->base.'/'.$second->id, $this->fields(['colors' => [$color], 'version' => 1]))->assertUnprocessable()->assertJsonValidationErrors('colors');
        $this->assertCount(0, $second->fresh()->colors);
        $this->assertSame(1, $second->fresh()->version);
    }

    public function test_multipart_option_json_is_decoded_and_bad_maps_are_rejected(): void
    {
        $id = $this->post($this->base, $this->fields(['colors' => json_encode($this->colors()), 'sizes' => '["S","M"]', 'photo' => $this->photo()]), ['Accept' => 'application/json'])
            ->assertCreated()->json('product.id');
        $this->assertSame(4, Product::findOrFail($id)->variants()->count());
        $this->patchJson($this->base.'/'.$id.'/stock', ['version' => 1, 'quantities' => 'invalid'])->assertUnprocessable();
    }

    public function test_guests_inactive_accounts_and_unverified_enabled_users_cannot_write(): void
    {
        Auth::guard('web')->logout();
        $this->postJson($this->base, $this->fields())->assertUnauthorized();
        $this->actingAs($this->vendor, 'web');
        app(EnableTwoFactorAuthentication::class)($this->vendor);
        $this->vendor->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->postJson($this->base, $this->fields())->assertUnauthorized();
        $this->actingAs($this->vendor, 'web')->withSession(['nexora.two_factor.web' => (string) $this->vendor->id]);
        $this->store->update(['status' => 'inactive']);
        $this->vendor->unsetRelation('store');
        $this->postJson($this->base, $this->fields())->assertForbidden();
        $this->assertDatabaseCount('products', 0);
    }
}
