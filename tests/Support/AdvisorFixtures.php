<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Advisor\AdvisorBackend;
use App\Support\Advisor\AdvisorOutputGuard;
use App\Support\Advisor\AdvisorSpendLedger;
use Closure;
use FancyChat\Backend\AgentBackend;
use FancyChat\Backend\TurnInput;
use FancyChat\Facades\FancyChat;

/**
 * Helpers for the advisor suite. The model is NEVER called here: a test either
 * scripts the agent behind {@see AdvisorBackend} (the wrapper under test stays
 * real) or runs the real Harness on Prism's own fake.
 */
final class AdvisorFixtures
{
    /**
     * Bind the advisor backend around a scripted agent that replies with $reply
     * (a string, or a closure given the TurnInput that returns one).
     */
    public static function scriptReply(string|Closure $reply): void
    {
        FancyChat::backend(self::backend($reply));
    }

    /** The real advisor backend around a scripted agent. */
    public static function backend(string|Closure $reply): AdvisorBackend
    {
        return new AdvisorBackend(
            new class($reply) implements AgentBackend
            {
                public function __construct(private string|Closure $reply) {}

                public function start(TurnInput $input): iterable
                {
                    $text = is_string($this->reply) ? $this->reply : ($this->reply)($input);
                    $id = 'msg_'.$input->turnId;

                    yield ['type' => 'message.created', 'data' => ['message' => ['id' => $id, 'role' => 'assistant', 'parts' => []]]];
                    yield ['type' => 'part.started', 'data' => ['messageId' => $id, 'part' => ['id' => 'text', 'kind' => 'text', 'format' => 'markdown', 'text' => '']]];
                    foreach (mb_str_split($text, max(1, (int) ceil(mb_strlen($text) / 3))) as $chunk) {
                        yield ['type' => 'part.delta', 'data' => ['messageId' => $id, 'partId' => 'text', 'text' => $chunk]];
                    }
                    yield ['type' => 'part.completed', 'data' => ['messageId' => $id, 'partId' => 'text']];
                }

                public function cancel(string $threadId, string $turnId, string $mode, int $confirmWaitMs): string
                {
                    return 'unsupported';
                }

                public function capabilities(): array
                {
                    return ['steering' => false, 'cancel' => false, 'approvals' => false];
                }
            },
            AdvisorOutputGuard::fromConfig(),
            app(AdvisorSpendLedger::class),
        );
    }

    /** @return array{parts: list<array<string, string>>} */
    public static function text(string $text): array
    {
        return ['parts' => [['id' => 'p1', 'kind' => 'text', 'format' => 'plain', 'text' => $text]]];
    }

    /**
     * The thread's assistant text, joined, from the package's own projection.
     */
    public static function assistantText(string $threadId): string
    {
        $snapshot = app(\FancyChat\FancyChat::class)->snapshot($threadId);
        $texts = [];
        foreach ($snapshot['messages'] as $message) {
            if (($message['role'] ?? null) !== 'assistant') {
                continue;
            }
            foreach ($message['parts'] ?? [] as $part) {
                $texts[] = (string) ($part['text'] ?? '');
            }
        }

        return implode("\n", $texts);
    }

    /** @return list<string> every event type in the thread log, in order */
    public static function eventTypes(string $threadId): array
    {
        $poll = app(\FancyChat\FancyChat::class)->poll($threadId, 0, 0);

        return array_map(fn (array $e): string => (string) $e['type'], $poll['events']);
    }
}
