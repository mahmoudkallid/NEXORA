<?php
namespace Tests\Feature;
use App\Models\Mall;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class StoreMapRemovalTest extends TestCase
{
    use RefreshDatabase;
    public function test_all_3d_maps_are_removed_while_the_store_directory_remains(): void
    {
        $this->assertFalse(Route::has('catalog.map'));
        $this->assertFalse(Route::has('dashboard.store-map.edit'));
        $this->assertFalse(Route::has('dashboard.store-map.update'));
        $this->get('/mall/map.html?mall=1')->assertNotFound();
        $this->get('/admin/dashboard/stores/1/map')->assertNotFound();
        $this->assertFileDoesNotExist(public_path('assets/mall-map/index.html'));
        $mall = Mall::create(['name' => 'Mall', 'slug' => 'without-map', 'city' => 'City', 'status' => 'active']);
        $this->get('/mall/index.html?mall='.$mall->id)->assertOk()->assertSee('id="stores"', false)
            ->assertDontSee('#mall-map', false)->assertDontSee('nx-mall-map-frame', false);
        $this->get('/')->assertOk()->assertDontSee('id="openMallMap"', false)->assertDontSee('id="mallMapFrame"', false);
        $this->get('/assets/nexora-3d.html')->assertNotFound();
    }
}
