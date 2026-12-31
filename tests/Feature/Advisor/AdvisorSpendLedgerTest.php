<?php

use App\Models\AdvisorSpend;
use App\Support\Advisor\AdvisorSpendLedger;
use App\Support\Advisor\AdvisorTitle;
use Illuminate\Support\Carbon;
use Prism\Harness\Exceptions\CallRefused;
use Prism\Harness\Subagents\CallReservation;
use Prism\Harness\Subagents\CallSettlement;
use Prism\Harness\Subagents\RunBudget;
use Prism\Harness\Subagents\RunContext;
use Tests\TestCase;

uses(TestCase::class);

/*
 * The $50-a-month cap (owner default), held across workers by reserving each
 * model call's worst case before Harness makes it.
 */

function reservation(string $id, float $usd): CallReservation
{
    return new CallReservation($id, 'anthropic', 'claude-sonnet-5-5', $usd, 'stream');
}

function ledger(): AdvisorSpendLedger
{
    return app(AdvisorSpendLedger::class);
}

it('reserves a call, then replaces the reservation with what it cost', function () {
    ledger()->reserving(reservation('c1', 0.40), RunContext::metadata());
    expect(ledger()->spentUsd())->toBe(0.40);

    ledger()->settled(new CallSettlement('c1', 0.03, true, null, 'completed'), RunContext::metadata());
    expect(ledger()->spentUsd())->toBe(0.03)
        ->and(AdvisorSpend::query()->sole()->outcome)->toBe('completed');
});

it('refuses a call that would carry the month past the budget, before it is made', function () {
    config()->set('advisor.limits.monthly_budget_usd', 1.00);
    ledger()->reserving(reservation('c1', 0.70), RunContext::metadata());

    expect(fn () => ledger()->reserving(reservation('c2', 0.40), RunContext::metadata()))
        ->toThrow(CallRefused::class);
    expect(AdvisorSpend::query()->count())->toBe(1);
});

it('keeps counting a call that never settled at its reservation', function () {
    // Mid-month: six hours after the last evening of a month is the next month's budget.
    Carbon::setTestNow('2026-06-15 12:00:00');
    ledger()->reserving(reservation('c1', 0.45), RunContext::metadata());

    Carbon::setTestNow(now()->addHours(6));
    expect(ledger()->spentUsd())->toBe(0.45);
    Carbon::setTestNow();
});

it('clears the bound turn when its backend stream throws', function () {
    AdvisorSpend::query()->create([
        'call_id' => AdvisorTitle::callId('failed-stream'),
        'month' => AdvisorSpendLedger::month(), 'provider' => 'anthropic', 'model' => 'claude-haiku-5-5',
        'reserved_usd' => 0.001, 'charged_usd' => 0.001, 'settled_at' => now(),
    ]);
    $stream = ledger()->turn('failed-stream', function () {
        yield ['type' => 'message.created'];
        throw new RuntimeException('interrupted');
    });
    expect(fn () => iterator_to_array($stream))->toThrow(RuntimeException::class, 'interrupted');
    $run = RunContext::root('unrelated', new RunBudget(1, 0.5));
    $run->ledger->reserveCost($run->budget, 0.5);
    ledger()->reserving(reservation('unrelated', 0.5), $run);
    expect(AdvisorSpend::query()->where('call_id', 'unrelated')->exists())->toBeTrue();
});

it('pauses once what is left cannot cover one more turn at its cap, and resets next month', function () {
    config()->set('advisor.limits.monthly_budget_usd', 50.0);
    config()->set('advisor.limits.turn_budget_usd', 0.50);
    AdvisorSpend::query()->create(['call_id' => 'a', 'month' => AdvisorSpendLedger::month(), 'provider' => 'anthropic', 'model' => 'claude-sonnet-5-5', 'reserved_usd' => 49.40, 'charged_usd' => 49.40, 'settled_at' => now()]);
    expect(ledger()->paused())->toBeFalse();

    AdvisorSpend::query()->create(['call_id' => 'b', 'month' => AdvisorSpendLedger::month(), 'provider' => 'anthropic', 'model' => 'claude-sonnet-5-5', 'reserved_usd' => 0.20, 'charged_usd' => 0.20, 'settled_at' => now()]);
    expect(ledger()->paused())->toBeTrue();

    Carbon::setTestNow(now('UTC')->startOfMonth()->addMonth()->addHour());
    expect(ledger()->paused())->toBeFalse();
    Carbon::setTestNow();
});
