<?php

use App\Support\PackageRegistry;
use Tests\TestCase;

uses(TestCase::class);

/*
 * /features/accessibility: a page that teaches. Each lesson names its WCAG 2.2
 * criteria, says how Fancy Dev Kit meets them (each point tied to the react-fancy
 * release it shipped in), and demos the real components.
 *
 * PHP cannot render the React page, so this pins the props, the lesson list,
 * the criteria, and that the page claims only what fancy-i18n 0.1 does.
 */

const ACCESSIBILITY_DIR = 'resources/js/Pages/Features/Accessibility';

/** The lessons, in page order, with the WCAG criteria each must name. */
const ACCESSIBILITY_LESSONS = [
    'contrast' => ['1.4.3', '1.4.11'],
    'focus' => ['2.1.1', '2.4.3', '2.4.7', '2.4.11'],
    'language' => ['3.1.1', '3.1.2'],
    'targets' => ['2.5.8', '2.5.5'],
    'codes' => ['1.3.5', '3.3.8'],
    'status' => ['4.1.3'],
    'agents' => [],
];

function accessibilityPage(TestCase $test): array
{
    $html = $test->get('/features/accessibility')->assertOk()->getContent();
    preg_match('#<script data-page="app" type="application/json">(.*?)</script>#s', $html, $page);

    return json_decode($page[1] ?? '{}', true) ?? [];
}

/** @return array<string, string> */
function accessibilitySources(): array
{
    $files = [];
    foreach (glob(base_path(ACCESSIBILITY_DIR.'/*')) ?: [] as $path) {
        $files[basename($path)] = (string) file_get_contents($path);
    }

    return $files;
}

it('serves the Accessibility page on react-fancy, the one installable member', function () {
    $page = accessibilityPage($this);

    expect($page['component'] ?? null)->toBe('Features/Accessibility/Index')
        ->and(array_column($page['props']['feature']['members'], 'slug'))->toBe(['react-fancy'])
        ->and($page['props']['feature']['course'])->toBeNull();
});

it('teaches every lesson in order, each with its WCAG criteria', function () {
    $index = accessibilitySources()['Index.tsx'];

    preg_match_all('#<Lesson\s+id="([a-z]+)"#', $index, $ids);
    expect($ids[1])->toBe(array_keys(ACCESSIBILITY_LESSONS));

    foreach (ACCESSIBILITY_LESSONS as $id => $codes) {
        preg_match('#<Lesson\s+id="'.$id.'".*?criteria=\{(\[.*?\])\}#s', $index, $block);
        foreach ($codes as $code) {
            expect($block[1] ?? '')->toContain("code: \"{$code}\"");
        }
    }
});

it('names the releases the owner listed', function () {
    $index = accessibilitySources()['Index.tsx'];

    // Outlines at 3:1 (6.15), per-option lang/dir (6.13), OTP autofill (6.14),
    // the off-limits fence (agent-integrations 0.58).
    expect($index)->toContain('react-fancy 6.15.0', 'react-fancy 6.13.0', 'react-fancy 6.14.0', 'agent-integrations 0.58.0')
        ->toContain('--fancy-border-strong', '--fancy-text-muted', 'data-agent-off-limits');
});

it('demos the real components, and measures instead of typing numbers', function () {
    $sources = accessibilitySources();

    expect($sources['ContrastDemo.tsx'])->toContain('<Input', '<Select', 'measureAgainst(')
        ->and($sources['FocusDemo.tsx'])->toContain('<Modal', 'document.activeElement')
        ->and($sources['LanguageDemo.tsx'])->toContain('lang: "ar", dir: "rtl"', '<Select')
        ->and($sources['TargetSizeDemo.tsx'])->toContain('getBoundingClientRect')
        ->and($sources['OtpDemo.tsx'])->toContain('<OtpInput', 'autocomplete')
        ->and($sources['LiveRegionDemo.tsx'])->toContain('<ReorderableGrid', 'data-react-fancy-reorderable-grid-live');

    foreach (['ContrastDemo.tsx', 'FocusDemo.tsx', 'LanguageDemo.tsx', 'TargetSizeDemo.tsx', 'OtpDemo.tsx', 'LiveRegionDemo.tsx'] as $file) {
        expect($sources[$file])->toContain('from "@particle-academy/react-fancy"');
    }
});

it('says what fancy-i18n 0.1 does, and that the kit components do not read it', function () {
    $index = accessibilitySources()['Index.tsx'];

    expect($index)->toContain('data-a11y-i18n="fancy-i18n"')
        ->toContain('npm install @particle-academy/fancy-i18n')
        ->toContain('href="/packages/fancy-i18n"')
        // 0.1 ships the runtime only. Until a kit component depends on it, the
        // page may not suggest that installing it translates the kit.
        ->toContain('do not read from it')
        ->not->toContain('is coming');

    // The claim above, checked: the day react-fancy adopts it, this fails and
    // the copy changes with it.
    $manifest = json_decode((string) file_get_contents(base_path('node_modules/@particle-academy/react-fancy/package.json')), true, 512, JSON_THROW_ON_ERROR);
    expect($manifest['name'])->toBe('@particle-academy/react-fancy')
        ->and(($manifest['dependencies'] ?? []) + ($manifest['peerDependencies'] ?? []))->not->toHaveKey('@particle-academy/fancy-i18n');
});

it('lists fancy-i18n as a published package, with a page', function () {
    $package = PackageRegistry::findAny('fancy-i18n');

    expect(PackageRegistry::PLANNED)->not->toHaveKey('fancy-i18n')
        ->and($package)->not->toBeNull()
        ->and($package['repo'])->toBe('Particle-Academy/fancy-i18n')
        ->and($package['npm'])->toBe('@particle-academy/fancy-i18n');
    $this->get('/packages/fancy-i18n')->assertOk();
});
