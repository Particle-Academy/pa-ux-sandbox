<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\FeatureSites;
use App\Support\PackageRegistry;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * Compile the kit's dependency map into a committed artifact,
 * resources/registry/kit-graph.json, which the fancy-graph demos draw
 * (owner, 2026-11-27).
 *
 * Nodes: every catalogue package (`PackageRegistry::all()` + `companions()`).
 * Links: every dependency from one of OUR packages to another, read from each
 * package's LATEST PUBLISHED manifest, never a local checkout:
 *   - npm `/<name>/latest`: `dependencies` and `optionalDependencies` are
 *     `runtime`, `peerDependencies` are `peer`, `devDependencies` are `dev`.
 *   - Packagist p2 (the newest stable release, minified entries expanded):
 *     `require` is `runtime`, `require-dev` is `dev`.
 *   - PyPI `/pypi/<name>/json` `requires_dist`: no marker is `runtime`; an
 *     extra named dev/test/tests/testing/lint/docs is `dev`; any other extra is
 *     an optional install and is `peer`.
 * Each node also carries `features` (the slugs of the Features that list it,
 * from {@see FeatureSites}) and `releasedAt` (when the version read was
 * published, from resources/notices/releases.json, or null when that file has
 * no entry for it), and the artifact lists the Features by slug and name, so
 * the 3D map can draw a constellation per Feature and a comet per recent
 * release without a second hand-kept list.
 *
 * A link points from the dependent (`source`) to its dependency (`target`).
 * Anything that is not ours (react, laravel, three, ...) is dropped: only Fancy
 * packages appear, as nodes or as links. A package published to two registries
 * (polyglot) contributes the edges of both.
 *
 * A registry that does not answer FAILS the command and writes nothing: a
 * partial map reads as "no dependencies" for every package it missed. A 404 is
 * an answer (not published yet): the node stays, with no version and no links.
 *
 * `KitGraphArtifactTest` fails when the artifact lacks a catalogue package or
 * read an older version than this app installs. Run this after dogfooding a
 * release, then commit the artifact.
 */
final class BuildKitGraph extends Command
{
    protected $signature = 'kit-graph:build
        {--output= : Write here instead of resources/registry/kit-graph.json}
        {--only= : Comma-separated slugs to include (tests)}
        {--releases= : Read release dates from here instead of resources/notices/releases.json}';

    protected $description = 'Compile the first-party dependency map (from published npm / Packagist / PyPI manifests) into resources/registry/kit-graph.json for the fancy-graph demos.';

    /** PyPI extras that are a development install, not an optional feature. */
    private const DEV_EXTRAS = ['dev', 'test', 'tests', 'testing', 'lint', 'docs'];

