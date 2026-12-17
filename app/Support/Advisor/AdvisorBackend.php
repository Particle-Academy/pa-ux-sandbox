<?php

namespace App\Support\Advisor;

use App\Models\AdvisorChat;
use FancyChat\Backend\AgentBackend;
use FancyChat\Backend\TurnInput;
use FancyChat\FancyChat;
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
        private ?AdvisorTitle $titles = null,
    ) {}

    public function start(TurnInput $input): iterable
    {
        return $this->ledger->turn($input->turnId, fn () => $this->run($input));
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

        $chat = AdvisorChat::query()->where('thread_id', $input->threadId)->first();
        $snapshot = $chat === null ? [] : app(FancyChat::class)->snapshot($input->threadId);
        $firstUser = collect($snapshot['messages'] ?? [])->first(fn ($message) => ($message['role'] ?? null) === 'user');
        $parts = $firstUser['parts'] ?? $input->parts;
        $text = implode("\n", array_column(array_filter($parts, fn ($part) => ($part['kind'] ?? null) === 'text'), 'text'));
        if ($input->kind === 'message' && $chat !== null) {
            if ($this->titles !== null) {
                $this->titles->assign($chat, $text, $input->turnId);
            } else {
                AdvisorChat::query()->whereKey($chat->getKey())->whereNull('title')
                    ->update(['title' => AdvisorTitle::plain($text) ?: 'New chat']);
            }
        }
        $handoff = new AdvisorHandoff($text);
        $calls = [];
        if ($chat !== null) {
            foreach ($snapshot['tools'] ?? [] as $tool) {
                if (($tool['outcome'] ?? null) === 'ok' && is_string($tool['output'] ?? null)) {
                    $handoff->record($tool['name'], $tool['output'], $tool['args'] ?? []);
                }
            }
        }

        /** @var array{messageId: string, partId: string, events: list<array<string, mixed>>, text: string}|null $held */
        $held = null;
        foreach ($this->inner->start($input) as $event) {
            $type = $event['type'] ?? null;
            $data = is_array($event['data'] ?? null) ? $event['data'] : [];
            if ($type === 'tool.called') {
                $calls[$data['toolCallId'] ?? ''] = ['name' => $data['name'] ?? '', 'args' => $data['args'] ?? []];
            } elseif ($type === 'tool.result' && ($data['outcome'] ?? null) === 'ok' && is_string($data['output'] ?? null)) {
                $call = $calls[$data['toolCallId'] ?? ''] ?? ['name' => '', 'args' => []];
                $handoff->record($call['name'], $data['output'], $call['args']);
            }

            if ($type === 'message.created' && ($data['message']['role'] ?? null) === 'assistant') {
                if ($held !== null) {
                    yield from $this->release($held, $handoff);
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
                    yield from $this->release($held, $handoff);
                    $held = null;
                }

                continue;
            }

            if ($held !== null) {
                yield from $this->release($held, $handoff);
                $held = null;
            }

            yield $event;
        }

        if ($held !== null) {
            yield from $this->release($held, $handoff);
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
    private function release(array $held, AdvisorHandoff $handoff): Generator
    {
        $violation = $this->guard->violation($held['text']);
        if ($violation === null) {
            yield from $held['events'];
            $prompt = $handoff->forReply($held['text']);
            if ($prompt !== null) {
                yield from self::message('advisor_handoff_'.$held['messageId'], $prompt, 'plain');
            }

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
    private static function message(string $messageId, string $text, string $format = 'markdown'): Generator
    {
        yield ['type' => 'message.created', 'data' => ['message' => ['id' => $messageId, 'role' => 'assistant', 'parts' => []]]];
        yield ['type' => 'part.started', 'data' => ['messageId' => $messageId, 'part' => ['id' => 'text', 'kind' => 'text', 'format' => $format, 'text' => '']]];
        yield ['type' => 'part.delta', 'data' => ['messageId' => $messageId, 'partId' => 'text', 'text' => $text]];
        yield ['type' => 'part.completed', 'data' => ['messageId' => $messageId, 'partId' => 'text']];
    }
}
