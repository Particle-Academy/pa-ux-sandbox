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

it('demos chat, the graph and a proposal from Fancy components', function () {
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
        // The chat says it has no model behind it.
        ->toContain('This demo has no model behind it')
        // Captures render through react-fancy, never a hand-rolled <img>.
        ->toContain('<ImageViewer')
        ->not->toContain('<img');
});

/*
 * Subagent output (owner, 2026-11-27): show the QUALITY Charlotte produces, from
 * real lab captures. Owner, 2026-11-28: a public page never carries internal QA
 * verdicts, reviewer scores or disclaimers; each caption is brief, model, date.
 */
it('carries no internal grading on the page', function () {
    $html = strtolower($this->get('/features/ai')->assertOk()->getContent());
    $source = strtolower(aiFeatureSource());

    foreach (['reviewer', 'did not pass', 'professional-grade', 'verdict'] as $phrase) {
        expect($html)->not->toContain($phrase)
            ->and($source)->not->toContain($phrase);
    }
});

it('shows 3 to 6 real Charlotte lab captures, each captioned with its brief, model and date', function () {
    $charlotte = collect(aiFeaturePage($this)['props']['feature']['subagents'])->firstWhere('slug', 'charlotte');
    $shots = $charlotte['showcase'];

    expect(count($shots))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(6);

    foreach ($shots as $shot) {
        expect($shot['run'])->toBeInt()->toBeGreaterThan(0)
            ->and($shot['lane'])->toBeInt()->toBeGreaterThan(0)
            ->and($shot['model'])->toStartWith('Claude ')
            ->and($shot['date'])->toMatch('/^\d{4}-\d{2}-\d{2}$/')
            ->and($shot['brief'])->not->toBeEmpty()
            ->and($shot['alt'])->toContain('Charlotte')
            // A neutral, factual caption: the brief, the model and the date.
            ->and($shot['caption'])->toContain($shot['brief'])
            ->toContain($shot['model'])
            ->toContain($shot['date'])
            ->and($shot)->not->toHaveKeys(['score', 'verdict']);

        foreach (['src', 'full'] as $key) {
            expect($shot[$key])->toStartWith('/subagent-shots/charlotte/')->toEndWith('.webp')
                ->and(public_path(ltrim($shot[$key], '/')))->toBeFile();
            expect(substr((string) file_get_contents(public_path(ltrim($shot[$key], '/'))), 8, 4))->toBe('WEBP');
        }
    }

    // Distinct runs, never the same build twice.
    expect(array_unique(array_column($shots, 'run')))->toHaveCount(count($shots));
});

it('keeps the honest note for a subagent with no lab captures', function () {
    $page = aiFeaturePage($this);
    $teachersAid = collect($page['props']['feature']['subagents'])->firstWhere('slug', 'teachers-aid');

    expect($teachersAid['showcase'])->toBe([])
        ->and(aiFeatureSource())->toContain('No showcase output yet')
        // The old bar is gone from the copy.
        ->not->toContain('no passing lab run');
});

it('ships no subagent capture the page does not use', function () {
    $used = collect(FeatureSites::subagents('ai'))
        ->flatMap(fn (array $subagent): array => $subagent['showcase'])
        ->flatMap(fn (array $shot): array => [$shot['src'], $shot['full']])
        ->map(fn (string $src): string => public_path(ltrim($src, '/')))
        ->sort()->values()->all();

    $onDisk = collect(glob(public_path('subagent-shots/*/*')) ?: [])
        ->map(fn (string $path): string => str_replace('/', DIRECTORY_SEPARATOR, $path))
        ->sort()->values()->all();

    expect(array_map(fn ($p) => str_replace('/', DIRECTORY_SEPARATOR, $p), $used))->toBe($onDisk);
});
