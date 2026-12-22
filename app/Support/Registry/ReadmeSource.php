<?php

namespace App\Support\Registry;

use App\Support\PackageRegistry;
use Illuminate\Support\Facades\File;

/**
 * A package's README, sourced from the package itself rather than from whatever
 * the showcase happens to install.
 *
 * ## The bug this exists to fix
 *
 * READMEs used to be read out of `node_modules/<npm>` and `vendor/<composer>`.
 * That quietly made a package's documentation a **side effect of the showcase's
 * own dependency list**: `fancy-git-js`, the eight `fancy-git-*` adapters,
 * `fancy-mlm-js`, `fancy-x-files-js`, `holy-sheet-js` and `fancy-term-host` are
 * all real, published packages the sandbox does not install — so every one of
 * them had no documentation at all.
 *
 * Worse, it compounded: a member with no components AND no README does not keep
 * its own page, so those packages **301'd to their family page**, taking
 * hand-written `PackageContext` entries down with them. `fancy-term-host` and
 * `holy-sheet-js` both had real Why/What/How prose that nothing rendered.
 *
 * ## Where it reads instead
 *
 * The same two-mode arrangement {@see RegistrySource} uses, for the same reason:
 *
 *  1. **Live** — the package's own repo, a sibling of `px-ui-sandbox` in the
 *     `.agi` workspace. Every package has one, installed or not.
 *  2. **Installed** — `node_modules/<npm>` / `vendor/<composer>`. Every
 *     published package ships its README, so for anything the showcase depends
 *     on this is the real file, at exactly the version consumers have.
 *  3. **Compiled** — `resources/registry/readmes.json`, built by
 *     `readmes:build` and committed, because production deploys only this app.
 *
 * Docs stop depending on what the showcase installs, which was never a fact
 * about the package being documented.
 *
 * ## Why INSTALLED comes before COMPILED
 *
 * The compiled artifact is a COPY of content that already exists, and a copy
 * goes stale the moment a package ships — silently, because nothing compares
 * them. Reading the installed package instead means an installed package's docs
 * cannot be stale: the file is the one shipped with the version in use.
 *
 * The order is what matters, not the artifact's existence. The bug above was
 * `fromInstalled` being the ONLY source, which left uninstalled packages with
 * no docs at all. Putting it FIRST cannot bring that back: an uninstalled
 * package returns null here and falls straight through to the artifact, so
 * coverage is identical and only the authority changes.
 */
class ReadmeSource
{
    private const FILENAMES = ['README.md', 'readme.md', 'README.markdown'];

    /** @var array<string,string|null> */
    private array $memo = [];

    /** @var array<string,string>|null */
    private ?array $compiled = null;

    /**
     * The raw markdown for a package, or null when it genuinely has none.
     *
     * @param  array<string,mixed>  $pkg  a PackageRegistry record
     */
    public function markdownFor(array $pkg): ?string
    {
        $slug = (string) ($pkg['slug'] ?? '');
        if ($slug === '') {
            return null;
        }
        if (array_key_exists($slug, $this->memo)) {
            return $this->memo[$slug];
        }

        $markdown = $this->fromRepo($slug, $pkg)
            ?? $this->fromInstalled($pkg)
            ?? $this->fromCompiled($slug);

        return $this->memo[$slug] = ($markdown !== null && trim($markdown) !== '') ? $markdown : null;
    }

    /**
     * Read from the package's own repo — the authoritative copy.
     *
     * @param  array<string,mixed>  $pkg
     */
    public function fromRepo(string $slug, array $pkg = []): ?string
    {
        $dir = $this->repoDir($slug, $pkg);
        if ($dir === null) {
            return null;
        }

        foreach (self::FILENAMES as $name) {
            if (File::exists("{$dir}/{$name}")) {
                return SourceText::lf(File::get("{$dir}/{$name}"));
            }
        }

        return null;
    }

