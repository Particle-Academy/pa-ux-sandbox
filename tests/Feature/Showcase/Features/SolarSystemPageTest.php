<?php

use Illuminate\Support\Facades\File;
use Tests\TestCase;

uses(TestCase::class);

/*
 * /features/3d/solar-system: the real solar system as a fancy-graph cosmos,
 * under the 3D Feature and linked from the AI Feature as its knowledge-graph
 * example. Pest cannot render React, so this pins the Inertia page, its head,
 * the links into it and the source that draws it; tests/js covers the data.
 */

function solarSystemPage(TestCase $test): array
{
    $html = $test->get('/features/3d/solar-system')->assertOk()->getContent();
    preg_match('#<script data-page="app" type="application/json">(.*?)</script>#s', $html, $match);

    return ['html' => $html, 'page' => json_decode($match[1] ?? '{}', true) ?? []];
}

it('renders under the 3D Feature, with its own head', function () {
    ['html' => $html, 'page' => $page] = solarSystemPage($this);

    expect($page['component'] ?? null)->toBe('Features/ThreeD/SolarSystem')
        ->and($page['props']['feature']['slug'])->toBe('3d')
        ->and($html)->toContain('<title inertia>The solar system, right now')
        ->and($html)->toContain('rel="canonical" href="'.rtrim(config('app.url'), '/').'/features/3d/solar-system"');
});

it('draws the sky now from the data module, with the scrubber, fact cards, breadcrumbs, controls and sources', function () {
    $view = (string) File::get(resource_path('js/Pages/Features/ThreeD/SolarSystemView.tsx'));
    $page = (string) File::get(resource_path('js/Pages/Features/ThreeD/SolarSystem.tsx'));

    expect($view)
        ->toContain('from "@/lib/solar-system"')
        ->toContain('skyAt(instant)')
        ->toContain('useRef(Date.now())')
        ->toContain('from "@particle-academy/fancy-graph/three"')
        ->toContain('controls={SolarControls}')
        ->toContain('onBreadcrumbsChange')
        ->toContain('withSunwardTails')
        // Owner, 2026-11-28: orbit paths on by default, the focused body's lit;
        // no light links (an arc between planets reads as a flight path), the
        // families as constellations that start switched off.
        ->toContain('skyAt(instant, { light: false })')
        ->toContain('orbitPaths(instant)')
        ->toContain('solarOrbitPaths(paths)')
        ->toContain('{ orbits: true, constellations: false }')
        ->toContain('data-solar-scrubber')
        ->toContain('data-solar-play')
        ->toContain('data-solar-now')
        ->toContain('<FactCard');

    expect($page)
        ->toContain('PROVENANCE')
        ->toContain('SOURCES')
        ->toContain('data-solar-provenance');
});

it('is linked from the 3D and AI Features and from the nav', function () {
    foreach (['ThreeD/Index.tsx', 'Ai/Index.tsx'] as $file) {
        expect((string) File::get(resource_path('js/Pages/Features/'.$file)))->toContain('<SolarSystemLink');
    }
    expect((string) File::get(resource_path('js/Pages/Features/ThreeD/SolarSystemLink.tsx')))->toContain('href="/features/3d/solar-system"')
        ->and((string) File::get(resource_path('js/Pages/Features/shared/featurePages.ts')))->toContain('"/features/3d/solar-system"');

    $layout = (string) File::get(resource_path('js/Pages/Layout.tsx'));
    $menu = (string) File::get(resource_path('js/Pages/Features/shared/FeaturesMenu.tsx'));
    expect($menu)->toContain('FEATURE_PAGES.map')
        ->and(substr_count($layout, 'FEATURE_PAGES.map'))->toBe(2);
});

it('lists the page in the sitemap', function () {
    $this->get('/sitemap.xml')->assertOk()->assertSee('/features/3d/solar-system', false);
});

it('writes public copy without QA verdicts or disclaimers', function () {
    $copy = (string) File::get(resource_path('js/Pages/Features/ThreeD/SolarSystem.tsx'))
        .File::get(resource_path('js/Pages/Features/ThreeD/SolarSystemView.tsx'))
        .File::get(resource_path('js/Pages/Features/ThreeD/SolarSystemLink.tsx'));

    foreach (['approximat', 'not to scale', 'disclaimer', 'may be inaccurate', 'verdict', 'score'] as $word) {
        expect(stripos($copy, $word))->toBeFalse("Public copy contains \"{$word}\".");
    }
});
