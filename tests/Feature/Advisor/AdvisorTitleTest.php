<?php

use App\Models\AdvisorChat;
use App\Models\AdvisorSpend;
use App\Models\User;
use App\Support\Advisor\AdvisorLimits;
use App\Support\Advisor\AdvisorSpendLedger;
use App\Support\Advisor\AdvisorTitle;
use Illuminate\Support\Facades\Http;
use Prism\Harness\Exceptions\CallRefused;
use Prism\Harness\Subagents\CallReservation;
use Prism\Harness\Subagents\RunBudget;
use Prism\Harness\Subagents\RunContext;
use Prism\Prism\Enums\FinishReason;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\TextResponseFake;
use Prism\Prism\Testing\TextStepFake;
use Prism\Prism\ValueObjects\Meta;
use Prism\Prism\ValueObjects\Usage;
use Tests\Support\AdvisorFixtures;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config()->set('advisor.enabled', true);
    Http::preventStrayRequests();
    $this->user = User::factory()->create();
    $this->chat = AdvisorChat::factory()->for($this->user)->create();
});

it('generates a short title once through the cheap provider and accounts for its actual spend', function () {
    $fake = Prism::fake([TextResponseFake::make()->withText('Multi-tenant SaaS billing')->withUsage(new Usage(100, 8))]);
    app(AdvisorTitle::class)->assign($this->chat, 'I need subscriptions and billing for a multi-tenant SaaS', 'turn_title');
    app(AdvisorTitle::class)->assign($this->chat->fresh(), 'Replace it with something else', 'turn_next');
    expect($this->chat->fresh()->title)->toBe('Multi-tenant SaaS billing');
    $spend = AdvisorSpend::query()->sole();
    expect($spend->model)->toBe('claude-haiku-5-5')
        ->and($spend->charged_usd)->toBe(0.000014)
        ->and($spend->reserved_usd)->toBeLessThanOrEqual(config('advisor.title.budget_usd'))
        ->and($spend->settled_at)->not->toBeNull();
    $fake->assertRequest(fn (array $requests) => expect($requests)->toHaveCount(1)
        ->and($requests[0]->model())->toBe('claude-haiku-5-5')
        ->and($requests[0]->maxTokens())->toBe(64)
        ->and($requests[0]->tools())->toBe([]));
    $this->withoutVite()->actingAs($this->user)->get('/advisor/'.$this->chat->thread_id)
        ->assertInertia(fn ($page) => $page->where('chats.0.title', 'Multi-tenant SaaS billing'));
});

it('keeps the first three trimmed words when the provider fails or truncates', function (bool $truncated) {
    if ($truncated) {
        Prism::fake([TextResponseFake::make()->withText('unfinished')->withFinishReason(FinishReason::Length)->withUsage(new Usage(100, 64))]);
    } else {
        Prism::shouldReceive('text')->andThrow(new RuntimeException('provider unavailable'));
    }
    app(AdvisorTitle::class)->assign($this->chat, "  Build  a\n billing platform please ", 'fallback');
    expect($this->chat->fresh()->title)->toBe('Build a billing');
})->with([false, true]);

it('falls back without a provider request when the title or monthly budget refuses', function (string $limit) {
    config()->set($limit, 0.0);
    $fake = Prism::fake();
    app(AdvisorTitle::class)->assign($this->chat, 'Build a billing platform', 'budget');
    expect($this->chat->fresh()->title)->toBe('Build a billing')
        ->and(AdvisorSpend::query()->count())->toBe(0);
    $fake->assertRequest(fn (array $requests) => expect($requests)->toBe([]));
})->with(['advisor.title.budget_usd', 'advisor.limits.monthly_budget_usd']);

it('respects the daily limit before making an auxiliary model call', function () {
    config()->set('advisor.limits.messages_per_user_per_day', 0);
    $fake = Prism::fake();
    app(AdvisorTitle::class)->assign($this->chat, 'Build a billing platform', 'daily');
    expect($this->chat->fresh()->title)->toBe('Build a billing');
    $fake->assertRequest(fn (array $requests) => expect($requests)->toBe([]));
});

it('treats a generated title as bounded plain text', function () {
    config()->set('advisor.title.max_chars', 18);
    Prism::fake([TextResponseFake::make()->withText("<b>Billing</b> **portal** \u{202E}with extra words")->withUsage(new Usage(100, 10))]);
    app(AdvisorTitle::class)->assign($this->chat, 'Build a billing platform', 'plain');
    expect($this->chat->fresh()->title)->toBe('Billing portal wit')
        ->not->toContain('<', '*', "\u{202E}");
});

