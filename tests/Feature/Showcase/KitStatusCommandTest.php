<?php

declare(strict_types=1);

use App\Support\Packages\UnreleasedCode;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

uses(TestCase::class);

/** Every registry answers the same version for every package. */
function registriesAnswer(int $status = 200): void
{
    Http::preventStrayRequests();
    Http::fake(function ($request) use ($status) {
        $name = str_replace(['https://repo.packagist.org/p2/', '.json'], '', $request->url());

        return Http::response([
            'dist-tags' => ['latest' => '999.0.0'],
            'info' => ['version' => '999.0.0'],
            'packages' => [$name => [['version' => 'v999.0.0']]],
        ], $status);
    });
}

/** A repository with one tagged commit; `$then` is what lands on its main afterwards. */
function taggedRepo(array $then): string
{
    $dir = storage_path('framework/testing/kit-status-'.bin2hex(random_bytes(6)));
    $git = fn (string ...$a) => Process::path($dir)->run([
        'git', '-c', 'user.name=Test', '-c', 'user.email=test@example.com', '-c', 'commit.gpgsign=false', '-c', 'core.hooksPath=none', ...$a,
    ])->throw();
    $write = function (string $path, string $body) use ($dir): void {
        File::ensureDirectoryExists(dirname("{$dir}/{$path}"));
        File::put("{$dir}/{$path}", $body);
    };

    File::ensureDirectoryExists($dir);
    $git('init', '-q');
    $write('src/a.php', 'one');
    $git('add', '.');
    $git('commit', '-qm', 'first');
    $git('tag', 'v1.0.0');
    foreach ($then as $path => $body) {
        $write($path, $body);
    }
    if ($then !== []) {
        $git('add', '.');
        $git('commit', '-qm', 'later');
    }
    $git('update-ref', 'refs/remotes/origin/main', 'HEAD');

    return $dir;
}

afterEach(function (): void {
    foreach (File::glob(storage_path('framework/testing/kit-status-*')) as $dir) {
        // Git marks its objects read-only, and Windows refuses to delete those.
        foreach (File::allFiles($dir, true) as $file) {
            @chmod($file->getPathname(), 0666);
        }
        File::deleteDirectory($dir);
    }
});

it('finds shipped code that the last tag does not have', function (): void {
    $dir = taggedRepo(['src/a.php' => 'two', 'config/x.php' => 'new']);
    $found = UnreleasedCode::in([taggedRepo([]), $dir]);

    expect(array_keys($found))->toBe([$dir]);
    $found = $found[$dir];

    expect($found)->toMatchArray(['tag' => 'v1.0.0', 'files' => 2])
        ->and($found['since'])->toMatch('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/');
});

it('does not count tests, docs and CI as something to release', function (array $then): void {
    expect(UnreleasedCode::in([taggedRepo($then)]))->toBe([]);
})->with([
    'nothing' => [[]],
    'tests beside the code' => [['src/a.test.ts' => 'x', 'src/__tests__/b.ts' => 'x']],
    'docs, CI and a lockfile' => [['README.md' => 'x', '.github/workflows/ci.yml' => 'x', 'package-lock.json' => '{}']],
]);

it('says nothing about a folder that is not a checkout', function (): void {
    expect(UnreleasedCode::in([storage_path('framework/testing/not-there')]))->toBe([]);
});

it('refuses a state it does not know instead of reporting zeros', function (): void {
    registriesAnswer();

    expect(Artisan::call('kit:status', ['--only' => 'finished']))->not->toBe(0)
        ->and(Artisan::output())->toContain('finished')->toContain('unreleased')->not->toContain('published            0');
    Http::assertNothingSent();
});

it('fails on a failed lookup even when the filter hides it', function (): void {
    registriesAnswer(500);

    expect(Artisan::call('kit:status', ['--only' => 'planned']))->not->toBe(0)
        ->and(Artisan::output())->toContain('lookups failed');
});

it('still passes a filter that hides nothing wrong', function (): void {
    registriesAnswer();

    expect(Artisan::call('kit:status', ['--only' => 'planned']))->toBe(0);
});
