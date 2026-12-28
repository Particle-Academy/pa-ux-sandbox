<?php

use App\Support\PackageRegistry;
use Tests\TestCase;

uses(TestCase::class);

/*
 * CC-fancy-0041, owner approved 2026-11-14: a Pusher-protocol WebSockets
 * server. Hidden until its first npm publish, listed since 0.1.0 (2026-12-28).
 * Design: .ai/plans/fancy-sockets.md.
 */
it('is built, no longer planned', function () {
    expect(PackageRegistry::PLANNED)->not->toHaveKey('fancy-sockets');

    $meta = (new ReflectionClass(PackageRegistry::class))->getConstant('META');
    expect($meta)->toHaveKey('fancy-sockets')
        ->and($meta['fancy-sockets']['ecosystem'])->toBe('ts')
        ->and($meta['fancy-sockets']['kind'])->toBe('headless');

    $row = collect(PackageRegistry::everything())->firstWhere('slug', 'fancy-sockets');
    expect($row)->not->toBeNull()
        ->and($row['name'])->toBe('@particle-academy/fancy-sockets')
        ->and($row['npm'])->toBe('@particle-academy/fancy-sockets')
        ->and($row['repo'])->toBe('Particle-Academy/fancy-sockets');
});

it('is listed now that its npm name resolves', function () {
    expect(PackageRegistry::isHidden('fancy-sockets'))->toBeFalse();
    $public = collect(PackageRegistry::all())->merge(PackageRegistry::companions())->pluck('slug');
    expect($public)->toContain('fancy-sockets');
    $this->get('/packages/fancy-sockets')->assertOk();
});

it('names the command that npm can run', function () {
    $row = PackageRegistry::findAny('fancy-sockets');
    // Without the scope, npx looks for another package of that name.
    expect($row['tagline'])->toContain('npx @particle-academy/fancy-sockets')
        ->not->toContain('npx fancy-sockets');
});
