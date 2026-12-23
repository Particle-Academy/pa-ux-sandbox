<?php

use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

uses(TestCase::class);

// An advisor turn runs inside its web request. If that request dies, only the
// reaper settles the turn, so an unscheduled reaper leaves the chat stuck.
it('schedules the chat reaper, one run at a time', function () {
    $reapers = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_contains((string) $event->command, 'fancy-chat:reap'))
        ->values();

    expect($reapers)->toHaveCount(1)
        ->and($reapers[0]->expression)->toBe('*/5 * * * *')
        ->and($reapers[0]->withoutOverlapping)->toBeTrue();
});
