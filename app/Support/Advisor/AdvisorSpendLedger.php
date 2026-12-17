<?php

namespace App\Support\Advisor;

use App\Models\AdvisorSpend;
use Generator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Prism\Harness\Contracts\CallCostObserver;
use Prism\Harness\Exceptions\CallRefused;
use Prism\Harness\Subagents\CallReservation;
use Prism\Harness\Subagents\CallSettlement;
use Prism\Harness\Subagents\RunContext;

/**
 * The advisor's monthly spend account, shared by every worker.
 *
 * Prism Harness calls {@see reserving()} before EVERY model call with that
 * call's worst case, and {@see settled()} once it ends with what it actually
 * cost. A reservation that would carry the month past the budget is refused
 * (`advisor_monthly_cap`) before any provider request is made, so the cap holds
 * even for a turn already running when it is reached.
 *
 * A call that never settles keeps counting at its reservation: an over-stated
 * total pauses the chat a little early, an under-stated one spends money.
 */
final class AdvisorSpendLedger implements CallCostObserver
{
    public const REFUSAL = 'advisor_monthly_cap';

    private ?string $turnId = null;

    /**
     * Bind the server's turn for the lifetime of its synchronous backend stream.
     * Some Harness versions keep metadata-only turn ids on events, but omit
     * them from the cost observer context. Always clear the binding on unwind.
     *
     * @param  callable(): iterable<array<string, mixed>>  $events
     * @return Generator<int, array<string, mixed>>
     */
    public function turn(string $turnId, callable $events): Generator
    {
        $previous = $this->turnId;
        $this->turnId = $turnId;
        try {
            yield from $events();
        } finally {
            $this->turnId = $previous;
        }
    }

    public function reserving(CallReservation $call, RunContext $run): void
    {
        Cache::lock('advisor-spend-ledger', 10)->block(5, function () use ($call, $run): void {
            // Harness already reserved this call in its run ledger. The title is
            // outside that run, but inside the same hard turn cap. Its deterministic
            // row also survives a worker restart or a resumed turn.
            $turnId = $run->turnId ?? $this->turnId;
            if ($turnId !== null && $call->callId !== AdvisorTitle::callId($turnId)) {
                $title = AdvisorSpend::query()->where('call_id', AdvisorTitle::callId($turnId))->first();
                $titleCost = $title === null ? 0.0 : ($title->settled_at === null ? $title->reserved_usd : $title->charged_usd);
                if ($titleCost + $run->ledger->costUsd() + $run->ledger->reservedCostUsd() > (float) config('advisor.limits.turn_budget_usd')) {
                    throw new CallRefused('advisor_turn_cap');
                }
            }
            $month = self::month();
            if ($this->spentUsd($month) + $call->worstCaseUsd > $this->budgetUsd()) {
                throw new CallRefused(self::REFUSAL);
            }

            AdvisorSpend::query()->create([
                'call_id' => $call->callId,
                'month' => $month,
                'provider' => $call->provider,
                'model' => $call->model,
                'reserved_usd' => $call->worstCaseUsd,
            ]);
        });
    }

    public function settled(CallSettlement $call, RunContext $run): void
    {
        AdvisorSpend::query()->where('call_id', $call->callId)->update([
            'charged_usd' => $call->chargedUsd,
            'outcome' => $call->outcome,
            'settled_at' => Carbon::now(),
        ]);
    }

    /** Settled cost plus open reservations, for the month (UTC `Y-m`, default now). */
    public function spentUsd(?string $month = null): float
    {
        $rows = AdvisorSpend::query()->where('month', $month ?? self::month())->get(['reserved_usd', 'charged_usd', 'settled_at']);

        return (float) $rows->sum(fn (AdvisorSpend $row): float => $row->settled_at === null ? $row->reserved_usd : (float) $row->charged_usd);
    }

    public function budgetUsd(): float
    {
        return (float) config('advisor.limits.monthly_budget_usd');
    }

    /**
     * Paused once what is left of the month cannot cover one more turn at its
     * hard cap. That is the point where a new turn could be refused part way.
     */
    public function paused(): bool
    {
        return $this->budgetUsd() - $this->spentUsd() < (float) config('advisor.limits.turn_budget_usd');
    }

    public static function month(): string
    {
        return Carbon::now('UTC')->format('Y-m');
    }
}
