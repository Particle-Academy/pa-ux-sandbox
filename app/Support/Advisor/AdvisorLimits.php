<?php

namespace App\Support\Advisor;

use App\Models\AdvisorChat;
use App\Models\AdvisorMessage;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * The advisor's per-user limits, read from config/advisor.php, and the one
 * place that decides whether a message may start a turn.
 */
final class AdvisorLimits
{
    public function __construct(private AdvisorSpendLedger $ledger) {}

    public static function enabled(): bool
    {
        return (bool) config('advisor.enabled');
    }

    public function messagesPerDay(): int
    {
        return (int) config('advisor.limits.messages_per_user_per_day');
    }

    public function turnsPerChat(): int
    {
        return (int) config('advisor.limits.turns_per_chat');
    }

    public function messageChars(): int
    {
        return (int) config('advisor.limits.message_chars');
    }

    public function sentToday(User $user): int
    {
        return AdvisorMessage::query()
            ->where('user_id', $user->getKey())
            ->where('created_at', '>=', Carbon::now('UTC')->startOfDay())
            ->count();
    }

    public function remainingToday(User $user): int
    {
        return max(0, $this->messagesPerDay() - $this->sentToday($user));
    }

    public function turnsUsed(AdvisorChat $chat): int
    {
        return $chat->messages()->count();
    }

    /**
     * Why this message may not start a turn, or null when it may.
     *
     * @return array{error: string, message: string, status: int}|null
     */
    public function refusal(User $user, AdvisorChat $chat): ?array
    {
        if ($this->ledger->paused()) {
            return ['error' => 'advisor.paused', 'status' => 423, 'message' => self::pausedMessage()];
        }
        if ($this->remainingToday($user) === 0) {
            return ['error' => 'advisor.daily_limit', 'status' => 429, 'message' => "You have sent today's {$this->messagesPerDay()} messages. The advisor is back for you tomorrow (UTC)."];
        }
        if ($this->turnsUsed($chat) >= $this->turnsPerChat()) {
            return ['error' => 'advisor.turn_limit', 'status' => 429, 'message' => "This chat has reached its {$this->turnsPerChat()} messages. Start a new chat to keep going."];
        }

        return null;
    }

    public static function pausedMessage(): string
    {
        return 'The package advisor is paused: it has used this month\'s budget. It comes back on the first of next month (UTC).';
    }

    public function record(User $user, AdvisorChat $chat, ?string $firstText): void
    {
        AdvisorMessage::query()->create(['user_id' => $user->getKey(), 'advisor_chat_id' => $chat->getKey()]);

        if ($chat->title === null && $firstText !== null && trim($firstText) !== '') {
            $chat->title = mb_strimwidth(trim(preg_replace('/\s+/', ' ', $firstText) ?? ''), 0, 80, '...');
        }
        $chat->touch();
    }
}
