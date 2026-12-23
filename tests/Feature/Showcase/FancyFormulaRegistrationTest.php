<?php

use App\Support\PackageContext;
use App\Support\PackageRegistry;
use Tests\TestCase;

uses(TestCase::class);

/*
 * fancy-formula was registered PLANNED on 2026-10-28, the day it was decided,
 * and 0.1.0 reached Packagist the same week. A package that is both planned
 * and built is a list nobody is maintaining (PackageStatusTest), and a
 * published package that is only planned is invisible to /packages, the MCP
 * and kit:status -- the blind spot the catalog audit kept finding.
 */

it('lists published fancy-formula and no longer plans it', function () {
    expect(PackageRegistry::PLANNED)->not->toHaveKey('fancy-formula');

    $package = PackageRegistry::findAny('fancy-formula');

    expect($package)->not->toBeNull()
        ->and($package['composer'])->toBe('particle-academy/fancy-formula')
        ->and($package['packagist'])->toBe('particle-academy/fancy-formula')
        ->and($package['npm'])->toBe('@particle-academy/fancy-formula')
        ->and($package['ecosystem'])->toBe('polyglot')
        ->and($package['kind'])->toBe('headless')
        ->and($package['group'])->toBe('documents')
        ->and(mb_strlen(trim((string) $package['tagline'])))->toBeGreaterThan(40)
        ->and(PackageRegistry::isHidden('fancy-formula'))->toBeFalse();
});

it('retires the planned TypeScript leg, and does not offer a PyPI one', function () {
    // The npm leg shipped at 0.2.0 from the same repo. There is no Python leg,
    // and an install surface would turn `pypi` into a command that 404s.
    expect(PackageRegistry::PLANNED)->not->toHaveKey('fancy-formula-ts')
        ->and(PackageRegistry::findAny('fancy-formula'))->not->toHaveKey('pypi');
});

it('gives fancy-formula curated page context with both install commands', function () {
    $context = PackageContext::find('fancy-formula');

    expect($context)->not->toBeNull()
        ->and($context['how'])->toContain('composer require particle-academy/fancy-formula')
        ->and($context['how'])->toContain('npm install @particle-academy/fancy-formula')
        ->and($context['how'])->not->toContain('PHP only')
        ->and($context['how'])->not->toContain('pip install')
        ->and($context['why'].$context['what'])->toContain('trace');
});

it('gives fancy-formula a package page with its README', function () {
    $this->get('/packages/fancy-formula')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Packages/Show')
        ->where('readmeHtml', fn (string $html) => str_contains($html, 'trace'))
    );
});
