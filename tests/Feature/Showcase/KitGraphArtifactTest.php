<?php

use App\Support\FeatureSites;
use App\Support\PackageRegistry;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

/*
 * The kit's dependency map (owner, 2026-11-27): every catalogue package in
 * PackageRegistry is a node, and every dependency between two of OUR packages
 * is a link, typed runtime, peer or dev. Third-party packages never appear
 * (owner clarification, same day): no react, laravel or three.
 *
 * The edges come from what is PUBLISHED: each package's latest version on npm,
 * Packagist and PyPI, never a local checkout. `php artisan kit-graph:build`
 * asks once and writes the committed artifact resources/registry/kit-graph.json
 * that the fancy-graph demos draw. The last tests fail when that artifact is
 * stale: a catalogue package it has no node for, or an installed version newer
 * than the one it read.
 */

function kitGraphArtifact(): array
{
    return json_decode((string) File::get(resource_path('registry/kit-graph.json')), true);
}

function kitGraphBuild(TestCase $test, array $fakes, string $only): array
{
    Http::preventStrayRequests();
    Http::fake($fakes);

    $out = storage_path('framework/testing/kit-graph-'.uniqid().'.json');
    $test->artisan('kit-graph:build', ['--output' => $out, '--only' => $only])->assertSuccessful();

    return json_decode((string) File::get($out), true);
}

it('links our packages from their published manifests, typed runtime, peer or dev, and drops everything third-party', function () {
    $graph = kitGraphBuild($this, [
        'registry.npmjs.org/@particle-academy%2Ffancy-graph/latest' => Http::response([
            'version' => '0.2.3',
            'dependencies' => ['d3-force' => '^3.0.0'],
            'peerDependencies' => [
                'react' => '^19.0.0',
                '@particle-academy/react-fancy' => '>=5.13.0',
                '@particle-academy/fancy-3d-three' => '>=0.3.0 <2.0',
            ],
            'devDependencies' => ['vitest' => '^3.0.0', '@particle-academy/fancy-3d' => '^0.4.0'],
        ]),
        'registry.npmjs.org/@particle-academy%2Ffancy-3d-three/latest' => Http::response([
            'version' => '0.3.4',
            'dependencies' => ['three' => '^0.170.0', '@particle-academy/fancy-3d' => '>=0.4.0 <2.0'],
        ]),
        'registry.npmjs.org/@particle-academy%2Ffancy-3d/latest' => Http::response(['version' => '0.4.1']),
        'registry.npmjs.org/@particle-academy%2Freact-fancy/latest' => Http::response([
            'version' => '6.30.0',
            'peerDependencies' => ['react' => '^19.0.0'],
        ]),
        // Minified p2: the newest release first, later entries carry only what changed.
        'repo.packagist.org/p2/particle-academy/holy-sheet.json' => Http::response([
            'minified' => 'composer/2.0',
            'packages' => ['particle-academy/holy-sheet' => [
                ['version' => 'v2.15.1', 'require' => ['php' => '^8.4'], 'require-dev' => ['particle-academy/fancy-conformance' => '0.37.0', 'pestphp/pest' => '^5.0']],
                ['version' => 'v2.15.0'],
            ]],
        ]),
        // Polyglot: published to all three. A 404 on one is an answer, not a failure.
        'registry.npmjs.org/@particle-academy%2Ffancy-conformance/latest' => Http::response('Not Found', 404),
        'pypi.org/pypi/fancy-conformance/json' => Http::response('Not Found', 404),
        'repo.packagist.org/p2/particle-academy/fancy-conformance.json' => Http::response([
            'minified' => 'composer/2.0',
            'packages' => ['particle-academy/fancy-conformance' => [['version' => '0.37.0', 'require' => ['php' => '^8.4']]]],
        ]),
    ], 'fancy-graph,fancy-3d-three,fancy-3d,react-fancy,holy-sheet,fancy-conformance');

    $slugs = array_column($graph['nodes'], 'id');
    sort($slugs);

    expect($slugs)->toBe(['fancy-3d', 'fancy-3d-three', 'fancy-conformance', 'fancy-graph', 'holy-sheet', 'react-fancy']);

    $links = array_map(fn (array $l): string => "{$l['source']} -> {$l['target']} ({$l['kind']})", $graph['links']);
    sort($links);

    expect($links)->toBe([
        'fancy-3d-three -> fancy-3d (runtime)',
        'fancy-graph -> fancy-3d (dev)',
        'fancy-graph -> fancy-3d-three (peer)',
        'fancy-graph -> react-fancy (peer)',
        'holy-sheet -> fancy-conformance (dev)',
    ]);

    $node = collect($graph['nodes'])->keyBy('id');
    expect($node['fancy-graph']['version'])->toBe('0.2.3')
        ->and($node['holy-sheet']['version'])->toBe('2.15.1')
        ->and($node['holy-sheet']['registry'])->toBe('composer')
        ->and($node['fancy-graph']['ecosystem'])->toBe('ts')
        ->and($node['holy-sheet']['ecosystem'])->toBe('php')
        ->and($node['fancy-graph']['group'])->toBe(PackageRegistry::findAny('fancy-graph')['group'])
        ->and($node['fancy-graph']['href'])->toBe('/packages/fancy-graph')
        ->and($node['fancy-graph']['label'])->toBe(PackageRegistry::findAny('fancy-graph')['name']);
});

