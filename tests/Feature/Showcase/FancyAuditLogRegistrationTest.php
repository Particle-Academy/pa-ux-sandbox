<?php

use App\Support\PackageFamily;
use App\Support\PackageRegistry;
use Tests\TestCase;

uses(TestCase::class);

it('lists published fancy-audit-log as a headless PHP platform package, no longer planned', function () {
    expect(PackageRegistry::PLANNED)->not->toHaveKey('fancy-audit-log');

    $package = PackageRegistry::findAny('fancy-audit-log');
    expect($package)->not->toBeNull()
        ->and($package['name'])->toBe('particle-academy/fancy-audit-log')
        ->and($package['composer'])->toBe('particle-academy/fancy-audit-log')
        ->and($package['packagist'])->toBe('particle-academy/fancy-audit-log')
        ->and($package['repo'])->toBe('Particle-Academy/fancy-audit-log')
        ->and($package['group'])->toBe('platform')
        ->and($package['ecosystem'])->toBe('php')
        ->and($package['kind'])->toBe('headless');

    expect(PackageFamily::groupFor('fancy-audit-log')['group'])->toBe('platform');
});

it('lists fancy-audit-log publicly, beside the other headless backends', function () {
    // Headless packages are companions, as fancy-http-guard is.
    expect(collect(PackageRegistry::companions())->pluck('slug'))->toContain('fancy-audit-log');
    expect(PackageRegistry::isHidden('fancy-audit-log'))->toBeFalse();
});
