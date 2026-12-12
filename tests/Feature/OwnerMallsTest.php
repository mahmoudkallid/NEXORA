<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Mall;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;
use Tests\TestCase;

class OwnerMallsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
    }

    private function owner(?array $abilities = null, bool $enabled = true): Admin
    {
        $owner = Admin::create(['name' => 'مالك', 'email' => 'owner@example.test', 'password' => 'Private-owner-123', 'status' => 'active']);
        $role = Role::where('name', 'owner')->firstOrFail();
        if ($abilities !== null) {
            $role->updateWithAbilities(['name' => $role->name, 'abilities' => array_fill_keys($abilities, 'allow')]);
        }
        $owner->roles()->sync([$role->id]);
        if ($enabled) {
            app(EnableTwoFactorAuthentication::class)($owner);
            $owner->forceFill(['two_factor_confirmed_at' => now()])->save();
        }
        $this->actingAs($owner, 'admin')->withSession(['nexora.two_factor.admin' => (string) $owner->id]);

        return $owner;
    }

    private function fields(array $changes = []): array
    {
        return array_replace([
            'name' => 'مول النور', 'city' => 'حلب', 'description' => 'مول جديد',
            'state' => 'active', 'cover' => Mall::COVERS[0],
        ], $changes);
    }

    private function mall(): Mall
    {
        return Mall::create(['name' => 'مول الحمرا', 'slug' => 'alhamra', 'city' => 'الدانا', 'status' => 'active']);
    }

    private function cover(string $name = 'cover.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }

    public function test_owner_mall_endpoints_require_the_right_guard_portal_and_confirmed_two_factor(): void
    {
        $mall = $this->mall();
        $this->getJson('/owner/malls')->assertUnauthorized();
        $this->postJson('/owner/malls', $this->fields())->assertUnauthorized();
        $this->putJson('/owner/malls/'.$mall->id, $this->fields(['version' => 0]))->assertUnauthorized();
        $this->patchJson('/owner/malls/'.$mall->id.'/state', ['state' => 'paused', 'version' => 0])->assertUnauthorized();
        $this->deleteJson('/owner/malls/'.$mall->id, ['version' => 0])->assertUnauthorized();
        $this->getJson('/owner/malls/'.$mall->id.'/cover')->assertUnauthorized();
        $owner = $this->owner(enabled: false);
        $this->postJson('/owner/malls', $this->fields())->assertStatus(423);
        $this->assertDatabaseCount('malls', 1);
        app(EnableTwoFactorAuthentication::class)($owner);
        $owner->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->actingAs($owner->fresh(), 'admin')->withSession(['nexora.two_factor.admin' => 'other']);
        $this->postJson('/owner/malls', $this->fields())->assertUnauthorized();
        $this->assertGuest('admin');
    }

    public function test_customer_and_mall_manager_cannot_mutate_platform_malls(): void
    {
        $mall = $this->mall();
        $customer = User::create(['name' => 'زبون', 'email' => 'customer@example.test', 'password' => 'Private-test-123']);
        $this->actingAs($customer, 'web')->postJson('/owner/malls', $this->fields())->assertUnauthorized();
        $manager = Admin::create(['name' => 'مدير', 'email' => 'manager@example.test', 'password' => 'Private-test-123', 'mall_id' => $mall->id, 'status' => 'active']);
        $manager->roles()->sync([Role::where('name', 'mall_manager')->value('id')]);
        $this->actingAs($manager, 'admin')->withSession(['nexora.two_factor.admin' => (string) $manager->id]);
        $this->getJson('/owner/malls')->assertForbidden();
        $this->postJson('/owner/malls', $this->fields())->assertForbidden();
        $this->putJson('/owner/malls/'.$mall->id, $this->fields(['version' => 0]))->assertForbidden();
        $this->patchJson('/owner/malls/'.$mall->id.'/state', ['state' => 'paused', 'version' => 0])->assertForbidden();
        $this->deleteJson('/owner/malls/'.$mall->id, ['version' => 0])->assertForbidden();
        $this->assertSame('active', $mall->fresh()->status);
        $this->assertDatabaseCount('malls', 1);
    }

    public function test_individual_abilities_are_enforced_and_form_is_hidden_for_read_only_owners(): void
    {
        $mall = $this->mall();
        $this->owner(['platform.view', 'mall.view']);
        $this->getJson('/owner/malls')->assertOk()->assertJsonCount(1, 'malls');
        $this->get('/owner/dashboard')->assertOk()->assertDontSee('id="ownerMallForm"', false);
        $this->postJson('/owner/malls', $this->fields())->assertForbidden();
        $this->putJson('/owner/malls/'.$mall->id, $this->fields(['version' => 0]))->assertForbidden();
        $this->patchJson('/owner/malls/'.$mall->id.'/state', ['state' => 'paused', 'version' => 0])->assertForbidden();
        $this->deleteJson('/owner/malls/'.$mall->id, ['version' => 0])->assertForbidden();
    }

    public function test_owner_without_mall_view_cannot_read_directory_or_cover_and_bootstrap_omits_malls(): void
    {
        $mall = $this->mall();
        $this->owner(['platform.view']);
        $this->getJson('/owner/malls')->assertForbidden();
        $this->getJson('/owner/malls/'.$mall->id.'/cover')->assertForbidden();
        $this->get('/owner/dashboard')->assertOk()->assertDontSee($mall->name)->assertDontSee('id="ownerMallForm"', false);
    }

    public function test_create_and_update_persist_arabic_fields_and_ignore_privileged_fields(): void
    {
        $this->owner();
        $created = $this->postJson('/owner/malls', $this->fields([
            'slug' => 'attacker-id', 'cover_path' => '../../.env', 'status' => 'inactive', 'deleted_at' => now(), 'super_admin' => true,
        ]))->assertCreated()->assertJsonPath('mall.name', 'مول النور')->assertJsonPath('mall.state', 'active')->assertJsonPath('mall.version', 1);
        $mall = Mall::firstOrFail();
        $this->assertNotSame('attacker-id', $mall->slug);
        $this->assertNull($mall->cover_path);
        $this->assertFalse($mall->trashed());
        $this->assertSame('حلب', $mall->city);
        $this->putJson('/owner/malls/'.$mall->id, $this->fields([
            'name' => 'مول النور الجديد', 'city' => 'الدانا', 'state' => 'paused', 'version' => 1, 'cover' => Mall::COVERS[2],
        ]))->assertOk()->assertJsonPath('mall.version', 2)->assertJsonPath('mall.state', 'paused')->assertJsonPath('mall.image', Mall::COVERS[2]);
        $this->assertSame('inactive', $mall->fresh()->status);
        $this->getJson('/owner/malls')->assertOk()->assertJsonPath('malls.0.name', 'مول النور الجديد');
        $this->get('/owner/dashboard')->assertOk()->assertSee('id="ownerMallForm"', false)->assertSee('name="_token"', false);
        $this->assertSame($created->json('mall.recordId'), $mall->id);
    }

    public function test_duplicate_name_and_city_remain_unique_including_archived_records(): void
    {
        $mall = $this->mall();
        $this->owner();
        $this->postJson('/owner/malls', $this->fields(['name' => $mall->name, 'city' => $mall->city]))
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/owner/malls', $this->fields(['name' => $mall->name, 'city' => 'حلب']))->assertCreated();
        $this->deleteJson('/owner/malls/'.$mall->id, ['version' => 0])->assertOk();
        $this->postJson('/owner/malls', $this->fields(['name' => $mall->name, 'city' => $mall->city]))
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertSame(2, Mall::withTrashed()->count());
    }

    public function test_stale_edits_status_changes_and_undo_cannot_overwrite_newer_versions(): void
    {
        $mall = $this->mall();
        $this->owner();
        $this->putJson('/owner/malls/'.$mall->id, $this->fields(['version' => 0]))->assertOk()->assertJsonPath('mall.version', 1);
        $this->putJson('/owner/malls/'.$mall->id, $this->fields(['name' => 'تعديل قديم', 'version' => 0]))->assertConflict();
        $this->patchJson('/owner/malls/'.$mall->id.'/state', ['state' => 'paused', 'version' => 0])->assertConflict();
        $this->deleteJson('/owner/malls/'.$mall->id, ['version' => 0])->assertConflict();
        $this->patchJson('/owner/malls/'.$mall->id.'/state', ['state' => 'paused', 'version' => 1])->assertOk()->assertJsonPath('mall.version', 2);
        $this->patchJson('/owner/malls/'.$mall->id.'/state', ['state' => 'active', 'version' => 1])->assertConflict();
        $this->assertSame('مول النور', $mall->fresh()->name);
        $this->assertSame('inactive', $mall->fresh()->status);
        $this->assertSame(2, $mall->fresh()->version);
    }

    public function test_archive_restore_and_pause_preserve_records_and_block_dependent_work_access(): void
    {
        $mall = $this->mall();
        $store = Store::create(['mall_id' => $mall->id, 'name' => 'متجر', 'slug' => 'store', 'status' => 'active']);
        $manager = Admin::create(['name' => 'مدير', 'email' => 'manager@example.test', 'password' => 'Private-test-123', 'mall_id' => $mall->id, 'status' => 'active']);
        $manager->roles()->sync([Role::where('name', 'mall_manager')->value('id')]);
        $this->assertTrue($manager->canEnterPortal('admin'));
        $this->owner();
        $this->patchJson('/owner/malls/'.$mall->id.'/state', ['state' => 'paused', 'version' => 0])->assertOk();
        $this->assertFalse($manager->fresh()->canEnterPortal('admin'));
        $this->deleteJson('/owner/malls/'.$mall->id, ['version' => 1])->assertOk()->assertJsonPath('mall.state', 'archived');
        $this->assertSoftDeleted('malls', ['id' => $mall->id]);
        $this->assertModelExists($store);
        $this->assertModelExists($manager);
        $this->assertFalse($manager->fresh()->canEnterPortal('admin'));
        $this->getJson('/owner/malls')->assertOk()->assertJsonPath('malls.0.state', 'archived');
        $this->seed(\Database\Seeders\MallSeeder::class);
        $this->assertSame(1, Mall::withTrashed()->count());
        $this->assertSoftDeleted('malls', ['id' => $mall->id]);
        $this->putJson('/owner/malls/'.$mall->id, $this->fields(['version' => 2]))->assertConflict();
        $this->patchJson('/owner/malls/'.$mall->id.'/state', ['state' => 'active', 'version' => 2])->assertOk()->assertJsonPath('mall.version', 3);
        $this->assertFalse($mall->fresh()->trashed());
        $this->assertTrue($manager->fresh()->canEnterPortal('admin'));
        $this->assertSame($mall->id, $store->fresh()->mall_id);
    }

    public function test_uploaded_covers_are_private_persist_and_are_replaced_without_orphan_files(): void
    {
        $this->owner();
        $this->post('/owner/malls', $this->fields(['cover_file' => $this->cover()]), ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('mall.uploadedCover', true);
        $mall = Mall::firstOrFail();
        $first = $mall->cover_path;
        Storage::disk('local')->assertExists($first);
        $this->get('/owner/malls/'.$mall->id.'/cover')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->post('/owner/malls/'.$mall->id, $this->fields(['_method' => 'PUT', 'version' => 1, 'cover' => 'stored']), ['Accept' => 'application/json'])->assertOk();
        $this->assertSame($first, $mall->fresh()->cover_path);
        $this->post('/owner/malls/'.$mall->id, $this->fields(['_method' => 'PUT', 'version' => 2, 'cover' => 'stored', 'cover_file' => $this->cover('replacement.png')]), ['Accept' => 'application/json'])->assertOk();
        Storage::disk('local')->assertMissing($first);
        $replacement = $mall->fresh()->cover_path;
        Storage::disk('local')->assertExists($replacement);
        $this->putJson('/owner/malls/'.$mall->id, $this->fields(['version' => 3]))->assertOk()->assertJsonPath('mall.uploadedCover', false);
        Storage::disk('local')->assertMissing($replacement);
        $this->getJson('/owner/malls/'.$mall->id.'/cover')->assertNotFound();
    }

    public function test_invalid_payloads_and_files_are_rejected_before_storage_or_database_changes(): void
    {
        $this->owner();
        foreach ([
            ['name' => []], ['city' => []], ['name' => str_repeat('a', 101)], ['description' => str_repeat('a', 601)],
            ['state' => 'archived'], ['cover' => '../../.env'], ['cover' => 'https://example.test/image.png'], ['cover' => 'stored'],
            ['version' => 0], ['cover_file' => ['malformed']],
        ] as $invalid) {
            $this->postJson('/owner/malls', $this->fields($invalid))->assertUnprocessable();
        }
        foreach ([UploadedFile::fake()->createWithContent('image.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'), UploadedFile::fake()->createWithContent('fake.png', '<?php echo "bad";'), $this->cover('large.png')->size(550)] as $file) {
            $this->post('/owner/malls', $this->fields(['cover_file' => $file]), ['Accept' => 'application/json'])
                ->assertUnprocessable()->assertJsonValidationErrors('cover_file');
        }
        $this->assertDatabaseCount('malls', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_csrf_is_required_for_every_mall_mutation(): void
    {
        $mall = $this->mall();
        $this->owner();
        $this->app['env'] = 'local';
        $this->postJson('/owner/malls', $this->fields())->assertStatus(419);
        $this->putJson('/owner/malls/'.$mall->id, $this->fields(['version' => 0]))->assertStatus(419);
        $this->patchJson('/owner/malls/'.$mall->id.'/state', ['state' => 'paused', 'version' => 0])->assertStatus(419);
        $this->deleteJson('/owner/malls/'.$mall->id, ['version' => 0])->assertStatus(419);
        $this->assertSame(0, $mall->fresh()->version);
    }
}