it('names the Features each package belongs to, and when the version it read was released', function () {
    $releases = storage_path('framework/testing/kit-graph-releases-'.uniqid().'.json');
    File::ensureDirectoryExists(dirname($releases));
    File::put($releases, json_encode(['releases' => [
        ['slug' => 'fancy-graph', 'registry' => 'npm', 'version' => '0.4.0', 'published_at' => '2026-11-28T09:00:00Z'],
        ['slug' => 'fancy-graph', 'registry' => 'npm', 'version' => '0.3.0', 'published_at' => '2026-11-28T00:05:43Z'],
    ]]));

    Http::preventStrayRequests();
    Http::fake([
        'registry.npmjs.org/@particle-academy%2Ffancy-graph/latest' => Http::response(['version' => '0.4.0']),
        'registry.npmjs.org/@particle-academy%2Freact-fancy/latest' => Http::response(['version' => '6.30.0']),
    ]);
    $out = storage_path('framework/testing/kit-graph-'.uniqid().'.json');
    $this->artisan('kit-graph:build', ['--output' => $out, '--only' => 'fancy-graph,react-fancy', '--releases' => $releases])->assertSuccessful();
    $graph = json_decode((string) File::get($out), true);
    $node = collect($graph['nodes'])->keyBy('id');

    expect($node['fancy-graph']['releasedAt'])->toBe('2026-11-28T09:00:00Z')
        // No entry for the version read: no date, never a guessed one.
        ->and($node['react-fancy']['releasedAt'])->toBeNull()
        ->and($node['fancy-graph']['features'])->toContain('ai')->toContain('3d')
        ->and(array_column($graph['features'], 'slug'))->toBe(FeatureSites::slugs());
});

it('commits the Features of every package as FeatureSites lists them', function () {
    $graph = kitGraphArtifact();
    $expected = [];
    foreach (FeatureSites::all() as $feature) {
        foreach ($feature['memberSlugs'] as $member) {
            $expected[$member][] = $feature['slug'];
        }
    }

    expect(array_column($graph['features'], 'slug'))->toBe(FeatureSites::slugs(), 'Run `php artisan kit-graph:build` and commit it.');
    foreach ($graph['nodes'] as $node) {
        expect($node['features'])->toBe($expected[$node['id']] ?? [], "{$node['id']}: run `php artisan kit-graph:build` and commit it.");
    }
});

it('reads PyPI requirements, and an extra as an optional (peer) or dev dependency', function () {
    $py = collect([...PackageRegistry::all(), ...PackageRegistry::companions()])
        ->filter(fn (array $p): bool => isset($p['pypi']))->values();
    [$a, $b, $c] = [$py[0], $py[1], $py[2]];

    $graph = kitGraphBuild($this, [
        "pypi.org/pypi/{$a['pypi']}/json" => Http::response(['info' => [
            'version' => '1.2.0',
            'requires_dist' => [
                str_replace('_', '-', strtoupper($b['pypi'])).'>=0.3',
                "{$c['pypi']}[fast]>=1; extra == \"connectors\"",
                'pytest>=8; extra == "dev"',
                "{$b['pypi']}; extra == \"test\"",
                'httpx>=0.27',
            ],
        ]]),
        "pypi.org/pypi/{$b['pypi']}/json" => Http::response(['info' => ['version' => '0.3.1', 'requires_dist' => null]]),
        "pypi.org/pypi/{$c['pypi']}/json" => Http::response(['info' => ['version' => '1.0.0']]),
    ], "{$a['slug']},{$b['slug']},{$c['slug']}");

    $links = array_map(fn (array $l): string => "{$l['source']} -> {$l['target']} ({$l['kind']})", $graph['links']);
    sort($links);

    $expected = [
        "{$a['slug']} -> {$b['slug']} (dev)",
        "{$a['slug']} -> {$b['slug']} (runtime)",
        "{$a['slug']} -> {$c['slug']} (peer)",
    ];
    sort($expected);

    expect($links)->toBe($expected);
});

