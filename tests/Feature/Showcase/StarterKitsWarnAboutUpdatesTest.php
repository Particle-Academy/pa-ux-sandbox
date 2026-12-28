<?php

use App\Http\Controllers\Showcase\StarterKitController;
use Tests\TestCase;

uses(TestCase::class);

/*
 * Every downloadable starter kit tells people when a new version is live, and
 * points to the optional package that shows what is new (owner, 2026-12-28).
 *
 * Read from the generated zip, one test per kit, because the zip is what
 * somebody downloads.
 */

function starterKitFiles(string $slug): array
{
    $response = test()->get("/starter-kits/{$slug}/download.zip");
    expect($response->getStatusCode())->toBe(200);

    $zip = new ZipArchive;
    expect($zip->open($response->getFile()->getPathname()))->toBeTrue();

    $files = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $files[substr($zip->getNameIndex($i), strlen("{$slug}-starter/"))] = $zip->getFromIndex($i);
    }
    $zip->close();

    return $files;
}

dataset('downloadable kits', fn () => array_column(StarterKitController::kits(), 'slug'));

it('installs the app updater and mounts it once', function (string $slug) {
    $files = starterKitFiles($slug);
    $manifest = json_decode($files['package.json'], true, 512, JSON_THROW_ON_ERROR);

    expect(array_key_exists('@particle-academy/fancy-app-update', $manifest['dependencies']))->toBeTrue()
        ->and($files['src/main.tsx'])
        ->toContain('import { AppUpdateAlert } from "@particle-academy/fancy-app-update";')
        ->and(substr_count($files['src/main.tsx'], '<AppUpdateAlert'))->toBe(1)
        // The dev server reloads the page itself; a prompt there is noise.
        ->and($files['src/main.tsx'])->toContain('enabled={import.meta.env.PROD}')
        // What types import.meta.env, so `npm run typecheck` passes.
        ->and($files['src/vite-env.d.ts'] ?? '')->toContain('vite/client');
})->with('downloadable kits');

it('points to the optional what is new package, without installing it', function (string $slug) {
    $files = starterKitFiles($slug);
    $manifest = json_decode($files['package.json'], true, 512, JSON_THROW_ON_ERROR);

    expect($files['src/main.tsx'])->toContain('@particle-academy/fancy-whats-new')
        ->and($files['README.md'])->toContain('npm install @particle-academy/fancy-whats-new')
        ->and(array_key_exists('@particle-academy/fancy-whats-new', $manifest['dependencies']))->toBeFalse();
})->with('downloadable kits');

it('says so on the Laravel starter kit docs page', function () {
    $page = $this->get('/docs/starter-kit.md')->assertOk()->getContent();

    expect($page)->toContain('appUpdate')->toContain('/packages/fancy-app-update')->toContain('/packages/fancy-whats-new');
});

it('tells an agent choosing a kit', function () {
    $tool = file_get_contents(app_path('Mcp/Tools/StartProject.php'));

    expect($tool)->toContain('fancy-app-update')->toContain('fancy-whats-new');
});
