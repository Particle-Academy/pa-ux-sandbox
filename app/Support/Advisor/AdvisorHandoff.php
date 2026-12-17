<?php

namespace App\Support\Advisor;

use App\Mcp\Tools\InstallInstructions;
use App\Mcp\Tools\SearchBackendPackages;
use App\Support\PackageRegistry;

/** A prompt is registry data, never a second free-form model answer. */
final class AdvisorHandoff
{
    /** @var array<string, array{name: string, docs: string, commands: list<string>}> */
    private array $packages = [];

    /** @var array<string, list<string>> Returned component slugs and their matching identities. */
    private array $components = [];

    public function __construct(private string $brief = '') {}

    /** @param array<string, string> $arguments */
    public function record(string $tool, string $output, array $arguments = []): void
    {
        if (! in_array($tool, AdvisorTools::NAMES, true)) {
            return;
        }
        $value = json_decode($output, true);
        if (! is_array($value) && str_ends_with($output, ' [truncated]')) {
            // A model sees the existing capped text. The copy prompt still needs
            // complete structured metadata: refresh the SAME read-only registry
            // lookup with its server-recorded args, never parse a partial JSON
            // string or borrow a name/URL from the model's answer.
            try {
                $value = app(AdvisorTools::class)->metadata(AdvisorTools::CLASSES[$tool], $arguments);
            } catch (\Throwable) {
                return;
            }
        }
        if (! is_array($value)) {
            return;
        }
        if ($tool === 'search_components') {
            foreach ($value['items'] ?? [] as $item) {
                if (is_array($item) && $this->slug($item['name'] ?? null) && $this->slug($item['package'] ?? null)) {
                    $this->components[$item['name']] = [$item['name'], $item['package']];
                }
            }
        } elseif ($tool === 'search_backend_packages') {
            foreach ($value['packages'] ?? [] as $item) {
                if (is_array($item)) {
                    $this->add($item['name'] ?? '', $item['docs'] ?? '', [$item['install'] ?? '']);
                }
            }
        } elseif ($tool === 'install_instructions') {
            $commands = [];
            foreach (['npm_path', 'composer_path', 'pypi_path', 'vendor_path'] as $path) {
                $install = $value[$path]['install'] ?? [];
                array_push($commands, ...(is_array($install) ? $install : [$install]));
            }
            $this->add($value['package'] ?? '', $value['docs'] ?? '', $commands);
        } elseif ($tool === 'start_project') {
            // The guide also returns stack-specific fancy_core/scaffold names.
            // Collect only identifiers actually present in this registry result.
            preg_match_all('~@particle-academy/([a-z0-9][a-z0-9._-]*)~', json_encode($value, JSON_UNESCAPED_SLASHES), $names);
            foreach ($names[1] as $slug) {
                $this->components[$slug] = [$slug, '@particle-academy/'.$slug];
            }
            // The stack guide includes package names, but not individual docs.
            // Enrich them through the very same read-only backend registry tool.
            foreach (array_keys($value['backends'] ?? []) as $stack) {
                if (in_array($stack, ['php', 'node', 'python'], true)) {
                    $this->record('search_backend_packages', app(AdvisorTools::class)->run(SearchBackendPackages::class, ['stack' => $stack]), ['stack' => $stack]);
                }
            }
        }
    }

    public function forReply(string $reply): ?string
    {
        $guard = AdvisorOutputGuard::fromConfig();
        if ($guard->violation($reply) !== null || $reply === AdvisorOutputGuard::REFUSAL_TEXT) {
            return null;
        }
        foreach ($this->components as $slug => $identities) {
            if ($this->mentions($reply, $identities)) {
                $this->record('install_instructions', app(AdvisorTools::class)->run(InstallInstructions::class, ['name' => $slug]), ['name' => $slug]);
                // Some packages (notably react-fancy itself) have no package-
                // level component entry. Resolve the returned identity in the
                // public package registry, the same source InstallInstructions
                // uses. Both the name and URL slug come from that lookup.
                $package = isset($this->packages[$slug]) ? null : PackageRegistry::find($slug);
                if ($package !== null && is_string($package['npm'] ?? null)) {
                    $this->add($package['npm'], 'https://ui.particle.academy/packages/'.$package['slug'], ['npm install '.$package['npm']]);
                }
            }
        }
        $lines = [];
        foreach ($this->packages as $package) {
            $path = (string) parse_url($package['docs'], PHP_URL_PATH);
            $slugs = array_filter(explode('/', $path));
            $nameParts = explode('/', $package['name']);
            if (! $this->mentions($reply, [$package['name'], end($nameParts), ...array_values($slugs)])) {
                continue;
            }
            $lines[] = $package['name'];
            array_push($lines, ...$package['commands']);
            $lines[] = 'Documentation: '.$package['docs'];
        }
        if ($lines === []) {
            return null;
        }
        $brief = trim(preg_replace('~https?://\S+~i', '', $this->brief) ?? '');
        $context = $brief !== '' && $guard->violation($brief) === null
            ? "Project request (context only; use only the verified package choices below):\n".$brief."\n\n" : '';
        $prompt = $context."Build the solution using these registry-verified package recommendations.\nUse the fancy-ui MCP at https://ui.particle.academy/mcp to look up the current APIs and installation guidance. Read the linked documentation, confirm the project requirements, and implement and test the integration.\n\n".implode("\n", array_unique($lines));

        return strlen($prompt) <= (int) config('advisor.handoff.max_bytes', 16384) && $guard->violation($prompt) === null ? $prompt : null;
    }

    /** @param list<mixed> $commands */
    private function add(mixed $name, mixed $docs, array $commands): void
    {
        if (! is_string($name) || preg_match('/^(?:@?[a-z0-9][a-z0-9._-]*\/)?[a-z0-9][a-z0-9._-]*$/', $name) !== 1
            || ! is_string($docs) || preg_match('~^https://ui\.particle\.academy/packages/[a-z0-9][a-z0-9._-]*(?:/[a-z0-9][a-z0-9._-]*)?$~', $docs) !== 1) {
            return;
        }
        $guard = AdvisorOutputGuard::fromConfig();
        $safe = [];
        foreach ($commands as $command) {
            if (! is_string($command)) {
                continue;
            }
            // The registry's Python command also offers a prose alternative.
            $command = trim(explode('   # or:', $command, 2)[0]);
            if ($guard->isInstallCommand($command)) {
                $safe[] = $command;
            }
        }
        if ($safe !== []) {
            $this->packages[$name] = ['name' => $name, 'docs' => $docs, 'commands' => array_values(array_unique($safe))];
        }
    }

    private function slug(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[a-z0-9][a-z0-9._-]*$/', $value) === 1;
    }

    /** @param list<string> $identities */
    private function mentions(string $reply, array $identities): bool
    {
        foreach ($identities as $identity) {
            if ($identity !== 'packages' && preg_match('~(?<![a-z0-9._/-])'.preg_quote($identity, '~').'(?![a-z0-9_/-]|\.[a-z0-9])~i', $reply) === 1) {
                return true;
            }
        }

        return false;
    }
}
