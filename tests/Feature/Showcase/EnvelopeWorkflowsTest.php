<?php

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

uses(TestCase::class);

/*
 * The envelope's two workflows prepare this app the way its tests need.
 *
 * Both check out `fancy.agi`, install this app and run tests that read built
 * artifacts. Both were red on 2026-12-22 because a preparation step was missing,
 * and each failure blamed an artifact that was fine:
 *
 *   - `submodule-registry.yml` ran `composer install` and not `npm ci`, so
 *     `readmes:build` took every npm package for one this app does not install.
 *   - `dogfood-update.yml` updated packages and rebuilt only `registry.json`, so
 *     every update failed `KitGraphArtifactTest` and `WhatsNewArtifactTest`, and
 *     the patch it exists to produce was never attached.
 *
 * Group `envelope`: the workflows live two directories up, in the envelope.
 */

/** The workflow text without its comment lines, which name commands they do not run. */
function envelopeWorkflow(string $name): string
{
    $path = base_path("../../.github/workflows/{$name}");
    expect(is_file($path))->toBeTrue("{$path} is missing; if it moved, fix the path here");

    return (string) preg_replace('/^\s*#.*$/m', '', (string) file_get_contents($path));
}

/** Where a command is run, or a failure that says it is not. */
function envelopeWorkflowRuns(string $workflow, string $command): int
{
    $found = preg_match('/^\s*(?:-\s+)?(?:run:\s+)?'.preg_quote($command, '/').'(?=\s|$)/m', $workflow, $match, PREG_OFFSET_CAPTURE);
    expect($found)->toBe(1, "the workflow never runs `{$command}`");

    return $match[0][1];
}

it('installs both dependency trees before the envelope tests', function () {
    $workflow = envelopeWorkflow('submodule-registry.yml');
    $tests = envelopeWorkflowRuns($workflow, 'php artisan test --compact --group=envelope');

    expect(envelopeWorkflowRuns($workflow, 'composer install'))->toBeLessThan($tests)
        ->and(envelopeWorkflowRuns($workflow, 'npm ci'))->toBeLessThan($tests);
})->group('envelope');

it('rebuilds every artifact a package update changes, before the suite reads them', function () {
    // Builders whose inputs an update does not touch. Left out on purpose: a
    // rebuild here would hide an artifact that was already stale.
    $unaffected = [
        'flow:build' => 'compiles resources/flow-nodes, in this repo',
        'tui:build' => 'compiles the fancy-tui sibling repo at its pin',
    ];

    $builders = array_values(array_filter(
        array_keys(Artisan::all()),
        fn (string $name): bool => str_ends_with($name, ':build')
            && str_starts_with(Artisan::all()[$name]::class, 'App\\'),
    ));
    expect($builders)->toContain('registry:build', 'readmes:build', 'notices:build', 'kit-graph:build');

    $workflow = envelopeWorkflow('dogfood-update.yml');
    $update = envelopeWorkflowRuns($workflow, 'composer update');
    $suite = envelopeWorkflowRuns($workflow, 'php artisan test --compact');

    foreach (array_diff($builders, array_keys($unaffected)) as $builder) {
        expect(envelopeWorkflowRuns($workflow, "php artisan {$builder}"))
            ->toBeGreaterThan($update, "{$builder} must run after the update")
            ->toBeLessThan($suite, "{$builder} must run before the suite");
    }

    // The kit graph takes its release dates from the notices artifact.
    expect(envelopeWorkflowRuns($workflow, 'php artisan notices:build'))
        ->toBeLessThan(envelopeWorkflowRuns($workflow, 'php artisan kit-graph:build'));
})->group('envelope');