it('deducts title spend from the same hard first-turn cap, including open reservations', function (bool $settled) {
    AdvisorSpend::query()->create([
        'call_id' => AdvisorTitle::callId('combined'), 'month' => AdvisorSpendLedger::month(),
        'provider' => 'anthropic', 'model' => 'claude-haiku-5-5', 'reserved_usd' => 0.001,
        'charged_usd' => $settled ? 0.001 : null, 'settled_at' => $settled ? now() : null,
    ]);
    $context = RunContext::root('main', new RunBudget(8, 0.5))->withTurn('combined');
    $context->ledger->recordCost(0.49);
    $context->ledger->reserveCost($context->budget, 0.0095);
    expect(fn () => app(AdvisorSpendLedger::class)->reserving(
        new CallReservation('refused-main', 'anthropic', 'claude-sonnet-5-5', 0.0095, 'stream'), $context,
    ))->toThrow(CallRefused::class);
    expect(AdvisorSpend::query()->count())->toBe(1);
})->with([false, true]);

it('titles a real first chat turn without replacing the answer or its spend account', function () {
    $reply = 'Tell me which backend your project uses.';
    $step = TextStepFake::make()->withText($reply)->withFinishReason(FinishReason::Stop)
        ->withUsage(new Usage(900, 40))->withMeta(new Meta('fake', 'claude-sonnet-5-5'));
    $fake = Prism::fake([
        TextResponseFake::make()->withText('Multi-tenant SaaS billing')->withUsage(new Usage(100, 8)),
        TextResponseFake::make()->withSteps(collect([$step]))->withText($reply)->withFinishReason(FinishReason::Stop)
            ->withUsage(new Usage(900, 40))->withMeta(new Meta('fake', 'claude-sonnet-5-5')),
    ]);
    $this->actingAs($this->user)->postJson('/fancy-chat/threads/'.$this->chat->thread_id.'/messages',
        AdvisorFixtures::text('I need multi-tenant subscription billing'))->assertCreated();
    expect($this->chat->fresh()->title)->toBe('Multi-tenant SaaS billing')
        ->and(AdvisorFixtures::assistantText($this->chat->thread_id))->toBe($reply)
        ->and(AdvisorSpend::query()->count())->toBe(2);
    $fake->assertRequest(fn (array $requests) => expect(array_map(fn ($r) => $r->model(), $requests))
        ->toBe(['claude-haiku-5-5', 'claude-sonnet-5-5']));
});

it('can generate the title after a queued first message was counted', function () {
    app(AdvisorLimits::class)->record($this->user, $this->chat, 'I need multi-tenant billing');
    Prism::fake([TextResponseFake::make()->withText('Multi-tenant SaaS billing')->withUsage(new Usage(100, 8))]);
    app(AdvisorTitle::class)->assign($this->chat->fresh(), 'I need multi-tenant billing', 'queued-title');
    expect($this->chat->fresh()->title)->toBe('Multi-tenant SaaS billing');
});

it('enforces the host cap when Harness keeps the turn id only on events', function () {
    // The primary Harness budget was configured at boot (0.50). A zero host
    // allowance must still refuse before the model. Title+main arithmetic is
    // separately covered with settled and open title rows above.
    config()->set('advisor.limits.turn_budget_usd', 0.0);
    $reply = 'Which backend are you using?';
    $fake = Prism::fake([
        TextResponseFake::make()->withText($reply)->withFinishReason(FinishReason::Stop)
            ->withSteps(collect([TextStepFake::make()->withText($reply)->withFinishReason(FinishReason::Stop)
                ->withUsage(new Usage(900, 40))->withMeta(new Meta('fake', 'claude-sonnet-5-5'))]))
            ->withUsage(new Usage(900, 40))->withMeta(new Meta('fake', 'claude-sonnet-5-5')),
    ]);
    $this->actingAs($this->user)->postJson('/fancy-chat/threads/'.$this->chat->thread_id.'/messages',
        AdvisorFixtures::text('I need subscription billing'))->assertCreated();
    expect(AdvisorFixtures::assistantText($this->chat->thread_id))->toBe('');
    $fake->assertRequest(fn (array $requests) => expect($requests)->toHaveCount(0));
});
