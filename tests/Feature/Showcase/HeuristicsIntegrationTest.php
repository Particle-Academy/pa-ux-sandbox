<?php

use App\Models\ShowcaseSubmission;
use App\Models\User;
use FancyHeuristics\Models\HeuristicsEvent;
use FancyHeuristics\Models\HeuristicsPixelPing;
use FancyHeuristics\Models\HeuristicsSession;
use FancyHeuristics\Models\HeuristicsSite;
use Tests\TestCase;

uses(TestCase::class);

it('registers a HeuristicsSite when a showcase submission is created', function () {
    $owner = User::factory()->create();

    $submission = ShowcaseSubmission::create([
        'user_id' => $owner->id,
        'kind' => 'website',
        'url' => 'https://mapped-site.test',
        'status' => 'pending',
    ]);

    $site = HeuristicsSite::query()->where('site_key', $submission->site_key)->first();

    expect($site)->not->toBeNull()
        ->and($site->url)->toBe('https://mapped-site.test')
        // The public listing is gated by the showcase's own per-kind verification,
        // not the heuristics site flag, so it starts not-visible.
        ->and((bool) $site->visible)->toBeFalse();
});

it('ingests a Fancy Pixel collect batch at the mounted endpoint', function () {
    $response = $this->postJson('/heuristics/collect', [
        'siteKey' => 'sitekey01',
        'sessionId' => 'session01',
        'events' => [
            ['kind' => 'click', 'actor' => 'human', 'path' => '/pricing', 'ts' => now()->getTimestampMs(), 'x' => 120, 'y' => 340, 'vw' => 1280, 'vh' => 800, 'targetId' => 'cta'],
            ['kind' => 'scroll', 'actor' => 'human', 'path' => '/pricing', 'ts' => now()->getTimestampMs() + 100, 'scrollPct' => 62],
        ],
    ]);

    $response->assertStatus(202);

    expect(HeuristicsEvent::query()->where('site_key', 'sitekey01')->count())->toBe(2);
});

it('ingests a Fancy Pixel liveness beacon at the mounted endpoint', function () {
    $response = $this->postJson('/heuristics/pixel', [
        'siteKey' => 'sitekey02',
        'style' => 'badge',
        'mode' => 'floating',
        'visible' => true,
        'path' => '/',
        'ts' => now()->getTimestampMs(),
    ]);

    $response->assertStatus(202);

    expect(HeuristicsPixelPing::query()->where('site_key', 'sitekey02')->count())->toBe(1);
});

it('refuses a pixel beacon whose clock is outside the accepted window', function () {
    $this->postJson('/heuristics/pixel', [
        'siteKey' => 'sitekey02',
        'style' => 'badge',
        'mode' => 'floating',
        'visible' => true,
        'path' => '/',
        'ts' => 1717000000000,
    ])->assertStatus(422)->assertJsonValidationErrors('ts');

    expect(HeuristicsPixelPing::query()->count())->toBe(0);
});

it('stores no secret from a page address another site sends', function () {
    $token = str_repeat('9f2c4e7a', 8);

    $this->postJson('/heuristics/pixel', [
        'siteKey' => 'sitekey03',
        'style' => 'badge',
        'mode' => 'floating',
        'visible' => true,
        'path' => '/reset-password/'.$token,
    ])->assertStatus(202);

    $this->postJson('/heuristics/collect', [
        'siteKey' => 'sitekey03',
        'sessionId' => 'visit-1',
        'events' => [['kind' => 'pageview', 'path' => '/invites/accept/'.$token]],
        'context' => ['referrer' => 'https://app.example.com/reset-password/'.$token.'?email=someone%40example.com'],
    ])->assertStatus(202);

    $stored = json_encode([
        HeuristicsPixelPing::query()->get()->toArray(),
        HeuristicsEvent::query()->get()->toArray(),
        HeuristicsSession::query()->get()->toArray(),
    ]);

    expect($stored)->not->toContain($token)->not->toContain('someone')
        ->and(HeuristicsPixelPing::query()->sole()->path)->toBe('/reset-password/:token');
});
