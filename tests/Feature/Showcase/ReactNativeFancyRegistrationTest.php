<?php

use App\Support\PackageRegistry;
use Tests\TestCase;

uses(TestCase::class);

/*
 * The kit's first native package. Planned until its first npm release (0.1.0,
 * 2026-12-30). Council fancy-dev-kit-0029.
 */
it('is listed, no longer planned', function () {
    expect(PackageRegistry::PLANNED)->not->toHaveKey('react-native-fancy')
        ->and(PackageRegistry::isHidden('react-native-fancy'))->toBeFalse();

    $public = collect(PackageRegistry::all())->merge(PackageRegistry::companions())->pluck('slug');
    expect($public)->toContain('react-native-fancy');

    $row = PackageRegistry::findAny('react-native-fancy');
    expect($row['npm'])->toBe('@particle-academy/react-native-fancy')
        ->and($row['repo'])->toBe('Particle-Academy/react-native-fancy');

    $this->get('/packages/react-native-fancy')->assertOk();
});

it('says that it is for phone apps, not the web', function () {
    $row = PackageRegistry::findAny('react-native-fancy');
    expect($row['tagline'])->toContain('iOS and Android')
        ->toContain('Expo')
        ->toContain('react-fancy');
});
