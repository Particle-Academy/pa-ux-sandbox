<?php

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\FunLabSeeder;
use FancyHeuristics\Models\HeuristicsEvent;
use FancyHeuristics\Models\HeuristicsPixelPing;
use FancyHeuristics\Models\HeuristicsSession;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

uses(TestCase::class);

// The migration reads what the command prints, which the test console hides.
beforeEach(function () {
    $this->withoutMockingConsoleOutput();
});

const STORED_CODE = 'Zk3mQ9xV7aB2nL5pR8tW';

function runRedactionMigration(): void
{
    (require database_path('migrations/2026_12_25_000001_redact_stored_heuristics_paths.php'))->up();
}

it('cleans stored addresses and reports counts, never a stored value', function () {
    $this->seed(FunLabSeeder::class);
    $at = now()->subDays(3);
    foreach (['/reset-password/'.STORED_CODE, '/reset-password/other', '/pricing'] as $path) {
        HeuristicsEvent::create(['site_key' => 'demo', 'actor' => 'human', 'kind' => 'pageview', 'path' => $path, 'occurred_at' => $at]);
    }
    HeuristicsPixelPing::create(['site_key' => 'demo', 'style' => 'badge', 'mode' => 'floating', 'path' => '/invites/accept/'.STORED_CODE, 'pinged_at' => $at]);
    HeuristicsSession::create([
        'site_key' => 'demo', 'session_id' => 's1', 'actor' => 'human', 'started_at' => $at, 'last_event_at' => $at,
        'landing_path' => '/reset-password/'.STORED_CODE, 'exit_path' => '/pricing',
        'referrer' => 'https://app.example.com/reset-password/'.STORED_CODE.'?email=a',
    ]);

    runRedactionMigration();

    expect(HeuristicsEvent::query()->orderBy('id')->pluck('path')->all())->toBe(['/reset-password/:token', '/reset-password/:token', '/pricing'])
        ->and(HeuristicsPixelPing::query()->value('path'))->toBe('/invites/accept/:token')
        ->and(HeuristicsSession::query()->value('landing_path'))->toBe('/reset-password/:token')
        ->and(HeuristicsSession::query()->value('referrer'))->toBe('https://app.example.com/reset-password/:token');

    $stored = (string) Setting::get('heuristics_redaction_report');
    $report = json_decode($stored, true);
    expect($stored)->not->toContain(STORED_CODE)
        ->and($report['total'])->toBe(5)
        ->and($report['rows'][0])->toMatchArray(['site' => 'demo', 'field' => 'events.path', 'form' => '/reset-password/:token', 'rows' => 2]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))->get('/admin/sites')
        ->assertOk()->assertDontSee(STORED_CODE)
        ->assertInertia(fn ($page) => $page->where('redaction.total', 5));
});

it('does nothing on a new database', function () {
    runRedactionMigration();

    expect(Setting::get('heuristics_redaction_report'))->toBeNull();
});

it('says so when stored addresses held nothing secret', function () {
    HeuristicsEvent::create(['site_key' => 'demo', 'actor' => 'human', 'kind' => 'pageview', 'path' => '/pricing', 'occurred_at' => now()]);

    runRedactionMigration();

    expect(json_decode((string) Setting::get('heuristics_redaction_report'), true))->toMatchArray(['total' => 0, 'rows' => []]);
});

it('deletes analytics past their windows every day, one run at a time', function () {
    $events = collect(app(Schedule::class)->events())->filter(fn ($e) => str_contains((string) $e->command, 'heuristics:prune'))->values();

    expect($events)->toHaveCount(1)
        ->and($events[0]->expression)->toBe('50 3 * * *')
        ->and($events[0]->withoutOverlapping)->toBeTrue();
});
