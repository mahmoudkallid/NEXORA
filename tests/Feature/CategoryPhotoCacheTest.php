<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryPhotoCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_image_revalidates_but_hidden_and_deleted_categories_never_return_304(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('category-images/cache.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
        $category = Category::create(['code' => 'photo-cache', 'name' => 'Photo', 'is_visible' => true, 'image_path' => 'category-images/cache.png']);
        $url = '/owner/categories/'.$category->id.'/photo';
        $response = $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-cache, private');
        $etag = $response->headers->get('ETag');
        $this->assertNotEmpty($etag);
        $this->get($url, ['If-None-Match' => $etag])->assertStatus(304);
        $category->update(['is_visible' => false]);
        $this->get($url, ['If-None-Match' => $etag])->assertNotFound();
        $category->update(['is_visible' => true]);
        $category->delete();
        $this->get($url, ['If-None-Match' => $etag])->assertNotFound();
    }

    public function test_replacing_the_photo_invalidates_the_old_etag(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('category-images/first.png', 'first image');
        Storage::disk('local')->put('category-images/next.png', 'different image');
        $category = Category::create(['code' => 'photo-replace', 'name' => 'Photo', 'is_visible' => true, 'image_path' => 'category-images/first.png']);
        $url = '/owner/categories/'.$category->id.'/photo';
        $etag = $this->get($url)->assertOk()->headers->get('ETag');
        $category->update(['image_path' => 'category-images/next.png']);
        $response = $this->get($url, ['If-None-Match' => $etag])->assertOk();
        $this->assertSame('different image', file_get_contents($response->baseResponse->getFile()->getPathname()));
        $this->assertNotSame($etag, $response->headers->get('ETag'));
    }
}
