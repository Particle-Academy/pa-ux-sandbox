<?php

use App\Models\ShowcaseSubmission;
use App\Models\User;
use App\Services\Showcase\FancyPixelDetector;
use App\Services\Showcase\SubmissionSnippets;
use App\Support\PixelTag;
use Tests\TestCase;

uses(TestCase::class);

/*
 * Every install tag we hand out names ONE fixed release and its hash. An
 * unversioned address serves whatever was published last, straight into other
 * people's pages, and a hash that does not match the file makes the browser
 * refuse the script. So the constants are held to the package we installed.
 */

function installedPixel(string $file): string
{
    $path = base_path('node_modules/@particle-academy/fancy-pixel/'.$file);
    expect(is_file($path))->toBeTrue('run npm ci first: '.$file.' is missing');

    return (string) file_get_contents($path);
}

it('names the installed fancy-pixel release', function () {
    $installed = json_decode(installedPixel('package.json'), true, flags: JSON_THROW_ON_ERROR)['version'];

    expect(PixelTag::VERSION)->toBe($installed, 'Update App\Support\PixelTag with the new version and hash.');
});

it('carries the hash of the installed browser file', function () {
    $hash = 'sha384-'.base64_encode(hash('sha384', installedPixel('dist/fancy-pixel.global.min.js'), true));

    expect(PixelTag::INTEGRITY)->toBe($hash, 'Update App\Support\PixelTag with the new version and hash.');
});

it('hands submitters a fixed, hashed tag the scanner still accepts', function () {
    $submission = ShowcaseSubmission::create([
        'user_id' => User::factory()->create()->id,
        'kind' => 'website',
        'url' => 'https://pinned.example',
        'status' => 'pending',
    ]);

    $snippet = app(SubmissionSnippets::class)->pixelSnippet($submission);

    expect($snippet)
        ->toContain('fancy-pixel@'.PixelTag::VERSION.'/dist/')
        ->toContain('integrity="'.PixelTag::INTEGRITY.'"')
        ->toContain('crossorigin="anonymous"')
        ->and(app(FancyPixelDetector::class)->detect($snippet))->toBeTrue();
});

it('shows no unversioned pixel address anywhere in the site source', function () {
    $visited = 0;
    $found = [];
    foreach (['app', 'config', 'resources/js', 'resources/views'] as $dir) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path($dir), FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (! preg_match('/\.(php|tsx?|jsx?)$/', $file->getFilename())) {
                continue;
            }
            $visited++;
            if (preg_match('~(unpkg\.com|cdn\.jsdelivr\.net/npm)/@particle-academy/fancy-pixel/~', (string) file_get_contents($file->getPathname()))) {
                $found[] = $file->getPathname();
            }
        }
    }

    expect($visited)->toBeGreaterThan(300)->and($found)->toBe([]);
});
