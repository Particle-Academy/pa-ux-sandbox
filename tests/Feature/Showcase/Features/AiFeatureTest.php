<?php

use App\Support\FeatureSites;
use App\Support\PackageRegistry;
use Tests\TestCase;

uses(TestCase::class);

/*
 * /features/ai (owner, 2026-11-27): the kit's agent-facing UI packages, with
 * live demos, plus the headless subagent packages named with the UI they pair
 * with. Members must be PUBLISHED UI; a planned subagent joins only once the
 * registry resolves it.
 */

function aiFeaturePage(TestCase $test): array
{
    $html = $test->get('/features/ai')->assertOk()->getContent();
    preg_match('#<script data-page="app" type="application/json">(.*?)</script>#s', $html, $match);

    return json_decode($match[1] ?? '{}', true) ?? [];
}

function aiFeatureSource(): string
{
    $source = '';
    foreach (glob(resource_path('js/Pages/Features/Ai/*.{tsx,ts,css}'), GLOB_BRACE) ?: [] as $file) {
        $source .= file_get_contents($file)."\n";
    }

    return $source;
}

it('is in the Features menu, right after Human+', function () {
    expect(FeatureSites::slugs()[1])->toBe('ai')
        ->and(array_column(FeatureSites::nav(), 'href'))->toContain('/features/ai');
});

it('gathers the published agent-facing UI packages, chat and fancy-graph included', function () {
    $page = aiFeaturePage($this);

    expect($page['component'] ?? null)->toBe('Features/Ai/Index')
        ->and(array_column($page['props']['feature']['members'], 'slug'))
        ->toBe(['fancy-chat-ui', 'fancy-graph', 'agent-integrations', 'fancy-diff', 'fancy-screens', 'teachers-aid-ui']);

    foreach ($page['props']['feature']['members'] as $member) {
        $record = PackageRegistry::findAny($member['slug']);
        expect($record)->not->toBeNull()
            ->and($record['kind'] ?? null)->toBeIn(['ui', 'bridge'])
            ->and(PackageRegistry::isHidden($member['slug']))->toBeFalse();
    }
});

it('shares fancy-graph with the 3D feature', function () {
    expect(FeatureSites::find('3d')['memberSlugs'])->toContain('fancy-graph')
        ->and(FeatureSites::find('ai')['memberSlugs'])->toContain('fancy-graph');
});

it('lists only the published subagents, each with the UI it pairs with', function () {
    $subagents = collect(aiFeaturePage($this)['props']['feature']['subagents'])->keyBy('slug');

    expect($subagents->keys()->all())->toBe(['charlotte', 'teachers-aid'])
        ->and(array_column($subagents['charlotte']['pairs'], 'slug'))->toContain('fancy-cms-ui')
        ->and(array_column($subagents['teachers-aid']['pairs'], 'slug'))->toContain('teachers-aid-ui')
        ->and($subagents['charlotte']['href'])->toBe('/packages/charlotte');

    // The planned ones are named in FeatureSites and held back until published.
    foreach (['agent-flo', 'agent-guard', 'charlotte-js', 'charlotte-py'] as $planned) {
        expect(FeatureSites::subagentSlugs()['ai'])->toContain($planned)
            ->and(PackageRegistry::PLANNED)->toHaveKey($planned)
            ->and($subagents->has($planned))->toBeFalse();
    }
});

it('links each UI package back to its subagent', function () {
    expect(PackageRegistry::findAny('fancy-cms-ui')['pairs'])->toContain('charlotte')
        ->and(PackageRegistry::findAny('teachers-aid-ui')['pairs'])->toContain('teachers-aid');
});

it('demos chat, the graph and a proposal from Fancy components, with no fake subagent output', function () {
    $source = aiFeatureSource();

    expect($source)
        ->toContain('from "@particle-academy/fancy-chat-ui"')
        ->toContain('<AgentThread')
        ->toContain('<AgentComposer')
        ->toContain('../ThreeD/GraphDemo')
        ->toContain('<FancyDiff')
        ->toContain('<AgentPanel')
        ->toContain('<DemoFrame')
        ->toContain('<PackagesGrid')
        ->toContain('No showcase output yet')
        // The chat says it has no model behind it.
        ->toContain('This demo has no model behind it')
        ->not->toContain('<img');
});