    /**
     * Resolve a package's repo on disk.
     *
     * A slug is NOT always its directory: `fancy-git` lives in `fancy-git-php`,
     * because the PHP core owns the bare package name while the repo carries
     * the language suffix. The registry's `repo` field is authoritative about
     * that, so it is tried first — guessing from the slug alone silently loses
     * the docs for exactly the packages where the two differ.
     *
     * The `.agi` envelope keeps every repo under `repos/`, so px-ui-sandbox's
     * siblings are its peers there; the flat and legacy nested layouts are kept
     * as fallbacks so this works in any checkout.
     *
     * `$root` looks in that directory of repos instead (tests).
     *
     * @param  array<string,mixed>  $pkg
     */
    public function repoDir(string $slug, array $pkg = [], ?string $root = null): ?string
    {
        $names = [];
        if (is_string($pkg['repo'] ?? null) && $pkg['repo'] !== '') {
            $names[] = basename((string) $pkg['repo']);
        }
        $names[] = $slug;

        foreach (array_unique($names) as $name) {
            $candidates = $root !== null
                ? [$root.'/'.$name]
                : [dirname(base_path()).'/'.$name, base_path('packages/'.$name)];

            foreach ($candidates as $candidate) {
                if (is_dir($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /** Whether repos are on disk — i.e. whether `readmes:build` can run here. */
    public function liveSourceAvailable(): bool
    {
        foreach ($this->everyPackage() as $pkg) {
            if (is_string($pkg['slug'] ?? null) && $this->repoDir($pkg['slug'], $pkg) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * Every package the site knows about, companions included.
     *
     * Companions are the half of the suite most affected by the old sourcing —
     * the `-js` twins and provider adapters the showcase does not install.
     *
     * @return list<array<string,mixed>>
     */
    public function everyPackage(): array
    {
        return array_merge(
            PackageRegistry::all(),
            PackageRegistry::companions(),
        );
    }

    /**
     * @return array<string,string> slug => markdown
     */
    public function compiled(): array
    {
        // Memoized on the INSTANCE, not statically. A static cache outlives the
        // object: it survived into other tests, and in a long-lived worker
        // (Octane) a freshly built artifact would never be picked up — the
        // process would serve the docs it happened to read first, forever.
        if ($this->compiled !== null) {
            return $this->compiled;
        }

        $path = self::compiledPath();

        return $this->compiled = File::exists($path)
            ? (array) (json_decode(File::get($path), true)['readmes'] ?? [])
            : [];
    }

    public static function compiledPath(): string
    {
        return resource_path('registry/readmes.json');
    }

    private function fromCompiled(string $slug): ?string
    {
        $value = $this->compiled()[$slug] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * The package as the showcase actually consumes it.
     *
     * Preferred over the compiled artifact because it is the same file, at the
     * installed version, with no copy to go stale. Returns null for a package
     * the showcase does not install, which is what lets the artifact remain the
     * answer for those without being the answer for these.
     *
     * @param  array<string,mixed>  $pkg
     */
    /**
     * Whether this package's README can be read from the installed tree.
     *
     * Public so `readmes:build` can SKIP these: a package the showcase installs
     * needs no compiled copy, because the real file ships with it.
     *
     * @param  array<string,mixed>  $pkg
     */
    public function isInstalled(array $pkg): bool
    {
        return $this->fromInstalled($pkg) !== null;
    }

    /**
     * Our packages that a lockfile installs and the disk does not have.
     *
     * {@see isInstalled()} cannot tell "this app does not use it" from "nobody ran
     * the install", and `readmes:build` gives the two opposite answers. Not empty
     * means the install is incomplete and `isInstalled()` is not to be trusted.
     *
     * `$root` is the app to look at instead of this one (tests).
     *
     * @return list<string> npm and Composer names
     */
    public function lockedButNotInstalled(?string $root = null): array
    {
        $root ??= base_path();
        $read = fn (string $file): array => File::exists("{$root}/{$file}")
            ? (array) json_decode(File::get("{$root}/{$file}"), true)
            : [];

        $npm = $read('package-lock.json')['packages'] ?? [];
        $composer = $read('composer.lock');
        $php = array_column([...$composer['packages'] ?? [], ...$composer['packages-dev'] ?? []], 'name');

        $missing = [];
        foreach ($this->everyPackage() as $pkg) {
            $name = $pkg['npm'] ?? null;
            if (is_string($name) && isset($npm["node_modules/{$name}"]) && ! is_dir("{$root}/node_modules/{$name}")) {
                $missing[] = $name;
            }

            $name = $pkg['composer'] ?? null;
            if (is_string($name) && in_array($name, $php, true) && ! is_dir("{$root}/vendor/{$name}")) {
                $missing[] = $name;
            }
        }

        return array_values(array_unique($missing));
    }

    private function fromInstalled(array $pkg): ?string
    {
        $dirs = array_filter([
            ! empty($pkg['npm']) ? base_path('node_modules/'.$pkg['npm']) : null,
            ! empty($pkg['composer']) ? base_path('vendor/'.$pkg['composer']) : null,
        ]);

        foreach ($dirs as $dir) {
            foreach (self::FILENAMES as $name) {
                if (File::exists("{$dir}/{$name}")) {
                    return SourceText::lf(File::get("{$dir}/{$name}"));
                }
            }
        }

        return null;
    }
}
