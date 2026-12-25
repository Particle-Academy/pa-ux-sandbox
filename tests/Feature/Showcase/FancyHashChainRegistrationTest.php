<?php

use App\Support\PackageFamily;
use App\Support\PackageRegistry;
use Tests\TestCase;

uses(TestCase::class);

it('lists published fancy-hash-chain as a headless PHP platform package, no longer planned', function () {
    expect(PackageRegistry::PLANNED)->not->toHaveKey('fancy-hash-chain');

    $package = PackageRegistry::findAny('fancy-hash-chain');
    expect($package)->not->toBeNull()
        ->and($package['name'])->toBe('particle-academy/fancy-hash-chain')
        ->and($package['composer'])->toBe('particle-academy/fancy-hash-chain')
        ->and($package['packagist'])->toBe('particle-academy/fancy-hash-chain')
        ->and($package['repo'])->toBe('Particle-Academy/fancy-hash-chain')
        ->and($package['group'])->toBe('platform')
        ->and($package['ecosystem'])->toBe('php')
        ->and($package['kind'])->toBe('headless');

    expect(PackageFamily::groupFor('fancy-hash-chain')['group'])->toBe('platform');
});

it('lists fancy-hash-chain publicly, beside the other headless backends', function () {
    // Headless packages are companions, as fancy-http-guard is.
    expect(collect(PackageRegistry::companions())->pluck('slug'))->toContain('fancy-hash-chain');
    expect(PackageRegistry::isHidden('fancy-hash-chain'))->toBeFalse();
});
