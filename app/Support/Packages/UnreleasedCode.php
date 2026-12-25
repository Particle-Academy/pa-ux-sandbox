<?php

declare(strict_types=1);

namespace App\Support\Packages;

use Illuminate\Process\Pool;
use Illuminate\Support\Facades\Process;

/**
 * Which package checkouts hold shipped code that their last tag does not.
 *
 * A version comparison cannot see this. Work that is merged but whose version was
 * never bumped has the published version number, and a Composer package has no
 * version in its manifest at all, so both read as "up to date" for as long as
 * nobody looks. On 2026-12-25 ten packages were in that state, one of them with a
 * whole approved feature finished six weeks earlier.
 */
final class UnreleasedCode
{
    /** Git processes at once. Enough to keep a whole-kit run short, few enough not to load the machine. */
    private const AT_ONCE = 8;

    /** Where the code a consumer receives lives. Tests, docs and CI are not a reason to release. */
    private const SHIPPED = [
        'src', 'python/src', 'app', 'bin', 'config', 'crates', 'database', 'lib', 'resources', 'routes',
        ':(exclude,glob)**/__tests__/**', ':(exclude,glob)**/*.test.*', ':(exclude,glob)**/*.spec.*',
    ];

    /**
     * Left out of the answer: a folder where nothing waits, one that is not a
     * checkout, and one with no tag to compare with.
     *
     * @param  list<string>  $dirs
     * @return array<string, array{tag: string, files: int, since: string}> by folder
     */
    public static function in(array $dirs): array
    {
        $dirs = array_values(array_unique(array_filter($dirs, fn (string $dir): bool => file_exists($dir.'/.git'))));

        // The remote's main, not the branch somebody happens to have checked out.
        $tags = self::git(array_fill_keys($dirs, ['describe', '--tags', '--abbrev=0', 'origin/main']));
        $since = fn (string $tag, string ...$command): array => [...$command, "{$tag}..origin/main", '--', ...self::SHIPPED];

        $files = self::git(array_map(fn (string $tag): array => $since($tag, 'diff', '--name-only'), $tags));
        $dates = self::git(array_map(fn (string $tag): array => $since($tag, 'log', '--format=%as'), array_intersect_key($tags, $files)));

        $waiting = [];
        foreach ($files as $dir => $names) {
            $waiting[$dir] = [
                'tag' => $tags[$dir],
                'files' => count(explode("\n", $names)),
                'since' => (string) min(explode("\n", $dates[$dir] ?? '')),
            ];
        }

        return $waiting;
    }

    /**
     * @param  array<string, list<string>>  $commands  arguments by folder
     * @return array<string, string> what each said, without the ones that failed or said nothing
     */
    private static function git(array $commands): array
    {
        $said = [];
        foreach (array_chunk($commands, self::AT_ONCE, true) as $chunk) {
            $results = Process::pool(function (Pool $pool) use ($chunk): void {
                foreach ($chunk as $dir => $arguments) {
                    $pool->as($dir)->path($dir)->timeout(30)->command(['git', ...$arguments]);
                }
            })->start()->wait();

            foreach (array_keys($chunk) as $dir) {
                $said[$dir] = $results[$dir]->successful() ? trim($results[$dir]->output()) : '';
            }
        }

        return array_filter($said, fn (string $text): bool => $text !== '');
    }
}
