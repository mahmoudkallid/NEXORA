<?php

namespace Tests\Feature;

use App\Models\Mall;
use App\Models\Product;
use App\Models\ShoppingImport;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;
use Tests\TestCase;

class ShoppingCartTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $mall = Mall::create(['name' => 'مول الحمرا', 'slug' => 'alhamra', 'city' => 'الدانا', 'status' => 'active']);
        $store = $mall->stores()->create(['name' => 'المتجر', 'slug' => 'shop', 'category' => 'fashion', 'status' => 'active']);
        $this->product = $store->products()->create(['name' => 'منتج السلة', 'category' => 'ملابس', 'price' => '89.10']);
        $this->product->forceFill(['stock' => 8])->save();
        $this->customer = $this->customer('one@example.test');
        $this->withSession(['nexora.shopping.visitor' => str_repeat('g', 64)]);
    }

    private function customer(string $email): User
    {
        $user = User::create(['name' => 'زبون الاختبار', 'email' => $email, 'password' => 'Private-password-123', 'status' => 'active']);
        $user->roles()->sync([Role::where('name', 'customer')->value('id')]);

        return $user;
    }

    private function state(): array
    {
        return $this->getJson('/customer/shopping-state')->assertOk()->json('state');
    }

    private function version(array $state): array
    {
        return ['context' => $state['context'], 'version' => $state['version']];
    }

    private function add(array $state, int $quantity = 1, array $extra = [])
    {
        return $this->postJson('/customer/cart/items', $extra + $this->version($state) + [
            'product_id' => $this->product->id, 'color' => null, 'size' => null, 'quantity' => $quantity,
        ]);
    }

    public function test_guest_add_update_remove_and_clear_use_real_rows_and_decimal_totals_without_reserving_stock(): void
    {
        $state = $this->state();
        $this->assertFalse($state['customer']);
        $state = $this->add($state, 3)->assertOk()->assertJsonPath('state.total', '267.30')->json('state');
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertSame(8, $this->product->fresh()->stock);
        $id = $state['items'][0]['id'];
        $state = $this->patchJson('/customer/cart/items/'.$id, $this->version($state) + ['quantity' => 2])
            ->assertOk()->assertJsonPath('state.total', '178.20')->json('state');
        $state = $this->deleteJson('/customer/cart/items/'.$id, $this->version($state))->assertOk()->assertJsonPath('state.count', 0)->json('state');
        $state = $this->add($state)->assertOk()->json('state');
        $this->deleteJson('/customer/cart/items', $this->version($state))->assertOk()->assertJsonPath('state.total', '0.00');
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_each_customer_has_an_isolated_persistent_cart_and_cannot_edit_another_customers_item(): void
    {
        $this->actingAs($this->customer, 'web');
        $a = $this->add($this->state())->assertOk()->json('state');
        $other = $this->customer('two@example.test');
        $this->actingAs($other, 'web');
        $b = $this->state();
        $this->assertSame([], $b['items']);
        $this->patchJson('/customer/cart/items/'.$a['items'][0]['id'], $this->version($b) + ['quantity' => 4])->assertNotFound();
        $this->deleteJson('/customer/cart/items/'.$a['items'][0]['id'], $this->version($b))->assertNotFound();
        $this->add($b, 2)->assertOk();
        $this->actingAs($this->customer, 'web');
        $this->assertSame(1, $this->state()['count']);
        $this->assertDatabaseCount('shopping_carts', 2);
        $this->assertDatabaseCount('cart_items', 2);
    }

    public function test_stale_versions_and_old_account_contexts_cannot_overwrite_current_choices(): void
    {
        $this->actingAs($this->customer, 'web');
        $old = $this->state();
        $saved = $this->add($old, 2)->assertOk()->json('state');
        $this->add($old, 3)->assertConflict()->assertJsonPath('state.count', 2);
        $this->patchJson('/customer/cart/items/'.$saved['items'][0]['id'], $this->version($old) + ['quantity' => 6])->assertConflict();
        $this->actingAs($this->customer('two@example.test'), 'web');
        $this->add($saved)->assertConflict()->assertJsonPath('state.count', 0);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_inventory_color_and_size_choices_are_validated_by_the_server(): void
    {
        $this->product->syncOptions([['name' => 'أحمر', 'hex' => '#ff0000']], ['S', 'M'], 8);
        $this->product->save();
        $color = $this->product->colors()->firstOrFail()->public_key;
        $state = $this->state();
        $this->add($state)->assertUnprocessable();
        $this->add($state, 1, ['color' => 'foreign', 'size' => 'S'])->assertUnprocessable();
        $this->add($state, 1, ['color' => $color, 'size' => 'XL'])->assertUnprocessable();
        $state = $this->add($state, 4, ['color' => $color, 'size' => 'S'])->assertOk()->json('state');
        $this->add($state, 1, ['color' => $color, 'size' => 'S'])->assertUnprocessable();
        $state = $this->add($state, 2, ['color' => $color, 'size' => 'M'])->assertOk()->json('state');
        $this->assertSame(2, count($state['items']));
        $this->assertSame('S', $state['items'][0]['size']);
        $this->assertSame(8, $this->product->fresh()->stock);
    }

    public function test_invalid_quantities_prices_store_ids_and_owner_fields_are_rejected(): void
    {
        $state = $this->state();
        foreach (['user_id' => 999, 'cart_id' => 999, 'store_id' => 999, 'price' => '0.01', 'visitor_key' => str_repeat('x', 64), 'owner' => 'victim'] as $field => $value) {
            $this->add($state, 1, [$field => $value])->assertUnprocessable();
        }
        foreach ([0, -1, 9, 100001, 1.5] as $quantity) {
            $this->postJson('/customer/cart/items', $this->version($state) + ['product_id' => $this->product->id, 'quantity' => $quantity])->assertUnprocessable();
        }
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_stock_reduction_reconciles_saved_quantities_and_reports_a_version_conflict(): void
    {
        $state = $this->add($this->state(), 6)->assertOk()->json('state');
        $this->product->forceFill(['stock' => 2, 'price' => '90.20'])->save();
        $latest = $this->patchJson('/customer/cart/items/'.$state['items'][0]['id'], $this->version($state) + ['quantity' => 1])
            ->assertConflict()->assertJsonPath('state.count', 2)->assertJsonPath('state.total', '180.40')->json('state');
        $this->assertNotEmpty($latest['notices']);
        $this->assertDatabaseHas('cart_items', ['quantity' => 2]);
        $this->assertSame($latest['version'], $this->state()['version']);
    }

    public function test_pausing_or_deleting_a_parent_removes_unavailable_cart_lines_and_hides_saved_favorites(): void
    {
        $state = $this->add($this->state())->assertOk()->json('state');
        $state = $this->putJson('/customer/favorites/'.$this->product->id, $this->version($state))->assertOk()->json('state');
        $this->product->store->mall->update(['status' => 'inactive']);
        $hidden = $this->state();
        $this->assertSame([], $hidden['items']);
        $this->assertSame([], $hidden['favorites']);
        $this->add($hidden)->assertNotFound();
        $this->putJson('/customer/favorites/'.$this->product->id, $this->version($hidden))->assertNotFound();
        $this->assertDatabaseCount('favorites', 1);
        $this->product->store->mall->update(['status' => 'active']);
        $this->assertSame([(string) $this->product->id], $this->state()['favorites']);
        $this->product->delete();
        $this->assertSame([], $this->state()['favorites']);
    }

    public function test_favorites_are_idempotent_isolated_and_allow_zero_stock_products(): void
    {
        $this->actingAs($this->customer, 'web');
        $this->product->forceFill(['stock' => 0])->save();
        $state = $this->putJson('/customer/favorites/'.$this->product->id, $this->version($this->state()))->assertOk()->json('state');
        $same = $this->putJson('/customer/favorites/'.$this->product->id, $this->version($state))->assertOk()->json('state');
        $this->assertSame($state['version'], $same['version']);
        $this->assertDatabaseCount('favorites', 1);
        $this->actingAs($this->customer('other@example.test'), 'web');
        $this->deleteJson('/customer/favorites/'.$this->product->id, $this->version($this->state()))->assertOk();
        $this->assertDatabaseCount('favorites', 1);
        $this->actingAs($this->customer, 'web');
        $this->deleteJson('/customer/favorites/'.$this->product->id, $this->version($this->state()))->assertOk()->assertJsonCount(0, 'state.favorites');
    }

    public function test_guest_merge_on_login_unions_favorites_clamps_quantity_and_survives_logout(): void
    {
        $this->actingAs($this->customer, 'web');
        $this->add($this->state(), 6)->assertOk();
        Auth::guard('web')->logout();
        $guest = $this->add($this->state(), 4)->assertOk()->json('state');
        $this->putJson('/customer/favorites/'.$this->product->id, $this->version($guest))->assertOk();
        $this->postJson('/auth/customer/login', ['email' => $this->customer->email, 'password' => 'Private-password-123'])->assertOk();
        $saved = $this->state();
        $this->assertTrue($saved['customer']);
        $this->assertSame(8, $saved['count']);
        $this->assertSame([(string) $this->product->id], $saved['favorites']);
        $this->assertDatabaseCount('shopping_carts', 1);
        $this->postJson('/auth/logout')->assertOk();
        $this->assertSame(0, $this->state()['count']);
        $this->postJson('/auth/customer/login', ['email' => $this->customer->email, 'password' => 'Private-password-123'])->assertOk();
        $this->assertSame(8, $this->state()['count']);
    }

    public function test_enabled_two_factor_accounts_do_not_reveal_or_merge_carts_before_a_valid_challenge(): void
    {
        $this->actingAs($this->customer, 'web');
        $this->add($this->state(), 2)->assertOk();
        app(EnableTwoFactorAuthentication::class)($this->customer);
        $this->customer->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->assertFalse($this->state()['customer']);
        $this->assertSame(0, $this->state()['count']);
        $guest = $this->add($this->state(), 1)->assertOk()->json('state');
        Auth::guard('web')->logout();
        $this->postJson('/auth/customer/login', ['email' => $this->customer->email, 'password' => 'Private-password-123'])->assertOk()->assertJsonPath('two_factor_required', true);
        $this->assertFalse($this->state()['customer']);
        $this->assertSame(1, $this->state()['count']);
        $this->postJson('/auth/customer/two-factor-challenge', ['recovery_code' => $this->customer->recoveryCodes()[0]])->assertOk();
        $this->assertSame(3, $this->state()['count']);
        $this->assertTrue($this->state()['customer']);
    }

    public function test_disabled_or_deleted_customer_sessions_cannot_read_the_account_cart(): void
    {
        $this->actingAs($this->customer, 'web');
        $private = $this->add($this->state(), 2)->assertOk()->json('state');
        $this->customer->update(['status' => 'inactive']);
        $this->assertFalse($this->state()['customer']);
        $this->add($private)->assertConflict()->assertJsonPath('state.count', 0);
        $this->customer->delete();
        $this->assertSame(0, $this->state()['count']);
        $this->assertDatabaseHas('cart_items', ['quantity' => 2]);
    }

    public function test_legacy_import_validates_live_choices_and_is_one_time_across_retries_and_accounts(): void
    {
        $state = $this->state();
        $payload = ['token' => (string) Str::uuid(), 'items' => [['product_id' => $this->product->id, 'color' => null, 'size' => null, 'quantity' => 30]], 'favorites' => [$this->product->id]];
        $saved = $this->postJson('/customer/shopping/import', $this->version($state) + $payload)->assertOk()->assertJsonPath('state.count', 8)->json('state');
        $again = $this->postJson('/customer/shopping/import', $this->version($saved) + $payload)->assertOk()->json('state');
        $this->assertSame($saved['version'], $again['version']);
        $this->assertDatabaseCount('shopping_imports', 1);
        $this->actingAs($this->customer, 'web');
        $this->postJson('/customer/shopping/import', $this->version($this->state()) + $payload)->assertOk()->assertJsonPath('state.count', 0);
        $payload['items'][0]['quantity'] = 2;
        $this->postJson('/customer/shopping/import', $this->version($this->state()) + $payload)->assertConflict();
    }

    public function test_import_receipts_follow_the_guest_merge_without_allowing_duplicate_transfers(): void
    {
        $payload = ['token' => (string) Str::uuid(), 'items' => [['product_id' => $this->product->id, 'quantity' => 2]], 'favorites' => []];
        $this->postJson('/customer/shopping/import', $this->version($this->state()) + $payload)->assertOk();
        $this->postJson('/auth/customer/login', ['email' => $this->customer->email, 'password' => 'Private-password-123'])->assertOk();
        $this->assertSame($this->customer->shoppingCart->id, ShoppingImport::firstOrFail()->shopping_cart_id);
        $this->postJson('/customer/shopping/import', $this->version($this->state()) + $payload)->assertOk()->assertJsonPath('state.count', 2);
    }

    public function test_private_tokens_and_account_fields_never_appear_in_shopping_responses(): void
    {
        $this->actingAs($this->customer, 'web');
        $this->add($this->state())->assertOk()->assertJsonMissingPath('state.user_id')->assertJsonMissingPath('state.visitor_key')
            ->assertDontSee($this->customer->email)->assertDontSee('two_factor_secret')->assertDontSee('image_path');
        $this->get('/')->assertOk()->assertSee('nexora-shopping-data');
    }

    public function test_independent_guest_sessions_cannot_read_or_mutate_each_others_saved_items(): void
    {
        $first = $this->add($this->state(), 2)->assertOk()->json('state');
        $this->withSession(['nexora.shopping.visitor' => str_repeat('h', 64)]);
        $second = $this->state();
        $this->assertSame([], $second['items']);
        $this->assertNotSame($first['context'], $second['context']);
        $this->add($first)->assertConflict()->assertJsonPath('state.count', 0);
        $this->patchJson('/customer/cart/items/'.$first['items'][0]['id'], $this->version($second) + ['quantity' => 1])->assertNotFound();
        $this->assertDatabaseHas('cart_items', ['quantity' => 2]);
    }

    public function test_import_skips_unpublished_or_retired_choices_and_rejects_malformed_payloads(): void
    {
        $state = $this->state();
        $data = ['token' => (string) Str::uuid(), 'items' => [['product_id' => 999999, 'quantity' => 2], ['product_id' => $this->product->id, 'color' => 'retired', 'quantity' => 1]], 'favorites' => [999999]];
        $this->postJson('/customer/shopping/import', $this->version($state) + $data)->assertOk()->assertJsonPath('state.count', 0);
        $data['token'] = (string) Str::uuid();
        $data['items'][0]['price'] = '0.01';
        $this->postJson('/customer/shopping/import', $this->version($this->state()) + $data)->assertUnprocessable();
        $data['items'] = array_fill(0, 301, ['product_id' => $this->product->id, 'quantity' => 1]);
        $this->postJson('/customer/shopping/import', $this->version($this->state()) + $data)->assertUnprocessable();
        $this->assertDatabaseCount('shopping_imports', 1);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_equal_absolute_quantity_is_idempotent_and_string_integer_versions_are_valid(): void
    {
        $state = $this->add($this->state(), 2)->assertOk()->json('state');
        $this->patchJson('/customer/cart/items/'.$state['items'][0]['id'], ['context' => $state['context'], 'version' => (string) $state['version'], 'quantity' => '2'])
            ->assertOk()->assertJsonPath('state.version', $state['version'])->assertJsonPath('state.count', 2);
    }
}
