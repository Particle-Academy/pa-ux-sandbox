<?php

namespace App\Support\Advisor;

use FancyChat\Backend\AgentBackend;
use FancyChat\Backend\TurnInput;
use Generator;
use Throwable;

/**
 * The advisor's chat backend: Prism Harness (fancy-chat-php's HarnessBackend)
 * with two checks around it.
 *
 * 1. Before a turn: when the month's budget is spent, the turn does not reach
 *    the model. It answers that the advisor is paused and settles.
 * 2. On the way out: every assistant text block is held until it is complete,
 *    then checked by {@see AdvisorOutputGuard}. A block that carries code is
 *    replaced with the refusal text before anything of it reaches the thread
 *    log, so the browser never receives the code, not even as stream deltas.
 * 3. After a turn with a refused block: {@see AdvisorHistory} replaces the
 *    model's original in the Harness thread too, so the next turn replays the
 *    refusal and the model never reads its own code back.
 *
 * Holding a block costs the live typing effect for that block; the advisor's
 * replies are short, and a code check that ran after the text was already on
 * screen would check nothing.
 */
final class AdvisorBackend implements AgentBackend
{
    public const EXTENSION = 'x-advisor';

    /** @var list<string> runs with a refused reply in the turn being streamed */
    private array $refusedRuns = [];

    /**
     * @param  AdvisorHistory|null  $history  replaces refused replies in the Harness
     *                                        thread once the turn ends; null for an inner
     *                                        backend that keeps no history (the suite's scripted one)
     */
    public function __construct(
        private AgentBackend $inner,
        private AdvisorOutputGuard $guard,
        private AdvisorSpendLedger $ledger,
        private ?AdvisorHistory $history = null,
    ) {}

    public function start(TurnInput $input): iterable
    {
        return $this->run($input);
    }

    public function cancel(string $threadId, string $turnId, string $mode, int $confirmWaitMs): string
    {
        return $this->inner->cancel($threadId, $turnId, $mode, $confirmWaitMs);
    }

    public function capabilities(): array
    {
        return $this->inner->capabilities();
    }

    /** @return Generator<int, array<string, mixed>> */
    private function run(TurnInput $input): Generator
    {
        if ($input->kind === 'message' && $this->ledger->paused()) {
            yield from self::message('msg_paused_'.$input->turnId, AdvisorLimits::pausedMessage());
            yield ['type' => self::EXTENSION.'.paused', 'data' => []];
            yield ['type' => 'turn.settled', 'data' => ['action' => 'finish', 'reason' => 'advisor.paused']];

            return;
        }

        /** @var array{messageId: string, partId: string, events: list<array<string, mixed>>, text: string}|null $held */
        $held = null;
        foreach ($this->inner->start($input) as $event) {
            $type = $event['type'] ?? null;
            $data = is_array($event['data'] ?? null) ? $event['data'] : [];

            if ($type === 'message.created' && ($data['message']['role'] ?? null) === 'assistant') {
                if ($held !== null) {
                    yield from $this->release($held);
                }
                $held = ['messageId' => (string) ($data['message']['id'] ?? ''), 'partId' => '', 'events' => [$event], 'text' => ''];

                continue;
            }

            if ($held !== null && in_array($type, ['part.started', 'part.delta', 'part.completed'], true) && ($data['messageId'] ?? null) === $held['messageId']) {
                $held['events'][] = $event;
                if ($type === 'part.delta') {
                    $held['text'] .= is_string($data['text'] ?? null) ? $data['text'] : '';
                }
                if ($type === 'part.completed') {
                    yield from $this->release($held);
                    $held = null;
                }

                continue;
            }

            if ($held !== null) {
                yield from $this->release($held);
                $held = null;
            }

            yield $event;
        }

        if ($held !== null) {
            yield from $this->release($held);
        }

        // The inner stream is exhausted, so Harness has recorded the run and
        // released the session. Now the refused replies can leave its history.
        $this->scrubHistory($input->threadId);
    }

    private function scrubHistory(string $threadId): void
    {
        $runs = array_values(array_unique($this->refusedRuns));
        $this->refusedRuns = [];
        if ($runs === [] || $this->history === null) {
            return;
        }

        try {
            $this->history->scrub($threadId, $runs);
        } catch (Throwable $e) {
            // The chat already shows the refusal; a failed scrub must not fail the
            // turn. It is reported, because the next turn would replay the code.
            report($e);
        }
    }

    /**
     * Emit a held text block: unchanged when it passes, or its frame with the
     * refusal text instead of the model's when it does not.
     *
     * @param  array{messageId: string, partId: string, events: list<array<string, mixed>>, text: string}  $held
     * @return Generator<int, array<string, mixed>>
     */
    private function release(array $held): Generator
    {
        $violation = $this->guard->violation($held['text']);
        if ($violation === null) {
            yield from $held['events'];

            return;
        }

        $replaced = false;
        foreach ($held['events'] as $event) {
            if (($event['type'] ?? null) === 'part.delta') {
                if (! $replaced) {
                    $event['data']['text'] = AdvisorOutputGuard::REFUSAL_TEXT;
                    $replaced = true;
                    yield $event;
                }

                continue;
            }
            yield $event;
        }

        $runId = $held['events'][0]['runId'] ?? null;
        if (is_string($runId) && $runId !== '') {
            $this->refusedRuns[] = $runId;
        }

        yield ['type' => self::EXTENSION.'.code-refused', 'data' => ['messageId' => $held['messageId'], 'rule' => $violation]];
    }

    /**
     * A whole assistant message, for text the server writes itself.
     *
     * @return Generator<int, array<string, mixed>>
     */
    private static function message(string $messageId, string $text): Generator
    {
        yield ['type' => 'message.created', 'data' => ['message' => ['id' => $messageId, 'role' => 'assistant', 'parts' => []]]];
        yield ['type' => 'part.started', 'data' => ['messageId' => $messageId, 'part' => ['id' => 'text', 'kind' => 'text', 'format' => 'markdown', 'text' => '']]];
        yield ['type' => 'part.delta', 'data' => ['messageId' => $messageId, 'partId' => 'text', 'text' => $text]];
        yield ['type' => 'part.completed', 'data' => ['messageId' => $messageId, 'partId' => 'text']];
    }
}
