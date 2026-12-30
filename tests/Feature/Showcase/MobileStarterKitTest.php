<?php

use App\Mcp\Tools\StartProject;
use App\Support\PackageRegistry;
use Laravel\Mcp\Request;
use Tests\TestCase;

uses(TestCase::class);

/*
 * The mobile starter kit (council fancy-dev-kit-0030) is an app template on
 * GitHub. It is on no registry, so it carries no npm name: every install surface
 * turns one into `npm install`. Its real command goes in `download`.
 */
const MOBILE_KIT_COMMAND = 'npx create-expo-app@latest my-app --template https://github.com/Particle-Academy/fancy-mobile-starter-kit';

it('is listed with the command that makes an app, and no npm name', function () {
    expect(PackageRegistry::PLANNED)->not->toHaveKey('fancy-mobile-starter-kit');

    $kit = PackageRegistry::findAny('fancy-mobile-starter-kit');
    expect($kit)->not->toBeNull()
        ->and($kit['group'])->toBe('core')
        ->and($kit['download'])->toBe(MOBILE_KIT_COMMAND)
        ->and($kit['repo'])->toBe('Particle-Academy/fancy-mobile-starter-kit')
        ->and($kit)->not->toHaveKeys(['npm']);

    $this->get('/packages/fancy-mobile-starter-kit')->assertOk();
});

it('has a guide in the docs menu', function () {
    expect(PackageRegistry::findAny('fancy-mobile-starter-kit')['docs'])->toBe('/docs/mobile-starter-kit');
    $this->get('/docs/mobile-starter-kit')->assertOk()->assertSee('create-expo-app', false);
    $this->get('/docs/starter-kit')->assertSee('mobile-starter-kit', false);
    expect(file_get_contents(resource_path('docs/mobile.md')))->toContain('/docs/mobile-starter-kit');
});

it('is what start_project gives for a phone app, whatever the backend', function (array $arguments) {
    $guide = json_decode((string) app(StartProject::class)->handle(new Request($arguments))->content(), true);

    expect($guide['mobile_app']['command'])->toBe(MOBILE_KIT_COMMAND)
        ->and($guide['mobile_app']['components'])->toContain('@particle-academy/react-native-fancy');
})->with([[[]], [['backend' => 'php']], [['backend' => 'python']]]);
