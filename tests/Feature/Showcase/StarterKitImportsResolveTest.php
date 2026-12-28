<?php

use App\Http\Controllers\Showcase\StarterKitController;
use Tests\TestCase;

uses(TestCase::class);

/*
 * Every file a downloaded kit imports is in the zip.
 *
 * Kit.tsx is copied out of this app, so a relative import that works here can
 * point outside the zip. The Workflow Studio kit imported this app's own
 * FlowEditor wrapper that way, and its download could not build (2026-12-28).
 */
it('ships every file its sources import', function (string $slug) {
    $response = $this->get("/starter-kits/{$slug}/download.zip")->assertOk();
    $zip = new ZipArchive;
    expect($zip->open($response->getFile()->getPathname()))->toBeTrue();

    $names = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $names[] = $zip->getNameIndex($i);
    }

    $missing = [];
    $checked = 0;
    foreach (array_filter($names, fn (string $n): bool => preg_match('/\.tsx?$/', $n) === 1) as $name) {
        // Only at the start of a line: the IDE kit shows sample code, imports
        // included, inside its strings.
        preg_match_all('/^(?:import\b|export\b|\})[^;\n]*["\']((?:\.{1,2}|@)\/[^"\']+)["\']/m', $zip->getFromName($name), $imports);

        foreach ($imports[1] as $import) {
            $checked++;
            $path = str_starts_with($import, '@/') ? "{$slug}-starter/src/".substr($import, 2) : dirname($name).'/'.$import;

            $parts = [];
            foreach (explode('/', $path) as $part) {
                if ($part === '..') {
                    array_pop($parts);
                } elseif ($part !== '.') {
                    $parts[] = $part;
                }
            }
            $target = implode('/', $parts);

            if (array_intersect([$target, "$target.ts", "$target.tsx", "$target/index.ts", "$target/index.tsx"], $names) === []) {
                $missing[] = "{$name} imports {$import}";
            }
        }
    }
    $zip->close();

    // main.tsx alone imports ./index.css and ./App, and App imports ./Kit.
    expect($checked)->toBeGreaterThanOrEqual(3)
        ->and($missing)->toBe([]);
})->with(fn () => array_column(StarterKitController::kits(), 'slug'));
