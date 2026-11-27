<?php

namespace App\Support\Advisor;

use Closure;
use Illuminate\Support\Facades\DB;
use Prism\Harness\Models\Thread;
use Prism\Harness\Models\ThreadMessage;
use Prism\Harness\Sessions\Session;
use Prism\Prism\Contracts\Message;
use Prism\Prism\ValueObjects\Messages\AssistantMessage;

/**
 * Keeps a refused reply out of the conversation the model is replayed.
 *
 * {@see AdvisorBackend} stops a reply with code from reaching the chat, but
 * Harness has already recorded the model's original in the session's thread,
 * and replays that thread on the next turn. Left there, the model reads its own
 * code back and builds on it.
 *
 * Harness has no API to edit a recorded message, by design: a thread is
 * append-only. What it does offer is a new conversation at the same address
 * ({@see Session::newConversation()}, which RETIRES the old thread rather than
 * deleting it) and {@see Thread::record()} to write one.
 * So the advisor copies the conversation into a new live thread with each
 * refused assistant message replaced by the refusal text, per run, keeping
 * each row's run id. Only those two calls write; no thread row is edited.
 *
 * The retired thread keeps the original: it is the audit record of what the
 * model actually wrote, readable by id, and never replayed again.
 *
 * A replaced message drops its `additionalContent` (thinking blocks and their
 * signatures): a provider may refuse a thinking block replayed beside text it
 * was not written with.
 */
final class AdvisorHistory
{
    /** @param  Closure(string): Session  $session  the Harness session that serves a chat thread */
    public function __construct(private Closure $session, private AdvisorOutputGuard $guard) {}

    /**
     * Replace every assistant message the guard refuses in these runs.
     *
     * @param  list<string>  $runIds  the runs whose replies were refused
     * @return int how many messages were replaced
     */
    public function scrub(string $threadId, array $runIds): int
    {
        $session = ($this->session)($threadId);

        return $session->lock(fn (): int => DB::transaction(function () use ($session, $runIds): int {
            /** @var list<array{runId: ?string, message: Message}> $rows */
            $rows = [];
            $replaced = 0;
            foreach ($session->thread()->storedMessages()->orderBy('position')->cursor() as $stored) {
                /** @var ThreadMessage $stored */
                $message = $stored->toPrismMessage();
                $runId = $stored->run_id === null ? null : (string) $stored->run_id;
                if ($this->refused($message, $runId, $runIds)) {
                    /** @var AssistantMessage $message */
                    $message = new AssistantMessage(AdvisorOutputGuard::REFUSAL_TEXT, $message->toolCalls, [], $message->toolApprovalRequests);
                    $replaced++;
                }
                $rows[] = ['runId' => $runId, 'message' => $message];
            }

            if ($replaced === 0) {
                return 0;
            }

            $thread = $session->newConversation();
            foreach (self::byRun($rows) as [$runId, $messages]) {
                $thread->record($messages, $runId);
            }

            return $replaced;
        }));
    }

    /** @param  list<string>  $runIds */
    private function refused(Message $message, ?string $runId, array $runIds): bool
    {
        return $message instanceof AssistantMessage
            && $runId !== null
            && in_array($runId, $runIds, true)
            && $this->guard->violation($message->content) !== null;
    }

    /**
     * Consecutive rows of one run, in order, so each is recorded with its run id.
     *
     * @param  list<array{runId: ?string, message: Message}>  $rows
     * @return list<array{0: ?string, 1: list<Message>}>
     */
    private static function byRun(array $rows): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $last = array_key_last($groups);
            if ($last !== null && $groups[$last][0] === $row['runId']) {
                $groups[$last][1][] = $row['message'];

                continue;
            }
            $groups[] = [$row['runId'], [$row['message']]];
        }

        return $groups;
    }
}
