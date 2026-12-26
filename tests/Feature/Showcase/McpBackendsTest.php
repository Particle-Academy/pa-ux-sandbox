<?php

/**
 * The MCP's backend advice has to track what is actually published.
 *
 * It did not. Six Python packages went live on PyPI and `start_project` kept
 * routing Python into the "other" bucket, whose guidance is *"run the Node
 * packages from a small JS sidecar service"* — advice that was true when it was
 * written and false by the time anyone read it. Nothing failed; the tool
 * answered confidently and wrongly, which is the worst shape a docs surface can
 * take because a consumer has no way to know.
 *
 * The rule this pins: **a language becomes an MCP backend in the same change
 * that publishes its first package.**
 */

use App\Mcp\Tools\StartProject;
use App\Support\PackageFamily;
use App\Support\PackageRegistry;

/** Reach a private method without standing the whole MCP request up. */
function callPrivate(string $method, mixed ...$args): mixed
{
    $r = new ReflectionClass(StartProject::class);
    $m = $r->getMethod($method);
    $m->setAccessible(true);

    return $m->invoke($r->newInstanceWithoutConstructor(), ...$args);
}

it('routes every Python framework to the Python backend, not "other"', function () {
    foreach (['python', 'py', 'django', 'fastapi', 'flask'] as $input) {
        expect(callPrivate('normalizeBackend', $input))->toBe('python', "'{$input}' should route to python");
    }
});

it('still routes genuinely unsupported languages to "other"', function () {
    // Guards the fix from overreaching — "other" is honest for these.
    foreach (['go', 'rails', 'dotnet', 'rust'] as $input) {
        expect(callPrivate('normalizeBackend', $input))->toBe('other');
    }
});

it('offers only Python packages that are really on PyPI', function () {
    $offered = array_values(callPrivate('python')['server_packages']);

    expect($offered)->not->toBeEmpty();

    // Every name must trace to a registry entry with a `pypi` field. Advice to
    // `pip install` something we never published is the failure this whole test
    // file exists to prevent.
    $published = collect([...PackageRegistry::all(), ...PackageRegistry::companions()])
        ->pluck('pypi')
        ->filter()
        ->values()
        ->all();

    foreach ($offered as $name) {
        expect($published)->toContain($name);
    }
});

it('carries Python through the shared mirror table', function () {
    // mcpPairs() is the ONE source shared with /packages, so a mirror added
    // there shows up in both or in neither.
    $withPython = collect(PackageFamily::mcpPairs())->filter(fn (array $p) => ($p['python'] ?? null) !== null);

    // Fifteen: the four published Prism Python ports joined on 2026-09-21
    // (prism-ai-core / -browser / -harness / -memory), and the other five
    // (-human-plus / -mcp / -opentelemetry / -perplexity / -workspace) on
    // 2026-10-27. Those five had shipped weeks earlier while this comment still
    // said they 404'd; the catalog audit found them, and `kit:catalog-drift`
    // now asks PyPI nightly instead.
    //
    // Sixteen since 2026-11-07: fine-print-py (`fancy-fine-print` 0.1.0, the
    // reader) joined the fine-print family the day it reached PyPI.
    //
    // Seventeen since 2026-12-13: prism-mcp-server-py (`prism-ai-mcp-server`
    // 0.2.1), on PyPI since 0.2.0 and registered only that day.
    //
    // Nineteen since 2026-12-21: prism-acp-py (`prism-ai-acp` 0.1.0), and
    // fancy-http-guard-py, whose Laravel twin was listed that day.
    //
    // Twenty-two since 2026-12-23: fancy-x-files-py and fancy-mlm-py joined their
    // families, and fancy-inertia-server got one when its Node twin shipped.
    //
    // Twenty-three with fancy-git-py (`fancy-git-core` on PyPI). Twenty-five with
    // fancy-passkeys-py and fancy-cowork-py, released the same evening.
    //
    // Thirty since 2026-12-26: the three Git provider adapters in Python.
    // Twenty-seven earlier that day: fancy-chat-py (`fancy-chat-core` 0.1.0).
    //
    // Twenty-six since 2026-12-25: fancy-heuristics-py (`fancy-heuristics` 0.1.0).
    //
    // A bare number rots, and that is the point here -- adding a mirror has to
    // be a deliberate edit in two places rather than a count that silently
    // drifts. Derive it from mcpPairs() and this asserts nothing.
    expect($withPython)->toHaveCount(30);
});

it('offers Node the SEO package, and lists each capability once', function () {
    $node = callPrivate('node')['server_packages'];
    $seo = array_filter(callPrivate('mirrorPairs'), fn (array $p): bool => $p['php'] === 'particle-academy/fancy-seo');

    expect($node)->toContain('@particle-academy/fancy-seo')
        ->and($seo)->toHaveCount(1)
        ->and(array_values($seo)[0]['node'])->toBe('@particle-academy/fancy-seo');
});

it('names the framework-coupled gap instead of implying full parity', function () {
    // Python has the framework-free cores and not the rest. Saying so is the
    // difference between a useful answer and one that sends someone looking for
    // a package that does not exist.
    $notes = implode(' ', callPrivate('python')['notes']);

    expect($notes)->toContain('NOT YET on PyPI');
});

it('names the Inertia server adapters we publish, for Python and for Node', function () {
    // The Python guide said "Fancy does not publish one on PyPI today" after
    // fancy-inertia-server had reached PyPI.
    $python = json_encode(callPrivate('python'), JSON_UNESCAPED_SLASHES);
    $node = json_encode(callPrivate('node'), JSON_UNESCAPED_SLASHES);

    expect($python)->not->toContain('does not publish one')
        ->and(callPrivate('python')['server_packages'])->toContain('fancy-inertia-server', 'fancy-x-files', 'fancy-mlm', 'fancy-git-core')
        ->and($node)->toContain('@particle-academy/fancy-inertia-server');
});

it('never says a package is missing from PyPI while it recommends it', function () {
    $notes = implode(' ', callPrivate('python')['notes']);
    preg_match('/NOT YET on PyPI:[^.]*\./', $notes, $m);

    expect($m[0] ?? '')->not->toBe('')
        ->not->toContain('well-known files')
        ->not->toContain('MLM')
        ->not->toContain('SEO, passkeys, git, CMS');
});

it('stops telling Python users their only option is a JS sidecar', function () {
    $other = callPrivate('other');

    expect($other['label'])->not->toContain('Python,');
    expect($other['pick_when'])->toContain('Python');
});

it('never tells a non-Laravel backend that fancy-query needs Inertia', function () {
    // Reported by a consumer (Maipa, 2026-10-23): the Python and Node guides said
    // "fancy-inertia + fancy-query need INERTIA". fancy-query's root is
    // backend-independent; only its /inertia hydration entry needs Inertia, as an
    // optional peer. Telling a Python app it needs an Inertia adapter for
    // server-state sent it looking for a host it does not need.
    foreach (['python', 'node'] as $backend) {
        $guide = json_encode(callPrivate($backend), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        expect($guide)->not->toContain('fancy-inertia + fancy-query need INERTIA');
        expect($guide)->toContain('fancy-query');
        expect($guide)->toContain('needs NO Inertia');
    }
});
