<?php

use App\Support\FeatureSites;
use App\Support\PackageRegistry;
use Tests\TestCase;

uses(TestCase::class);

/*
 * CC-fancy-0062: @particle-academy/fancy-graph is published on npm (0.3.0
 * since 2026-11-27: the opt-in GraphViewControls overlay and its color, a 3D
 * preset that changes in place, a fit that frames whole nodes, and the
 * redesigned cosmos).
 * Registered in PLANNED on 2026-11-24 before it was built; it moves to META +
 * all() now that consumers can install it, joins the 3D feature (its 3D view
 * runs on fancy-3d-three), and gets a page per component with a live demo.
 */
it('lists fancy-graph as a built, visible surface package and no longer as planned', function () {
    expect(PackageRegistry::PLANNED)->not->toHaveKey('fancy-graph');

    $package = collect(PackageRegistry::all())->firstWhere('slug', 'fancy-graph');

    expect($package)->not->toBeNull()
        ->and($package['npm'])->toBe('@particle-academy/fancy-graph')
        ->and($package['repo'])->toBe('Particle-Academy/fancy-graph')
        ->and($package['group'])->toBe('surfaces')
        ->and($package['ecosystem'])->toBe('ts')
        ->and($package['kind'])->toBe('ui')
        ->and(strtolower($package['tagline']))->not->toContain('not yet started')
        ->and(array_column($package['components'], 'slug'))->toBe(['graph-view', 'graph-view-3d'])
        ->and(PackageRegistry::isHidden('fancy-graph'))->toBeFalse();
});

it('installs fancy-graph from npm, with the fancy-3d-three its 3D view needs', function () {
    $manifest = json_decode((string) file_get_contents(base_path('package.json')), true);
    $lock = json_decode((string) file_get_contents(base_path('package-lock.json')), true);

    $installed = $lock['packages']['node_modules/@particle-academy/fancy-graph'] ?? [];

    // A sibling range, never a caret on a 0.x (RULES.md, inter-package ranges).
    // kit:dogfood checks that the installed version is the newest.
    // 0.5.0 is the floor: GraphView3D's `overlay`, which carries the solar
    // system's breadcrumbs, Fly to and fact card and the kit map's selection
    // into full screen (0.4.0 brought the cosmos lenses both views use).
    // fancy-3d-three 0.5.1 releases its WebGL context on unmount.
    expect($manifest['dependencies']['@particle-academy/fancy-graph'] ?? null)->toBe('>=0.5.0 <2.0')
        ->and($manifest['dependencies']['@particle-academy/fancy-3d-three'] ?? null)->toBe('>=0.5.1 <2.0')
        ->and($installed['resolved'] ?? '')->toStartWith('https://registry.npmjs.org/@particle-academy/fancy-graph/-/')
        ->and(version_compare($installed['version'] ?? '0', '0.5.0', '>='))->toBeTrue();
});

it('serves the package page and both component pages', function (string $path) {
    $this->get($path)->assertOk();
})->with(['/packages/fancy-graph', '/packages/fancy-graph/graph-view', '/packages/fancy-graph/graph-view-3d']);

it('puts fancy-graph in the 3D feature, which the nav links', function () {
    expect(FeatureSites::find('3d')['memberSlugs'])->toContain('fancy-graph')
        ->and(array_column(FeatureSites::nav(), 'href'))->toContain('/features/3d');
});

it('demos a 2D and a 3D view with more than one preset, from Fancy components', function () {
    $demo2d = (string) file_get_contents(resource_path('js/Pages/Packages/fancyGraphDemo.tsx'));
    $demo3d = (string) file_get_contents(resource_path('js/Pages/Packages/fancyGraph3dDemo.tsx'));
    $feature = (string) file_get_contents(resource_path('js/Pages/Features/ThreeD/GraphDemo.tsx'));

    expect($demo2d)->toContain('from "@particle-academy/fancy-graph"')
        ->toContain('<GraphView')
        ->toContain('from "@particle-academy/react-fancy"')
        ->toContain('"clustered"')
        ->toContain('"hierarchy"');

    expect($demo3d)->toContain('from "@particle-academy/fancy-graph/three"')
        ->toContain('<GraphView3D')
        ->toContain('"cosmos"')
        ->toContain('"layered"')
        // 0.2.2 changes a 3D preset in place, so the remount workaround is gone.
        ->not->toContain('key={preset}');

    expect($feature)->toContain('fancyGraphDemo')->toContain('fancyGraph3dDemo');

    // The overlay that clears a selection and switches orbits, links and motion.
    expect($demo2d)->toContain('from "@particle-academy/fancy-graph/controls"')
        ->toContain('<GraphViewControls {...props} color="violet" />');
    foreach ([$demo2d, $demo3d] as $demo) {
        expect($demo)->toContain('controls={KitGraphControls}');
    }
});
