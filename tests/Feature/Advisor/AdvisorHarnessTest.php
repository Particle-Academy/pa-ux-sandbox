<?php

use App\Mcp\Tools\InstallInstructions;
use App\Mcp\Tools\SearchBackendPackages;
use App\Mcp\Tools\SearchComponents;
use App\Mcp\Tools\SearchNodes;
use App\Mcp\Tools\StartProject;
use App\Models\AdvisorChat;
use App\Models\AdvisorSpend;
use App\Models\User;
use App\Support\Advisor\AdvisorInstructions;
use App\Support\Advisor\AdvisorOutputGuard;
use App\Support\Advisor\AdvisorSpendLedger;
use App\Support\Advisor\AdvisorTools;
use Illuminate\Support\Facades\Http;
use Prism\Harness\Tools\ToolRegistry;
use Prism\Prism\Enums\FinishReason;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\TextResponseFake;
use Prism\Prism\Testing\TextStepFake;
use Prism\Prism\ValueObjects\Meta;
use Prism\Prism\ValueObjects\Usage;
use Tests\Support\AdvisorFixtures;
use Tests\TestCase;

uses(TestCase::class);

/*
 * The advisor as the site wires it: fancy-chat-php -> AdvisorBackend ->
 * HarnessBackend -> Prism Harness (the named agent `advisor`), with ONLY the
 * model replaced by Prism's own fake. No provider request leaves the process.
 */

beforeEach(function () {
    config()->set('advisor.enabled', true);
    Http::preventStrayRequests();
});

it('offers the model exactly the read-only registry tools', function () {
    $names = app(ToolRegistry::class)->forAgent('advisor')->names();
    sort($names);
    $expected = AdvisorTools::NAMES;
    sort($expected);

    expect($names)->toBe($expected);
});

it('runs as the advisor agent on claude-sonnet-5-5, under a hard per-turn cost cap and the monthly ledger', function () {
    expect(config('prism-harness.agents.advisor.model'))->toBe('claude-sonnet-5-5')
        ->and(config('prism-harness.agents.advisor.provider'))->toBe('anthropic')
        ->and(config('prism-harness.agent.max_cost_usd'))->toBe(0.5)
        ->and(config('prism-harness.cost_observer'))->toBe(AdvisorSpendLedger::class)
        ->and(config('prism-harness.pricing.anthropic.claude-sonnet-5-5.outputPerMTok'))->toBe(10.0)
        ->and(config('prism-harness.agents.advisor.modes.advise.tools'))->toBe(AdvisorTools::NAMES);
});

it('tells the model, in its system prompt, that it writes no code but may give install commands', function () {
    $prompt = config('prism-harness.agents.advisor.modes.advise.system_prompt');

    expect($prompt)->toBe(AdvisorInstructions::prompt())
        ->toContain('Never write code')
        ->toContain('The ONLY commands you may show are install commands')
        ->toContain('Name ONLY packages, components and nodes that a tool returned');
});

it('answers each registry tool from the site’s own registry code, in process', function (string $tool, array $args, string $expect) {
    $text = app(AdvisorTools::class)->run($tool, $args);

    expect($text)->toContain($expect);
    Http::assertNothingSent();
})->with([
    'start_project' => [StartProject::class, ['backend' => 'php'], 'php'],
    'search_components' => [SearchComponents::class, ['query' => 'button'], '"items"'],
    'search_backend_packages' => [SearchBackendPackages::class, ['query' => 'feature', 'stack' => 'php'], 'laravel-fms'],
    'search_nodes' => [SearchNodes::class, ['query' => 'approval'], 'approval'],
    'install_instructions' => [InstallInstructions::class, ['name' => 'button'], 'npm'],
]);

it('runs a real Harness turn end to end and saves the reply in the user’s chat, with its spend', function () {
    $fake = Prism::fake([
        TextResponseFake::make()
            ->withSteps(collect([
                TextStepFake::make()
                    ->withText('Use fancy-chat-ui with fancy-chat-php.')
                    ->withFinishReason(FinishReason::Stop)
                    ->withUsage(new Usage(1200, 80))
                    ->withMeta(new Meta('fake', 'claude-sonnet-5-5')),
            ]))
            ->withText('Use fancy-chat-ui with fancy-chat-php.')
            ->withFinishReason(FinishReason::Stop)
            ->withUsage(new Usage(1200, 80))
            ->withMeta(new Meta('fake', 'claude-sonnet-5-5')),
    ]);

    $user = User::factory()->create();
    $chat = AdvisorChat::factory()->for($user)->create();

    $this->actingAs($user)
        ->postJson('/fancy-chat/threads/'.$chat->thread_id.'/messages', AdvisorFixtures::text('A support chat for my Laravel app'))
        ->assertCreated();

    expect(AdvisorFixtures::assistantText($chat->thread_id))->toBe('Use fancy-chat-ui with fancy-chat-php.');

    $snapshot = app(FancyChat\FancyChat::class)->snapshot($chat->thread_id);
    $turn = array_values($snapshot['turns'])[0];
    expect($turn['outcome'] ?? null)->toBe('completed');

    // The ledger reserved the call and settled it at its real cost.
    $spend = AdvisorSpend::query()->sole();
    expect($spend->settled_at)->not->toBeNull()
        ->and($spend->charged_usd)->toBeLessThan($spend->reserved_usd)
        ->and($spend->reserved_usd)->toBeLessThanOrEqual(0.5);

    $fake->assertRequest(function (array $requests) {
        expect($requests)->toHaveCount(1)
            ->and($requests[0]->model())->toBe('claude-sonnet-5-5')
            ->and($requests[0]->systemPrompts()[0]->content)->toBe(AdvisorInstructions::prompt());
        $tools = array_map(fn ($t) => $t->name(), $requests[0]->tools());
        sort($tools);
        $expected = AdvisorTools::NAMES;
        sort($expected);
        expect($tools)->toBe($expected);
    });
});

it('refuses, through the real Harness, a reply the model wrote with code in it', function () {
    $code = "```php\n\$chat = new FancyChat();\n```";
    Prism::fake([
        TextResponseFake::make()
            ->withSteps(collect([
                TextStepFake::make()->withText($code)->withFinishReason(FinishReason::Stop)->withUsage(new Usage(900, 40))->withMeta(new Meta('fake', 'claude-sonnet-5-5')),
            ]))
            ->withText($code)->withFinishReason(FinishReason::Stop)->withUsage(new Usage(900, 40))->withMeta(new Meta('fake', 'claude-sonnet-5-5')),
    ]);

    $user = User::factory()->create();
    $chat = AdvisorChat::factory()->for($user)->create();
    $this->actingAs($user)
        ->postJson('/fancy-chat/threads/'.$chat->thread_id.'/messages', AdvisorFixtures::text('Show me the PHP'))
        ->assertCreated();

    expect(AdvisorFixtures::assistantText($chat->thread_id))->toBe(AdvisorOutputGuard::REFUSAL_TEXT)
        ->and(json_encode(app(FancyChat\FancyChat::class)->poll($chat->thread_id, 0, 0)))->not->toContain('new FancyChat');
});
