<?php

namespace App\Providers;

use App\Http\Middleware\GuardAdvisorChat;
use App\Models\AdvisorChat;
use App\Support\Advisor\AdvisorBackend;
use App\Support\Advisor\AdvisorHistory;
use App\Support\Advisor\AdvisorInstructions;
use App\Support\Advisor\AdvisorOutputGuard;
use App\Support\Advisor\AdvisorSpendLedger;
use App\Support\Advisor\AdvisorTitle;
use App\Support\Advisor\AdvisorTools;
use FancyChat\Facades\FancyChat;
use FancyChat\Prism\HarnessBackend;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Prism\Harness\PrismHarness;
use Prism\Harness\Sessions\Session;
use Prism\Harness\Tools\ToolRegistry;

/**
 * Wires the package advisor (/advisor): fancy-chat-php serves the thread,
 * Prism Harness runs each turn as the named agent `advisor`, and
 * {@see AdvisorBackend} checks the month's budget before a turn and every
 * reply for code on the way out.
 *
 * The advisor is the only Harness agent in this app, so the Harness settings
 * it needs are set here from config/advisor.php rather than in a second file:
 * the per-turn hard cost cap, the trusted prices, and the spend ledger that
 * holds the monthly cap across workers. Harness refuses an uncapped run with a
 * cost observer, and a capped run with no price, so all three go together.
 *
 * Routes are registered whatever the flag says (a cached route table cannot
 * depend on it); {@see GuardAdvisorChat} answers 404 while it is off.
 */
class AdvisorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AdvisorSpendLedger::class);

        $config = $this->app['config'];
        $agent = (string) $config->get('advisor.agent');
        $limits = (array) $config->get('advisor.limits');

        $config->set('prism-harness.pricing', array_replace_recursive((array) $config->get('prism-harness.pricing', []), (array) $config->get('advisor.pricing')));
        $config->set('prism-harness.cost_observer', AdvisorSpendLedger::class);
        $config->set('prism-harness.agent.max_cost_usd', (float) $limits['turn_budget_usd']);
        $config->set('prism-harness.agent.max_output_tokens_per_call', (int) $limits['output_tokens_per_call']);
        $config->set("prism-harness.agents.{$agent}", [
            'provider' => (string) $config->get('advisor.provider'),
            'model' => (string) $config->get('advisor.model'),
            'max_output_tokens_per_call' => (int) $limits['output_tokens_per_call'],
            'max_steps_ceiling' => (int) $limits['steps_per_turn'],
            // A named agent's configured modes must name who registered them.
            'owner' => 'app.advisor',
            'default' => (string) $config->get('advisor.mode'),
            'modes' => [
                (string) $config->get('advisor.mode') => [
                    'system_prompt' => AdvisorInstructions::prompt(),
                    'tools' => AdvisorTools::NAMES,
                    'skills' => [],
                    'max_steps' => (int) $limits['steps_per_turn'],
                    'provider_options' => (array) $config->get('advisor.provider_options', []),
                ],
            ],
        ]);

        // The chat API answers only behind the advisor's own guard.
        $config->set('fancy-chat.middleware', ['web', 'auth', GuardAdvisorChat::class]);
        $config->set('fancy-chat.suggestions.enabled', false);
    }

    public function boot(): void
    {
        $agent = (string) config('advisor.agent');

        $tools = $this->app->make(ToolRegistry::class)->forAgent($agent);
        if ($tools->names() === []) {
            $tools->registerMany($this->app->make(AdvisorTools::class)->all(), 'app.advisor');
        }

        FancyChat::actor(fn (Request $request): ?array => $request->user() === null ? null : [
            'kind' => 'human',
            'id' => (string) $request->user()->getKey(),
            'label' => (string) ($request->user()->name ?: 'You'),
        ])
            ->access(fn (Request $request, string $threadId, string $ability): bool => config('advisor.enabled') === true
                && AdvisorChat::ownedThread($threadId, $request->user()?->getKey()) !== null)
            ->backend(new AdvisorBackend(
                new HarnessBackend(
                    session: fn (string $threadId): Session => $this->session($threadId),
                    // No uploads: whatever an attachment part claims, nothing is read.
                    attachments: fn (): null => null,
                ),
                AdvisorOutputGuard::fromConfig(),
                $this->app->make(AdvisorSpendLedger::class),
                new AdvisorHistory(fn (string $threadId): Session => $this->session($threadId), AdvisorOutputGuard::fromConfig()),
                $this->app->make(AdvisorTitle::class),
            ));
    }

    private function session(string $threadId): Session
    {
        $chat = AdvisorChat::query()->with('user')->where('thread_id', $threadId)->firstOrFail();

        return $this->app->make(PrismHarness::class)
            ->forAgent((string) config('advisor.agent'))
            ->session($chat->user, 'advisor-'.$chat->thread_id);
    }
}
