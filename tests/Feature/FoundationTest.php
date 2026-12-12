<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_laravel_renders_the_approved_homepage_with_public_catalog_bindings(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $baseline = $this->frontendBaseline();

        // Publication is now authorized. Keep the original source baseline intact;
        // geometry checks compare the existing components using equal catalog data.
        $this->assertSame($baseline['homepage_sha256'], hash_file('sha256', $baseline['source'].'/index.html'));
        $response->assertViewIs('front.pages.index')->assertViewHas('publicCatalog')
            ->assertSee('id="featured-stores"', false)->assertSee('class="mall-chips"', false)
            ->assertSee('id="nexora-public-data"', false);
    }

    public function test_approved_assets_remain_unchanged_except_documented_backend_integration(): void
    {
        $integration = json_decode(file_get_contents(base_path('docs/phase3/frontend-integration.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($this->frontendBaseline()['public_files'] as $file) {
            $path = public_path($file['path']);

            if (isset($integration['moved_pages'][$file['path']])) {
                $this->assertFileDoesNotExist($path, 'A public HTML copy would bypass Laravel middleware.');
                $this->assertFileExists(resource_path('views/'.$integration['moved_pages'][$file['path']]));

                continue;
            }
            $hash = $integration['updated_scripts'][$file['path']]['sha256'] ?? $file['sha256'];
            $this->assertFileExists($path);
            $this->assertSame($hash, hash_file('sha256', $path), $file['path']);
        }
    }

    public function test_existing_homepage_links_redirect_to_the_laravel_homepage(): void
    {
        $this->get('/index.html')->assertRedirect('/');
    }

    public function test_unconfigured_package_write_routes_are_not_exposed(): void
    {
        $this->post('/multira/translations/products/name', [
            'name' => 'Unapproved change',
            'locale' => 'en',
            'name_translations' => ['en' => 'Changed'],
        ])->assertNotFound();

        $this->post('/admin/dashboard', ['name' => 'Unapproved role'])
            ->assertStatus(405);
    }

    private function frontendBaseline(): array
    {
        return json_decode(
            file_get_contents(base_path('docs/foundation/frontend-baseline.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }
}
