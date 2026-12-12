<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Floor;
use App\Models\Mall;
use App\Models\Store;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;
use Tests\TestCase;

class MallStoresTest extends TestCase
{
    use RefreshDatabase;

    private Mall $mall;

    private Admin $manager;

    private Floor $floor;

    private string $base = '/admin/dashboard';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->mall = Mall::create(['name' => 'مول حلب', 'slug' => 'test', 'city' => 'حلب', 'status' => 'active']);
        $this->manager = Admin::create(['mall_id' => $this->mall->id, 'name' => 'مدير', 'email' => 'manager@example.test', 'password' => 'Private-password-123', 'status' => 'active']);
        $this->manager->roles()->sync([Role::where('name', 'mall_manager')->value('id')]);
        $this->floor = $this->mall->floors()->create(['name' => 'الأرضي', 'capacity' => 2]);
        $this->actingAs($this->manager, 'admin');
    }

    private function fields(array $changes = []): array
    {
        return array_replace(['name' => 'متجر الاختبار', 'category' => 'fashion', 'floor' => $this->floor->id, 'unit' => 'G-101', 'description' => 'وصف المتجر', 'state' => 'active'], $changes);
    }

    private function createStore(array $changes = []): Store
    {
        $id = $this->postJson($this->base.'/stores', $this->fields($changes))->assertCreated()->json('store.recordId');

        return Store::findOrFail($id);
    }

    public function test_optional_manager_creates_edits_and_lists_only_their_sql_floors(): void
    {
        $floor = $this->postJson($this->base.'/floors', ['name' => 'الأول', 'capacity' => 10])->assertCreated()
            ->assertJsonPath('floor.version', 1)->json('floor.id');
        $this->putJson($this->base.'/floors/'.$floor, ['name' => 'الطابق الأول', 'capacity' => 12, 'version' => 1])
            ->assertOk()->assertJsonPath('floor.version', 2)->assertJsonPath('floor.capacity', 12);
        $this->getJson($this->base.'/floors')->assertOk()->assertJsonCount(2, 'floors');
        $this->assertDatabaseHas('floors', ['id' => $floor, 'mall_id' => $this->mall->id, 'name' => 'الطابق الأول']);
        $this->assertFalse($this->manager->hasEnabledTwoFactorAuthentication());
    }

    public function test_store_crud_persists_fields_and_uses_server_owned_mall_and_slug(): void
    {
        $store = $this->createStore(['state' => 'pending']);
        $this->assertSame($this->mall->id, $store->mall_id);
        $this->assertSame($this->floor->id, $store->floor_id);
        $this->assertSame('inactive', $store->status);
        $this->assertTrue($store->pending_approval);
        $this->assertStringStartsWith('store-', $store->slug);
        $this->putJson($this->base.'/stores/'.$store->id, $this->fields(['name' => 'اسم جديد', 'unit' => 'G-102', 'category' => 'electronics', 'state' => 'active', 'version' => 1]))
            ->assertOk()->assertJsonPath('store.version', 2)->assertJsonPath('store.category', 'electronics')->assertJsonPath('store.adminState', 'active');
        $this->assertSame($store->slug, $store->fresh()->slug);
        $this->assertFalse($store->fresh()->pending_approval);
        $this->getJson($this->base.'/stores/'.$store->id)->assertOk()->assertJsonPath('floor.name', 'الأرضي');
        $this->get($this->base)->assertOk()->assertSee('adminStoreFields')->assertSee('G-102')
            ->assertViewHas('adminData', fn ($data) => $data['stores'][0]['name'] === 'اسم جديد' && $data['stores'][0]['floor'] === (string) $this->floor->id);
    }

    public function test_pause_activate_and_approve_are_saved_and_versioned(): void
    {
        $store = $this->createStore(['state' => 'pending', 'unit' => '0']);
        foreach (['active', 'paused', 'active'] as $index => $state) {
            $this->patchJson($this->base.'/stores/'.$store->id.'/state', ['state' => $state, 'version' => $index + 1])
                ->assertOk()->assertJsonPath('store.adminState', $state)->assertJsonPath('store.version', $index + 2);
        }
        $this->assertDatabaseHas('stores', ['id' => $store->id, 'status' => 'active', 'pending_approval' => false]);
    }

    public function test_units_are_reserved_even_for_paused_or_pending_stores_and_released_on_move(): void
    {
        $first = $this->createStore(['state' => 'paused']);
        $this->postJson($this->base.'/stores', $this->fields(['state' => 'pending']))->assertUnprocessable()->assertJsonValidationErrors('unit');
        $this->putJson($this->base.'/stores/'.$first->id, $this->fields(['unit' => 'G-102', 'state' => 'paused', 'version' => 1]))->assertOk();
        $this->createStore();
        $otherFloor = $this->mall->floors()->create(['name' => 'الأول', 'capacity' => 0]);
        $this->createStore(['floor' => $otherFloor->id]);
        $this->assertDatabaseCount('stores', 3);
    }

    public function test_capacity_applies_to_creating_approving_and_moving_active_stores_atomically(): void
    {
        $this->floor->update(['capacity' => 1]);
        $first = $this->createStore();
        $this->postJson($this->base.'/stores', $this->fields(['unit' => 'G-102']))->assertUnprocessable()->assertJsonValidationErrors('floor');
        $pending = $this->createStore(['unit' => 'G-102', 'state' => 'pending']);
        $this->patchJson($this->base.'/stores/'.$pending->id.'/state', ['state' => 'active', 'version' => 1])->assertUnprocessable();
        $this->assertSame(1, $pending->fresh()->version);
        $otherFloor = $this->mall->floors()->create(['name' => 'الأول', 'capacity' => 1]);
        $other = $this->createStore(['floor' => $otherFloor->id]);
        $this->putJson($this->base.'/stores/'.$other->id, $this->fields(['unit' => 'G-103', 'version' => 1]))->assertUnprocessable();
        $this->assertSame($otherFloor->id, $other->fresh()->floor_id);
        $this->assertSame('G-101', $other->fresh()->unit);
        $this->patchJson($this->base.'/stores/'.$first->id.'/state', ['state' => 'paused', 'version' => 1])->assertOk();
        $this->patchJson($this->base.'/stores/'.$pending->id.'/state', ['state' => 'active', 'version' => 1])->assertOk();
    }

    public function test_capacity_cannot_shrink_below_active_count_and_zero_means_unspecified(): void
    {
        $this->createStore();
        $this->createStore(['unit' => 'G-102']);
        $this->putJson($this->base.'/floors/'.$this->floor->id, ['name' => 'الأرضي', 'capacity' => 1, 'version' => 1])->assertUnprocessable()->assertJsonValidationErrors('capacity');
        $this->assertSame(2, $this->floor->fresh()->capacity);
        $this->putJson($this->base.'/floors/'.$this->floor->id, ['name' => 'الأرضي', 'capacity' => 0, 'version' => 1])->assertOk();
        $this->createStore(['unit' => 'G-103']);
    }

    public function test_stale_store_and_floor_edits_and_status_changes_return_conflicts(): void
    {
        $store = $this->createStore();
        $this->putJson($this->base.'/stores/'.$store->id, $this->fields(['name' => 'الأحدث', 'version' => 1]))->assertOk();
        $this->putJson($this->base.'/stores/'.$store->id, $this->fields(['version' => 1]))->assertConflict();
        $this->patchJson($this->base.'/stores/'.$store->id.'/state', ['state' => 'paused', 'version' => 1])->assertConflict();
        $this->putJson($this->base.'/floors/'.$this->floor->id, ['name' => 'الجديد', 'capacity' => 2, 'version' => 1])->assertOk();
        $this->putJson($this->base.'/floors/'.$this->floor->id, ['name' => 'القديم', 'capacity' => 2, 'version' => 1])->assertConflict();
        $this->assertSame('الأحدث', $store->fresh()->name);
        $this->assertSame('الجديد', $this->floor->fresh()->name);
    }

    public function test_cross_mall_reads_and_all_mutations_are_scoped(): void
    {
        $otherMall = Mall::create(['name' => 'مول آخر', 'slug' => 'other', 'city' => 'إدلب', 'status' => 'active']);
        $otherFloor = $otherMall->floors()->create(['name' => 'سري', 'capacity' => 0]);
        $otherStore = $otherMall->stores()->create(['name' => 'متجر سري', 'slug' => 'secret', 'status' => 'active']);
        $this->getJson($this->base.'/floors')->assertJsonCount(1, 'floors')->assertDontSee('سري');
        $this->getJson($this->base.'/stores/'.$otherStore->id)->assertNotFound();
        $this->putJson($this->base.'/stores/'.$otherStore->id, $this->fields(['version' => 0]))->assertNotFound();
        $this->patchJson($this->base.'/stores/'.$otherStore->id.'/state', ['state' => 'paused', 'version' => 0])->assertNotFound();
        $this->putJson($this->base.'/floors/'.$otherFloor->id, ['name' => 'غير مسموح', 'capacity' => 0, 'version' => 1])->assertNotFound();
        $this->postJson($this->base.'/stores', $this->fields(['floor' => $otherFloor->id]))->assertUnprocessable()->assertJsonValidationErrors('floor');
        $this->assertSame('active', $otherStore->fresh()->status);
    }

    public function test_privileged_fields_invalid_categories_units_and_floor_values_are_rejected(): void
    {
        foreach (['mall_id' => $this->mall->id, 'floor_id' => $this->floor->id, 'status' => 'active', 'pending_approval' => true, 'slug' => 'custom', 'id' => 99] as $key => $value) {
            $this->postJson($this->base.'/stores', $this->fields([$key => $value]))->assertUnprocessable()->assertJsonValidationErrors($key);
        }
        foreach (['floor' => 99999, 'unit' => '', 'category' => 'unknown', 'state' => 'archived'] as $key => $value) {
            $this->postJson($this->base.'/stores', $this->fields([$key => $value]))->assertUnprocessable()->assertJsonValidationErrors($key);
        }
        $this->postJson($this->base.'/floors', ['name' => 'الأرضي', 'capacity' => 1])->assertUnprocessable();
        $this->postJson($this->base.'/floors', ['name' => 'جديد', 'capacity' => -1])->assertUnprocessable();
        $this->postJson($this->base.'/floors', ['name' => 'جديد', 'capacity' => 1, 'mall_id' => $this->mall->id])->assertUnprocessable();
        $this->assertDatabaseCount('stores', 0);
    }

    public function test_read_only_manager_has_no_write_controls_or_write_access(): void
    {
        $role = Role::where('name', 'mall_manager')->firstOrFail();
        $role->updateWithAbilities(['name' => 'mall_manager', 'abilities' => ['mall.dashboard' => 'allow', 'store.view' => 'allow']]);
        $this->manager->unsetRelation('roles');
        $this->get($this->base)->assertOk()->assertDontSee('id="adminStoreFields"', false)->assertDontSee('id="adminFloorFields"', false);
        $this->getJson($this->base.'/floors')->assertOk();
        $this->postJson($this->base.'/floors', ['name' => 'الأول', 'capacity' => 0])->assertForbidden();
        $this->postJson($this->base.'/stores', $this->fields())->assertForbidden();
        $this->putJson($this->base.'/floors/'.$this->floor->id, ['name' => 'جديد', 'capacity' => 0, 'version' => 1])->assertForbidden();
        $store = $this->mall->stores()->create(['name' => 'متجر', 'slug' => 'store', 'status' => 'active']);
        $this->putJson($this->base.'/stores/'.$store->id, $this->fields(['version' => 0]))->assertForbidden();
        $this->patchJson($this->base.'/stores/'.$store->id.'/state', ['state' => 'paused', 'version' => 0])->assertForbidden();
    }

    public function test_no_floor_and_legacy_stores_require_assignment_before_activation(): void
    {
        $store = $this->mall->stores()->create(['name' => 'قديم', 'slug' => 'legacy', 'status' => 'inactive']);
        $this->patchJson($this->base.'/stores/'.$store->id.'/state', ['state' => 'active', 'version' => 0])->assertUnprocessable();
        $this->assertNull($store->fresh()->floor_id);
        $this->putJson($this->base.'/stores/'.$store->id, $this->fields(['version' => 0]))->assertOk();
        $this->assertSame($this->floor->id, $store->fresh()->floor_id);
        $this->postJson($this->base.'/stores', $this->fields(['floor' => '', 'unit' => 'G-102']))->assertUnprocessable();
    }

    public function test_enabled_manager_still_requires_second_factor_and_disabled_malls_block_writes(): void
    {
        app(EnableTwoFactorAuthentication::class)($this->manager);
        $this->manager->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->postJson($this->base.'/floors', ['name' => 'الأول', 'capacity' => 1])->assertUnauthorized();
        $this->actingAs($this->manager, 'admin')->withSession(['nexora.two_factor.admin' => (string) $this->manager->id]);
        $this->postJson($this->base.'/floors', ['name' => 'الأول', 'capacity' => 1])->assertCreated();
        $this->mall->update(['status' => 'inactive']);
        $this->manager->unsetRelation('mall');
        $this->postJson($this->base.'/stores', $this->fields())->assertForbidden();
    }

    public function test_guests_and_unassigned_owners_cannot_create_mall_resources(): void
    {
        Auth::guard('admin')->logout();
        $this->postJson($this->base.'/stores', $this->fields())->assertUnauthorized();
        $this->postJson($this->base.'/floors', ['name' => 'الأول', 'capacity' => 0])->assertUnauthorized();
        $owner = Admin::create(['name' => 'مالك', 'email' => 'owner@example.test', 'password' => 'Private-password-123', 'status' => 'active']);
        $owner->forceFill(['super_admin' => true])->save();
        app(EnableTwoFactorAuthentication::class)($owner);
        $owner->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($owner, 'admin')->withSession(['nexora.two_factor.admin' => (string) $owner->id]);
        $this->postJson($this->base.'/stores', $this->fields())->assertForbidden();
        $this->postJson($this->base.'/floors', ['name' => 'الأول', 'capacity' => 0])->assertForbidden();
        $this->assertNull($owner->fresh()->mall_id);
        $this->assertDatabaseCount('stores', 0);
    }
}
