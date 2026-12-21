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

    expect($subagents->keys()->all())->toBe(['charlotte', 'teachers-aid', 'agent-flo'])
        ->and(array_column($subagents['charlotte']['pairs'], 'slug'))->toContain('fancy-cms-ui')
        ->and(array_column($subagents['teachers-aid']['pairs'], 'slug'))->toContain('teachers-aid-ui')
        ->and(array_column($subagents['agent-flo']['pairs'], 'slug'))->toBe(['prism-harness', 'fancy-flow-php', 'fancy-flow-mcp'])
        ->and($subagents['charlotte']['href'])->toBe('/packages/charlotte');

    // The planned ones are named in FeatureSites and held back until published.
    foreach (['agent-guard', 'charlotte-js', 'charlotte-py'] as $planned) {
        expect(FeatureSites::subagentSlugs()['ai'])->toContain($planned)
            ->and(PackageRegistry::PLANNED)->toHaveKey($planned)
            ->and($subagents->has($planned))->toBeFalse();
    }

    // Live on Packagist, and hidden on purpose with a recorded reason.
    expect($subagents->has('prism-agent-docs'))->toBeFalse()
        ->and(PackageRegistry::isHidden('prism-agent-docs'))->toBeTrue()
        ->and(PackageRegistry::HIDDEN_REASONS)->toHaveKey('prism-agent-docs');
    $this->get('/packages/prism-agent-docs')->assertNotFound();
});

/*
 * The agent runtime underneath the UI (owner, 2026-11-30): the kit's chat is
 * built on Prism, a registered first-party estate, so its published packages
 * belong on this page. Each row is one Prism capability, its description is the
 * registry's own, and every language it ships in links to its package page.
 */
it('lists every published Prism package as the agent runtime underneath the UI', function () {
    $runtime = aiFeaturePage($this)['props']['feature']['runtime'];

    $listed = collect($runtime)->flatMap(fn (array $row): array => array_column($row['packages'], 'slug'))->sort()->values()->all();
    $published = collect(PackageRegistry::everything())
        ->pluck('slug')
        ->filter(fn (string $slug): bool => str_starts_with($slug, 'prism') && ! PackageRegistry::isHidden($slug))
        ->sort()->values()->all();

    expect($published)->not->toBeEmpty()
        ->and($listed)->toBe($published);

    foreach ($runtime as $row) {
        $lead = PackageRegistry::findAny($row['slug']);
        expect($lead)->not->toBeNull()
            ->and($row['tagline'])->toBe($lead['tagline'])
            ->and($row['href'])->toBe("/packages/{$row['slug']}")
            ->and($row['label'])->not->toBeEmpty();

        foreach ($row['packages'] as $package) {
            expect($package['href'])->toBe("/packages/{$package['slug']}")
                ->and($package['language'])->toBeIn(['PHP', 'Python', 'Node / TypeScript']);
        }
    }
});

it('puts what the chat runs on first: prism-harness and the Prism core', function () {
    $runtime = aiFeaturePage($this)['props']['feature']['runtime'];

    expect(array_column(array_filter($runtime, fn (array $row): bool => $row['core']), 'slug'))->toBe(['prism-harness', 'prism'])
        ->and(array_column(array_slice($runtime, 0, 7), 'slug'))
        ->toBe(['prism-harness', 'prism', 'prism-acp', 'prism-memory', 'prism-graph', 'prism-browser', 'prism-human-plus']);
});

it('cross-links the chat packages to the harness and prism-graph to fancy-graph', function () {
    $runtime = collect(aiFeaturePage($this)['props']['feature']['runtime'])->keyBy('slug');

    expect(array_column($runtime['prism-harness']['with'], 'slug'))->toBe(['fancy-chat-php', 'fancy-chat-ui'])
        ->and(array_column($runtime['prism-harness']['with'], 'href'))->toBe(['/packages/fancy-chat-php', '/packages/fancy-chat-ui'])
        ->and(array_column($runtime['prism-graph']['with'], 'slug'))->toBe(['fancy-graph'])
        ->and($runtime['prism-graph']['with'][0]['href'])->toBe('/packages/fancy-graph');

    expect(aiFeatureSource())
        ->toContain('id="runtime"')
        ->toContain('feature.runtime')
        ->toContain('run on the Prism harness');
});

it('gives every other Feature an empty runtime', function () {
    foreach (FeatureSites::slugs() as $slug) {
        if ($slug !== 'ai') {
            expect(FeatureSites::resolved($slug)['runtime'])->toBe([]);
        }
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
