<?php

namespace Tests\Feature;

use Filament\Support\Assets\Asset;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Guards the committed build artefacts that an `npm run build` / `composer update` must keep in sync:
 * the Vite manifest in public/build and the Filament assets published to public/css|js/filament.
 */
class FrontendAssetsTest extends TestCase
{
    use RefreshDatabase;

    private const VITE_ENTRYPOINTS = ['resources/css/app.css', 'resources/js/app.js'];

    public function test_vite_hot_file_is_not_committed(): void
    {
        $this->assertFileDoesNotExist(
            public_path('hot'),
            'public/hot makes @vite point at a dev server; it must never ship.',
        );
    }

    public function test_vite_manifest_references_only_existing_build_files(): void
    {
        $manifest = $this->viteManifest();

        foreach (self::VITE_ENTRYPOINTS as $entrypoint) {
            $this->assertArrayHasKey($entrypoint, $manifest, "Vite manifest is missing the {$entrypoint} entrypoint.");
            $this->assertTrue($manifest[$entrypoint]['isEntry'] ?? false, "{$entrypoint} is not marked as an entry.");
        }

        foreach ($manifest as $source => $chunk) {
            $files = array_merge([$chunk['file']], $chunk['css'] ?? [], $chunk['assets'] ?? []);

            foreach ($files as $file) {
                $this->assertFileExists(public_path("build/{$file}"), "Manifest chunk {$source} points at a missing file.");
            }
        }
    }

    public function test_layout_links_the_current_vite_build(): void
    {
        $manifest = $this->viteManifest();
        $response = $this->get('/')->assertOk();

        $response->assertSee('build/'.$manifest['resources/css/app.css']['file'], false)
            ->assertSee('build/'.$manifest['resources/js/app.js']['file'], false);

        foreach ($manifest['resources/js/app.js']['css'] ?? [] as $cssChunk) {
            $response->assertSee("build/{$cssChunk}", false);
        }
    }

    public function test_published_filament_assets_match_the_installed_filament_version(): void
    {
        $assets = array_merge(
            FilamentAsset::getStyles(),
            FilamentAsset::getScripts(),
            FilamentAsset::getAlpineComponents(),
        );

        $this->assertNotEmpty($assets, 'No Filament assets are registered.');

        $stale = [];
        $comparedAssetCount = 0;

        foreach ($assets as $asset) {
            /** @var Asset $asset */
            $source = $asset->getPath();

            if ($asset->isRemote() || blank($source) || ! is_file($source)) {
                continue;
            }

            $published = $asset->getPublicPath();
            $relativePath = str_replace('\\', '/', ltrim(str_replace(public_path(), '', $published), '\\/'));

            if (! is_file($published)) {
                $stale[] = "{$relativePath} (missing)";

                continue;
            }

            $comparedAssetCount++;

            if (md5_file($published) !== md5_file($source)) {
                $stale[] = "{$relativePath} (differs from vendor)";
            }
        }

        $this->assertGreaterThan(0, $comparedAssetCount, 'No local Filament assets were compared.');
        $this->assertSame(
            [],
            $stale,
            "Published Filament assets are out of date. Run `php artisan filament:assets` and commit public/:\n"
            .implode("\n", $stale),
        );
    }

    /**
     * @return array<string, array{file: string, src?: string, isEntry?: bool, css?: list<string>, assets?: list<string>}>
     */
    public function test_fonts_are_self_hosted_and_preloaded(): void
    {
        $html = (string) $this->get('/')->assertOk()->getContent();
        $manifest = json_decode((string) File::get(public_path('build/manifest.json')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        $this->assertStringNotContainsString('fonts.gstatic.com', $html);

        foreach (['inter-cyrillic', 'sofia-sans-cyrillic'] as $font) {
            $file = $manifest["resources/fonts/{$font}.woff2"]['file'];

            $this->assertFileExists(public_path('build/'.$file));
            $this->assertStringContainsString('<link rel="preload" href="'.asset('build/'.$file).'" as="font" type="font/woff2" crossorigin>', $html);
        }
    }

    private function viteManifest(): array
    {
        $path = public_path('build/manifest.json');

        $this->assertFileExists($path, 'public/build/manifest.json is missing. Run `npm run build`.');

        return json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR);
    }
}