    public function handle(): int
    {
        $only = array_filter(explode(',', (string) $this->option('only')));

        $packages = [];
        foreach ([...PackageRegistry::all(), ...PackageRegistry::companions()] as $pkg) {
            if ($only === [] || in_array($pkg['slug'], $only, true)) {
                $packages[$pkg['slug']] = $pkg;
            }
        }

        // Every registry name of ours, to the slug that publishes it.
        $owner = [];
        foreach ($packages as $slug => $pkg) {
            foreach (['npm', 'composer'] as $registry) {
                if (is_string($pkg[$registry] ?? null)) {
                    $owner[$registry][strtolower($pkg[$registry])] = $slug;
                }
            }
            if (is_string($pkg['pypi'] ?? null)) {
                $owner['pypi'][self::pypiName($pkg['pypi'])] = $slug;
            }
        }

        $requests = [];
        foreach ($packages as $slug => $pkg) {
            foreach ($this->sources($pkg) as [$registry, $name, $url]) {
                $requests["{$slug}|{$registry}"] = [$registry, $name, $url];
            }
        }

        $responses = [];
        foreach (array_chunk($requests, 16, true) as $chunk) {
            $responses += Http::pool(function (Pool $pool) use ($chunk): array {
                $calls = [];
                foreach ($chunk as $key => [, , $url]) {
                    $calls[] = $pool->as($key)->timeout(30)->get($url);
                }

                return $calls;
            });
        }

        $versions = [];
        $registries = [];
        $links = [];
        $failed = [];
        foreach ($requests as $key => [$registry, $name]) {
            $slug = explode('|', $key)[0];
            $response = $responses[$key] ?? null;

            if (! $response instanceof Response) {
                $failed[] = "{$slug}: {$registry} gave no answer";

                continue;
            }
            if ($response->status() === 404) {
                continue;
            }
            if (! $response->successful() || ! is_array($response->json())) {
                $failed[] = "{$slug}: {$registry} answered {$response->status()}";

                continue;
            }

            $manifest = $this->manifest($registry, $name, $response->json());
            if ($manifest === null) {
                $failed[] = "{$slug}: {$registry} gave no release";

                continue;
            }

            [$version, $deps] = $manifest;
            $versions[$slug] ??= $version;
            $registries[$slug] ??= $registry;

            foreach ($deps as [$dependency, $kind]) {
                $key = $registry === 'pypi' ? self::pypiName($dependency) : strtolower($dependency);
                $target = $owner[$registry][$key] ?? null;
                if ($target !== null && $target !== $slug) {
                    $links["{$slug}|{$target}|{$kind}"] = ['source' => $slug, 'target' => $target, 'kind' => $kind];
                }
            }
        }

        if ($failed !== []) {
            $this->error('Registry lookups failed; nothing written:');
            foreach ($failed as $line) {
                $this->line('  '.$line);
            }

            return self::FAILURE;
        }

        $featuresOf = [];
        $features = [];
        foreach (FeatureSites::all() as $feature) {
            $features[] = ['slug' => $feature['slug'], 'name' => $feature['name']];
            foreach ($feature['memberSlugs'] as $member) {
                $featuresOf[$member][] = $feature['slug'];
            }
        }
        $released = $this->releaseDates();

        $nodes = [];
        foreach ($packages as $slug => $pkg) {
            $version = $versions[$slug] ?? null;
            $nodes[] = [
                'id' => $slug,
                'label' => (string) ($pkg['name'] ?? $slug),
                'group' => (string) ($pkg['group'] ?? 'other'),
                'ecosystem' => (string) ($pkg['ecosystem'] ?? 'ts'),
                'registry' => $registries[$slug] ?? null,
                'version' => $version,
                'releasedAt' => $version === null ? null : ($released["{$slug}@{$version}"] ?? null),
                'features' => $featuresOf[$slug] ?? [],
                'href' => "/packages/{$slug}",
            ];
        }
        usort($nodes, fn (array $a, array $b): int => $a['id'] <=> $b['id']);

        $links = array_values($links);
        usort($links, fn (array $a, array $b): int => [$a['source'], $a['target'], $a['kind']] <=> [$b['source'], $b['target'], $b['kind']]);

        $path = $this->option('output') ?: resource_path('registry/kit-graph.json');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode(['features' => $features, 'nodes' => $nodes, 'links' => $links], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");

        $kinds = array_count_values(array_column($links, 'kind'));
        ksort($kinds);
        $this->info(count($nodes).' packages, '.count($versions).' published, '.count($links).' links ('
            .implode(', ', array_map(fn (string $k, int $n): string => "{$n} {$k}", array_keys($kinds), $kinds)).") -> {$path}");
        $this->line('Commit the artifact so the fancy-graph demos draw it.');

        return self::SUCCESS;
    }

    /**
     * When each release was published, keyed `slug@version`, from the notices
     * artifact. A missing or unreadable file gives none: a release date is
     * decoration on the map, never a reason to fail the build.
     *
     * @return array<string, string>
     */
    private function releaseDates(): array
    {
        $path = $this->option('releases') ?: resource_path('notices/releases.json');
        $json = File::exists($path) ? json_decode((string) File::get($path), true) : null;
        $dates = [];
        foreach ((array) ($json['releases'] ?? []) as $release) {
            if (is_array($release) && is_string($release['slug'] ?? null) && is_string($release['version'] ?? null) && is_string($release['published_at'] ?? null)) {
                $dates["{$release['slug']}@{$release['version']}"] ??= $release['published_at'];
            }
        }

        return $dates;
    }

    /**
     * Where each registry publishes this package.
     *
     * @param  array<string, mixed>  $pkg
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function sources(array $pkg): array
    {
        $sources = [];
        if (is_string($name = $pkg['npm'] ?? null)) {
            $sources[] = ['npm', $name, 'https://registry.npmjs.org/'.str_replace('/', '%2F', $name).'/latest'];
        }
        if (is_string($name = $pkg['composer'] ?? null)) {
            $sources[] = ['composer', $name, "https://repo.packagist.org/p2/{$name}.json"];
        }
        if (is_string($name = $pkg['pypi'] ?? null)) {
            $sources[] = ['pypi', $name, "https://pypi.org/pypi/{$name}/json"];
        }

        return $sources;
    }

    /**
     * The latest release's version and its dependencies, each with its kind.
     *
     * @param  array<string, mixed>  $body
     * @return array{0: string, 1: list<array{0: string, 1: string}>}|null
     */
    private function manifest(string $registry, string $name, array $body): ?array
    {
        if ($registry === 'npm') {
            if (! is_string($body['version'] ?? null)) {
                return null;
            }

            return [$body['version'], [
                ...self::named($body['dependencies'] ?? [], 'runtime'),
                ...self::named($body['optionalDependencies'] ?? [], 'runtime'),
                ...self::named($body['peerDependencies'] ?? [], 'peer'),
                ...self::named($body['devDependencies'] ?? [], 'dev'),
            ]];
        }

        if ($registry === 'composer') {
            $release = self::newestStable((array) ($body['packages'][$name] ?? []));
            if ($release === null) {
                return null;
            }

            return [ltrim((string) $release['version'], 'v'), [
                ...self::named($release['require'] ?? [], 'runtime'),
                ...self::named($release['require-dev'] ?? [], 'dev'),
            ]];
        }

        $info = (array) ($body['info'] ?? []);
        if (! is_string($info['version'] ?? null)) {
            return null;
        }

        $deps = [];
        foreach ((array) ($info['requires_dist'] ?? []) as $requirement) {
            if (! is_string($requirement) || preg_match('/^\s*([A-Za-z0-9][A-Za-z0-9._-]*)/', $requirement, $m) !== 1) {
                continue;
            }
            $kind = 'runtime';
            if (preg_match('/extra\s*==\s*["\']([^"\']+)["\']/', $requirement, $extra) === 1) {
                $kind = in_array(strtolower($extra[1]), self::DEV_EXTRAS, true) ? 'dev' : 'peer';
            }
            $deps[] = [$m[1], $kind];
        }

        return [$info['version'], $deps];
    }

    /**
     * The newest stable release from a p2 list (newest first), with Composer's
     * minified format expanded: each entry carries only what changed from the
     * one before it, and `__unset` removes a key.
     *
     * @param  array<int, mixed>  $entries
     * @return array<string, mixed>|null
     */
    private static function newestStable(array $entries): ?array
    {
        $current = [];
        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            foreach ($entry as $key => $value) {
                if ($value === '__unset') {
                    unset($current[$key]);
                } else {
                    $current[$key] = $value;
                }
            }

            $version = ltrim((string) ($current['version'] ?? ''), 'v');
            if (preg_match('/^\d+(\.\d+)*$/', $version) === 1) {
                return $current;
            }
        }

        return null;
    }

    /**
     * @param  mixed  $map  name => constraint
     * @return list<array{0: string, 1: string}>
     */
    private static function named(mixed $map, string $kind): array
    {
        return is_array($map) ? array_map(fn ($dep): array => [(string) $dep, $kind], array_keys($map)) : [];
    }

    /** PEP 503 normalised: lowercase, runs of `-`, `_` and `.` become `-`. */
    private static function pypiName(string $name): string
    {
        return strtolower((string) preg_replace('/[-_.]+/', '-', $name));
    }
}