it('fails and writes nothing when a registry does not answer', function () {
    Http::preventStrayRequests();
    Http::fake([
        'registry.npmjs.org/@particle-academy%2Freact-fancy/latest' => Http::response(['version' => '6.30.0']),
        'registry.npmjs.org/@particle-academy%2Ffancy-graph/latest' => Http::response('down', 503),
    ]);

    $out = storage_path('framework/testing/kit-graph-'.uniqid().'.json');
    $this->artisan('kit-graph:build', ['--output' => $out, '--only' => 'react-fancy,fancy-graph'])->assertFailed();

    expect(File::exists($out))->toBeFalse();
});

it('commits a graph of only our packages, every link between two of them', function () {
    $graph = kitGraphArtifact();
    $ids = array_column($graph['nodes'], 'id');

    expect($graph['links'])->not->toBeEmpty()
        ->and(array_unique($ids))->toHaveCount(count($ids));

    foreach ($graph['nodes'] as $node) {
        expect(PackageRegistry::findAny($node['id']))->not->toBeNull()
            ->and($node['href'])->toBe("/packages/{$node['id']}")
            ->and($node['ecosystem'])->toBeIn(['ts', 'php', 'py', 'polyglot']);
    }
    foreach ($graph['links'] as $link) {
        expect($ids)->toContain($link['source'])->toContain($link['target'])
            ->and($link['kind'])->toBeIn(['runtime', 'peer', 'dev'])
            ->and($link['source'])->not->toBe($link['target']);
    }
});

it('has a node for every catalogue package', function () {
    $catalogue = array_column([...PackageRegistry::all(), ...PackageRegistry::companions()], 'slug');
    $ids = array_column(kitGraphArtifact()['nodes'], 'id');
    sort($catalogue);
    sort($ids);

    expect($ids)->toBe($catalogue, 'resources/registry/kit-graph.json is missing catalogue packages. Run `php artisan kit-graph:build` and commit it.');
});

it('read at least the version of every first-party package this app installs', function () {
    $installed = ['npm' => [], 'composer' => []];
    foreach (json_decode(File::get(base_path('package-lock.json')), true)['packages'] ?? [] as $path => $meta) {
        if (preg_match('#^node_modules/(@particle-academy/[^/]+)$#', $path, $m)) {
            $installed['npm'][$m[1]] = $meta['version'];
        }
    }
    $composer = json_decode(File::get(base_path('composer.lock')), true);
    foreach ([...$composer['packages'] ?? [], ...$composer['packages-dev'] ?? []] as $meta) {
        if (str_starts_with($meta['name'], 'particle-academy/')) {
            $installed['composer'][$meta['name']] = ltrim($meta['version'], 'v');
        }
    }

    $nodes = collect(kitGraphArtifact()['nodes'])->keyBy('id');
    $stale = [];
    $checked = 0;
    foreach ([...PackageRegistry::all(), ...PackageRegistry::companions()] as $pkg) {
        $version = isset($pkg['npm'])
            ? ($installed['npm'][$pkg['npm']] ?? null)
            : (isset($pkg['composer']) ? ($installed['composer'][$pkg['composer']] ?? null) : null);
        if ($version === null) {
            continue;
        }
        $checked++;

        $read = $nodes[$pkg['slug']]['version'] ?? null;
        if ($read === null || version_compare($version, $read, '>')) {
            $stale[] = "{$pkg['slug']}: installs {$version}, the graph read ".($read ?? 'nothing');
        }
    }

    expect($checked)->toBeGreaterThan(30);
    expect($stale)->toBe([], implode("\n", [
        'resources/registry/kit-graph.json is behind what this app installs:',
        ...array_map(fn ($l) => '  '.$l, $stale),
        'Run `php artisan kit-graph:build` and commit the artifact.',
    ]));
});

it('draws the dependency map in both demos, with a link-kind filter, a package link and the overlay', function () {
    $fixtures = (string) File::get(resource_path('js/Pages/Packages/fancyGraphFixtures.ts'));
    $demo2d = (string) File::get(resource_path('js/Pages/Packages/fancyGraphDemo.tsx'));
    $demo3d = (string) File::get(resource_path('js/Pages/Packages/fancyGraph3dDemo.tsx'));

    expect($fixtures)->toContain('registry/kit-graph.json')
        // The hand-written knowledge graph, with its three.js and Babylon nodes, is gone.
        ->not->toContain('"three.js"')
        ->not->toContain('"Babylon.js"');

    foreach ([$demo2d, $demo3d] as $demo) {
        expect($demo)->toContain('controls={KitGraphControls}')
            ->toContain('data-graph-demo-links')
            ->toContain('data-graph-demo-type');
    }

    expect($demo2d)->toContain('href={`/packages/${');

    // The 3D map opens as a cosmos (owner, 2026-11-27, with fancy-graph 0.3.0).
    expect($demo3d)->toContain('initialPreset = "cosmos"');
});
