<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Mall;
use App\Models\Store;
use App\Models\StorePreference;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Melbedran\RolePermession\Models\Role;
use Tests\TestCase;

class StoreCardImagesTest extends TestCase
{
    use RefreshDatabase;

    private Mall $mall;
    private Store $store;
    private int $floor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
        Category::firstOrCreate(['code' => 'fashion'], ['name' => 'Fashion', 'is_visible' => true]);
        $this->mall = Mall::create(['name' => 'Mall', 'slug' => 'images-mall', 'city' => 'City', 'status' => 'active']);
        $this->floor = $this->mall->floors()->create(['name' => 'Ground', 'capacity' => 10])->id;
        $this->store = $this->mall->stores()->create(['name' => 'Store', 'slug' => 'images-store', 'category' => 'fashion', 'floor_id' => $this->floor, 'unit' => 'G1', 'status' => 'active']);
        $manager = Admin::create(['name' => 'Manager', 'email' => 'images-manager@example.test', 'password' => 'Private-test-123', 'mall_id' => $this->mall->id, 'status' => 'active']);
        $manager->roles()->sync([Role::where('name', 'mall_manager')->value('id')]);
        $this->actingAs($manager, 'admin')->withSession(['nexora.admin.version' => $manager->version ?? 0]);
    }

    private function photo(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }

    private function fields(array $extra = []): array
    {
        return array_replace(['_method' => 'PUT', 'name' => 'Store', 'category' => 'fashion', 'floor' => $this->floor, 'unit' => 'G1', 'description' => '', 'state' => 'active', 'version' => $this->store->fresh()->version ?? 0], $extra);
    }

    private function saveImages(array $extra = [])
    {
        return $this->post('/admin/dashboard/stores/'.$this->store->id, $this->fields($extra), ['Accept' => 'application/json']);
    }

    public function test_both_images_are_saved_independently_and_exposed_by_scoped_public_urls(): void
    {
        $this->saveImages(['hero_file' => $this->photo('display.png'), 'logo_file' => $this->photo('logo.png')])->assertOk();
        $store = $this->store->fresh();$preference = $store->preference;
        $this->assertNotSame($preference->hero_path, $preference->logo_path);
        Storage::disk('local')->assertExists([$preference->hero_path, $preference->logo_path]);
        $data = $store->publicData();
        $this->assertStringContainsString('/catalog/stores/'.$store->id.'/hero', $data['hero']);
        $this->assertStringContainsString('/catalog/stores/'.$store->id.'/logo', $data['logo']);
        $this->assertStringNotContainsString('store-branding/', json_encode($data));
        $this->get($data['hero'])->assertOk();$this->get($data['logo'])->assertOk();
        $this->store->update(['status' => 'inactive']);
        $this->get($data['hero'])->assertNotFound();$this->get($data['logo'])->assertNotFound();
    }

    public function test_replacing_logo_keeps_display_image_and_rejects_invalid_and_stale_uploads(): void
    {
        $this->saveImages(['hero_file' => $this->photo('display.png'), 'logo_file' => $this->photo('logo.png')])->assertOk();
        $first = $this->store->fresh()->preference;
        $this->saveImages(['logo_file' => $this->photo('new-logo.png')])->assertOk();
        $next = $this->store->fresh()->preference;
        $this->assertSame($first->hero_path, $next->hero_path);
        Storage::disk('local')->assertMissing($first->logo_path);
        Storage::disk('local')->assertExists([$next->logo_path, $next->hero_path]);
        $this->saveImages(['logo_file' => 'not-a-file'])->assertUnprocessable()->assertJsonValidationErrors('logo_file');
        $this->saveImages(['logo_file' => UploadedFile::fake()->create('fake.png', 1, 'image/png')])->assertUnprocessable();
        $this->saveImages(['logo_file' => $this->photo('stale.png'), 'version' => 999])->assertConflict();
        $this->assertCount(2, Storage::disk('local')->allFiles('store-branding'));
    }

    public function test_failed_save_keeps_both_old_images_and_removes_new_uploads(): void
    {
        $this->saveImages(['hero_file' => $this->photo('display.png'), 'logo_file' => $this->photo('logo.png')])->assertOk();
        $first = $this->store->fresh()->preference;
        $before = Storage::disk('local')->allFiles('store-branding');
        StorePreference::saving(fn () => throw new \RuntimeException('Simulated save failure'));
        try {
            $this->saveImages(['hero_file' => $this->photo('new-display.png'), 'logo_file' => $this->photo('new-logo.png')])->assertStatus(500);
        } finally {
            StorePreference::flushEventListeners();
        }
        $this->assertEqualsCanonicalizing($before, Storage::disk('local')->allFiles('store-branding'));
        $next = $this->store->fresh()->preference;
        $this->assertSame($first->hero_path, $next->hero_path);$this->assertSame($first->logo_path, $next->logo_path);
    }

    public function test_manager_cannot_upload_images_for_a_foreign_mall(): void
    {
        $other = Mall::create(['name' => 'Other', 'slug' => 'other-images', 'city' => 'City', 'status' => 'active']);
        $store = $other->stores()->create(['name' => 'Other store', 'slug' => 'other-store', 'status' => 'active']);
        $this->post('/admin/dashboard/stores/'.$store->id, $this->fields(['logo_file' => $this->photo('foreign.png')]), ['Accept' => 'application/json'])->assertNotFound();
        $this->assertSame([], Storage::disk('local')->allFiles('store-branding'));
    }
}
