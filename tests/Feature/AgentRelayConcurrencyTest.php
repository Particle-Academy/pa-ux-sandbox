<?php

use App\Http\Controllers\AgentRelayController;
use Illuminate\Contracts\Cache\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\Support\Relay\LocklessStore;
use Tests\Support\Relay\RacingStore;
use Tests\Support\Relay\SteppedStream;
use Tests\TestCase;

require_once __DIR__.'/../Support/Relay/controller-functions.php';
require_once __DIR__.'/../Support/Relay/queue-clock.php';

uses(TestCase::class);

/*
 * Every relay request changes shared lists in the cache: read, change, write back. These tests
 * put a second request exactly between somebody's read and their write. The rule they hold the
 * relay to: a frame the sender was told "ok" about is delivered once. Not zero times, not twice.
 * A sender that is told to retry has lost nothing, so it may.
 */

const RELAY_TOKEN = 'tok-1234567890abcdef';
const RELAY_SUBS = 'wb-share:subs:race:inbound';
const RELAY_PENDING = 'wb-share:pending:race:inbound';
const RELAY_A = 'aaaaaaaaaaaaaaaa';
const RELAY_B = 'bbbbbbbbbbbbbbbb';
const RELAY_QUEUE_A = 'wb-share:queue:race:inbound:'.RELAY_A;

function relayFrame(string $id): string
{
    return (string) json_encode(['jsonrpc' => '2.0', 'id' => $id, 'method' => 'ping']);
}

function relayRequest(string $method, string $body = '', array $query = []): Request
{
    return Request::create('/agent-relay/race/x?'.http_build_query(['token' => RELAY_TOKEN, ...$query]), $method, content: $body);
}

/** Post a frame and say whether the relay accepted it. */
function relaySend(string $id): bool
{
    return app(AgentRelayController::class)->inbox(relayRequest('POST', relayFrame($id)), 'race')->getStatusCode() === 200;
}

/** @return list<string> The ids of the frames one immediate poll returned. */
function relayPoll(string $subscriber): array
{
    $response = app(AgentRelayController::class)->poll(relayRequest('GET', query: ['wait' => 0, 'subscriber' => $subscriber]), 'race');

    return relayIds($response->getData(true)['frames']);
}

/** @return list<string> */
function relayIds(array $frames): array
{
    return array_map(fn (string $frame): string => (string) json_decode($frame, true)['id'], $frames);
}

function relayStream(): SteppedStream
{
    return new SteppedStream(app(AgentRelayController::class)->events(relayRequest('GET'), 'race'));
}

/** Point the relay at a store and register the session there. */
function relayOn(string $name, ?Store $store = null, array $config = []): void
{
    if ($store !== null) {
        Cache::extend($name, fn () => Cache::repository($store));
    }
    config([
        "cache.stores.{$name}" => ['driver' => $name, ...$config],
        'agent-relay.cache_store' => $name,
        // The rival runs inside the holder's own call, so waiting for the lock cannot help it.
        'agent-relay.lock_wait_ms' => 0,
    ]);
    Cache::store($name)->put('wb-share:token:race', hash('sha256', RELAY_TOKEN), 3600);
}

/**
 * Do something while another sender gets in at each of the next writes to $key. That sender
 * retries afterwards whatever it was told to retry.
 *
 * @return list<string> The rival frames that the relay accepted in the end.
 */
function relayWithRivalSender(RacingStore $store, string $key, Closure $during): array
{
    $sent = [];
    $refused = [];
    $store->race($key, function () use (&$sent, &$refused) {
        $sent[] = $id = 'rival-'.(count($sent) + 1);
        if (! relaySend($id)) {
            $refused[] = $id;
        }
    }, times: 3);

    $during();

    $store->stopRacing();
    foreach ($refused as $id) {
        expect(relaySend($id))->toBeTrue();
    }

    // Otherwise the test raced nothing and proves nothing.
    expect($sent)->not->toBe([]);

    return $sent;
}

/** One side of the relay in a process of its own; see tests/Fixtures/relay-worker.php. */
function relayWorker(string $path, string ...$args): Process
{
    return new Process(
        [PHP_BINARY, base_path('tests/Fixtures/relay-worker.php'), $path, ...$args],
        base_path(),
        ['APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'CACHE_STORE' => 'array', 'LOG_CHANNEL' => 'null'],
        timeout: 60,
    );
}

function relayWaitUntil(Closure $condition, float $seconds): bool
{
    $deadline = microtime(true) + $seconds;
    while (! $condition()) {
        if (microtime(true) >= $deadline) {
            return false;
        }
        usleep(2000);
        clearstatcache();
    }

    return true;
}

beforeEach(function () {
    $this->store = new RacingStore;
    relayOn('relay-race', $this->store);
});

it('keeps a frame that is sent while a reader empties its queue', function () {
    relayPoll(RELAY_A);
    expect(relaySend('first'))->toBeTrue();

    $received = [];
    $rivals = relayWithRivalSender($this->store, RELAY_QUEUE_A, function () use (&$received) {
        $received = relayPoll(RELAY_A);
    });
    array_push($received, ...relayPoll(RELAY_A));

    expect($received)->toEqualCanonicalizing(['first', ...$rivals]);
});

it('keeps both frames when two senders write the same queue at once', function () {
    relayPoll(RELAY_A);

    $rivals = relayWithRivalSender($this->store, RELAY_QUEUE_A, fn () => expect(relaySend('first'))->toBeTrue());

    expect(relayPoll(RELAY_A))->toEqualCanonicalizing(['first', ...$rivals]);
});

it('keeps both frames when two senders hold a frame back at once', function () {
    $rivals = relayWithRivalSender($this->store, RELAY_PENDING, fn () => expect(relaySend('first'))->toBeTrue());

    expect(relayPoll(RELAY_A))->toEqualCanonicalizing(['first', ...$rivals]);
});

it('does not strand a frame, or its reader, when a stream joins while the frame is held back', function () {
    $stream = relayStream();

    $this->store->race(RELAY_PENDING, fn () => $stream->step());
    expect(relaySend('held'))->toBeTrue();
    $stream->step(2);
    expect(relaySend('next'))->toBeTrue();
    $stream->step(2);

    expect(relayIds($stream->frames()))->toBe(['held', 'next']);
});

it('does not deliver a frame twice when a reader takes it while the next one is queued', function () {
    relayPoll(RELAY_A);
    relaySend('first');

    $received = [];
    $this->store->race(RELAY_QUEUE_A, function () use (&$received) {
        array_push($received, ...relayPoll(RELAY_A));
    });
    expect(relaySend('second'))->toBeTrue();
    array_push($received, ...relayPoll(RELAY_A));

    expect($received)->toBe(['first', 'second']);
});

it('lists both readers when two streams join at the same moment', function () {
    $first = relayStream();
    $second = relayStream();

    $this->store->race(RELAY_SUBS, fn () => $second->step());
    $first->step();
    $second->step();
    relaySend('hello');
    $first->step(2);
    $second->step(2);

    expect(relayIds($first->frames()))->toBe(['hello'])
        ->and(relayIds($second->frames()))->toBe(['hello']);
});

it('lists a stream that joins while another one refreshes its entry', function () {
    $first = relayStream()->step();
    $second = relayStream();

    $first->clockOffset = AgentRelayController::SSE_KEEPALIVE_SECONDS;
    $this->store->race(RELAY_SUBS, fn () => $second->step());
    $first->step(2);
    $second->step();
    relaySend('hello');
    $second->step(2);

    expect($first->output)->toContain(': keepalive')
        ->and(relayIds($second->frames()))->toBe(['hello']);
});

it('lists a stream that joins while another one signs off', function () {
    $first = relayStream()->step();
    $second = relayStream();

    $this->store->race(RELAY_SUBS, fn () => $second->step());
    $first->close()->step();
    $second->step();
    expect($first->hasEnded())->toBeTrue();
    relaySend('hello');
    $second->step(2);

    expect(relayIds($second->frames()))->toBe(['hello']);
});

it('puts a stream that fell off the list back on it at the next keepalive', function () {
    $stream = relayStream()->step();
    Cache::store('relay-race')->put(RELAY_SUBS, [], 3600);
    relaySend('while-unlisted');

    $stream->clockOffset = AgentRelayController::SSE_KEEPALIVE_SECONDS;
    $stream->step(3);
    relaySend('after');
    $stream->step(2);

    expect(relayIds($stream->frames()))->toBe(['while-unlisted', 'after']);
});

it('hands frames a closed stream never wrote to the next reader', function () {
    $stream = relayStream()->step();
    relaySend('unread');

    $stream->close()->step();

    expect($stream->hasEnded())->toBeTrue()
        ->and($stream->frames())->toBe([])
        ->and(relayPoll(RELAY_A))->toBe(['unread'])
        ->and(relayPoll(RELAY_B))->toBe([]);
});

it('notices a closed connection before it takes frames, when a write reveals it', function () {
    $stream = relayStream()->step();
    relaySend('unread');

    $before = strlen($stream->output);
    $stream->close(noticed: fn (SteppedStream $s): bool => strlen($s->output) > $before)->step(2);

    expect($stream->hasEnded())->toBeTrue()
        ->and($stream->frames())->toBe([])
        ->and(relayPoll(RELAY_A))->toBe(['unread']);
});

it('never redelivers a frame that may have been written, only the ones after it', function () {
    $stream = relayStream()->step();
    relaySend('maybe-written');
    relaySend('not-written');

    $stream->close(noticed: fn (SteppedStream $s): bool => str_contains($s->output, 'maybe-written'))->step(4);

    expect($stream->hasEnded())->toBeTrue()
        ->and(relayIds($stream->frames()))->toBe(['maybe-written'])
        ->and(relayPoll(RELAY_A))->toBe(['not-written']);
});

it('does not hand a frame back while another reader has its own copy', function () {
    $stream = relayStream()->step();
    relayPoll(RELAY_A);
    relaySend('shared');

    $stream->close()->step();

    expect(relayPoll(RELAY_A))->toBe(['shared'])
        ->and(relayPoll(RELAY_B))->toBe([]);
});

it('gives a frame queued only for a closed stream to the reader that joined after it', function () {
    $closed = relayStream()->step();
    relaySend('answer');
    $later = relayStream()->step();
    relaySend('both');

    $closed->close()->step();
    $later->step(3);

    expect($closed->hasEnded())->toBeTrue()
        ->and(relayIds($later->frames()))->toBe(['answer', 'both'])
        ->and(relayPoll(RELAY_A))->toBe([]);
});

it('gives the frame to one reader only, the first to join after it was sent', function () {
    $closed = relayStream()->step();
    relaySend('answer');
    relayPoll(RELAY_B);
    relayPoll(RELAY_A);

    $closed->close()->step();

    expect(relayPoll(RELAY_A))->toBe([])
        ->and(relayPoll(RELAY_B))->toBe(['answer']);
});

it('gives a frame that two closed streams hold to the later reader once', function () {
    $first = relayStream()->step();
    $second = relayStream()->step();
    relaySend('answer');
    $later = relayStream()->step();

    $first->close()->step();
    $later->step(3);
    expect($later->frames())->toBe([]);
    $second->close()->step();
    $later->step(3);

    expect(relayIds($later->frames()))->toBe(['answer']);
});

it('does not repeat a frame that another reader received before it left', function (bool $laterIsListed) {
    $closed = relayStream()->step();
    $received = relayStream()->step();
    relaySend('answer');
    $received->step(2);
    expect(relayIds($received->frames()))->toBe(['answer']);
    $received->close()->step();

    if ($laterIsListed) {
        relayPoll(RELAY_A);
    }
    $closed->close()->step();

    expect($received->hasEnded())->toBeTrue()
        ->and($closed->hasEnded())->toBeTrue()
        ->and(relayPoll(RELAY_A))->toBe([]);
})->with(['reader listed when the stream closes' => true, 'reader joins afterwards' => false]);

it('gives back a frame the closing stream took but never wrote', function () {
    $closed = relayStream()->step();
    relaySend('maybe-written');
    relaySend('not-written');
    relayPoll(RELAY_A);

    $closed->close(noticed: fn (SteppedStream $s): bool => str_contains($s->output, 'maybe-written'))->step(4);

    expect(relayIds($closed->frames()))->toBe(['maybe-written'])
        ->and(relayPoll(RELAY_A))->toBe(['not-written']);
});

it('tells two frames with the same payload apart', function () {
    $closed = relayStream()->step();
    $received = relayStream()->step();
    relaySend('same');
    $received->step(2);
    $received->close()->step();
    relaySend('same');
    relayPoll(RELAY_A);

    $closed->close()->step();

    // The first was delivered. The second only ever reached the closed stream.
    expect(relayIds($received->frames()))->toBe(['same'])
        ->and(relayPoll(RELAY_A))->toBe(['same']);
});

it('drops a frame it no longer remembers rather than repeat it', function () {
    config(['agent-relay.remembered_frames' => 2]);
    $closed = relayStream()->step();
    relayPoll(RELAY_A);
    foreach (['1', '2', '3', '4'] as $id) {
        relaySend($id);
    }
    expect(relayPoll(RELAY_A))->toBe(['1', '2', '3', '4']);

    // A minute later both are silent, so this drops them. The stream still has all four
    // queued: 3 and 4 are remembered as taken, 1 and 2 are not.
    config(['relay-test.seconds_ahead' => 61]);
    relaySend('5');

    expect(relayPoll(RELAY_B))->toBe(['5']);
});

it('passes on what a silent reader left, and starts it empty when it returns', function (bool $sentMeanwhile) {
    relayPoll(RELAY_A);
    relaySend('unread');
    config(['relay-test.seconds_ahead' => 61]);
    if ($sentMeanwhile) {
        relaySend('later');
    }

    $expected = $sentMeanwhile ? ['unread', 'later'] : ['unread'];

    expect(relayPoll(RELAY_B))->toBe($expected)
        ->and(relayPoll(RELAY_A))->toBe([]);
})->with(['dropped by the next reader' => false, 'dropped by the next sender' => true]);

it('keeps to the limit on held frames when a stream hands its queue back', function () {
    $stream = relayStream()->step();
    foreach (range(1, 70) as $n) {
        relaySend((string) $n);
    }

    $stream->close()->step();

    expect(relayPoll(RELAY_A))->toBe(array_map(strval(...), range(7, 70)));
});

it('reads queues, held frames and subscribers written before frames had numbers', function () {
    $cache = Cache::store('relay-race');
    $cache->put(RELAY_SUBS, [RELAY_A => time()], 3600);
    $cache->put(RELAY_QUEUE_A, [relayFrame('old')], 3600);
    relaySend('new');
    expect(relayPoll(RELAY_A))->toBe(['old', 'new']);

    $cache->put(RELAY_SUBS, [], 3600);
    $cache->put(RELAY_PENDING, [relayFrame('old-held')], 3600);
    relaySend('new-held');
    $stream = relayStream()->step(3);
    expect(relayIds($stream->frames()))->toBe(['old-held', 'new-held']);

    // A closing stream cannot know whether somebody else had this one, so it is not repeated.
    $cache->put(RELAY_SUBS, [RELAY_A => time()], 3600);
    $cache->put(RELAY_QUEUE_A, [relayFrame('old-unread')], 3600);
    relaySend('new-unread');
    config(['relay-test.seconds_ahead' => 61]);
    expect(relayPoll(RELAY_B))->toBe(['new-unread']);
});

it('survives the disconnect, so that its cleanup runs', function () {
    // Without this PHP ends the script inside the write that finds the client gone, and
    // nothing after the loop ever happens.
    $before = ignore_user_abort(false);
    $during = null;

    relayStream()->close(noticed: function () use (&$during): bool {
        $during = ignore_user_abort();

        return true;
    })->step(2);
    ignore_user_abort((bool) $before);

    expect($during)->toBe(1);
});

it('tells a sender to retry, and loses nothing, while the lock is taken', function (string $driver) {
    $path = sys_get_temp_dir().'/relay-lock-'.Str::random(8);
    relayOn($driver, config: match ($driver) {
        'file' => ['path' => $path, 'lock_path' => $path],
        'database' => ['connection' => null, 'table' => 'cache'],
        default => [],
    });

    try {
        relayPoll(RELAY_A);
        relaySend('before');
        foreach (['inbound' => 'inbox', 'outbound' => 'outbox'] as $direction => $endpoint) {
            $lock = Cache::store($driver)->lock("wb-share:lock:race:{$direction}", 10);
            expect($lock->get())->toBeTrue();

            $refused = app(AgentRelayController::class)->{$endpoint}(relayRequest('POST', relayFrame('refused')), 'race');
            expect($refused->getStatusCode())->toBe(503)
                ->and($refused->getData(true))->toBe(['error' => 'relay_busy'])
                ->and($refused->headers->get('Retry-After'))->toBe('1');

            if ($direction === 'inbound') {
                expect(relayPoll(RELAY_A))->toBe([]);
            }
            $lock->release();
        }

        expect(relaySend('after'))->toBeTrue()
            ->and(relayPoll(RELAY_A))->toBe(['before', 'after'])
            ->and(relayPoll(RELAY_A))->toBe([]);
    } finally {
        File::deleteDirectory($path);
    }
})->with(['array', 'file', 'database']);

it('takes the lock hold time from the config', function () {
    config(['agent-relay.lock_seconds' => 37]);

    relaySend('one');

    expect(array_unique($this->store->lockSeconds))->toBe([37]);
});

it('takes the time to wait for the lock from the config', function () {
    config(['agent-relay.lock_wait_ms' => 120]);
    Cache::store('relay-race')->lock('wb-share:lock:race:inbound', 10)->get();

    $started = microtime(true);

    expect(relaySend('one'))->toBeFalse()
        ->and((microtime(true) - $started) * 1000)->toBeGreaterThanOrEqual(120);
});

it('tries again when the lock file cannot be opened for a moment, and reports one that never can', function () {
    config(['agent-relay.lock_wait_ms' => 200]);
    $this->store->unopenableLocks = 2;
    expect(relaySend('one'))->toBeTrue()
        ->and(relayPoll(RELAY_A))->toBe(['one']);

    $this->store->unopenableLocks = PHP_INT_MAX;
    expect(fn () => relaySend('two'))->toThrow(ErrorException::class, 'Permission denied');
});

it('leaves the lock alone while an idle stream has nothing to read', function () {
    $stream = relayStream()->step();
    $locks = count($this->store->lockSeconds);

    $stream->step(20);

    expect($locks)->toBeGreaterThan(0)
        ->and($this->store->lockSeconds)->toHaveCount($locks);
});

it('refuses a cache store that has no locks, and says so', function (string $endpoint) {
    relayOn('lockless', new LocklessStore);

    app(AgentRelayController::class)->{$endpoint}(relayRequest('POST', relayFrame('x'), ['wait' => 0]), 'race');
})->with(['inbox', 'outbox', 'events', 'poll'])->throws(LogicException::class, 'AGENT_RELAY_CACHE_STORE');

it('delivers every frame once between real processes on the file store', function () {
    $path = sys_get_temp_dir().'/relay-race-'.Str::random(8);
    File::ensureDirectoryExists($path);
    $perSender = 60;
    $reader = relayWorker($path, 'read', (string) ($perSender * 2));
    $senders = [relayWorker($path, 'send', 'a', (string) $perSender), relayWorker($path, 'send', 'b', (string) $perSender)];

    try {
        foreach ([$reader, ...$senders] as $process) {
            $process->start();
        }
        foreach ([...$senders, $reader] as $process) {
            expect($process->wait())->toBe(0, $process->getErrorOutput().$process->getOutput());
        }

        $expected = [];
        foreach (['a', 'b'] as $sender) {
            foreach (range(1, $perSender) as $n) {
                $expected[] = "{$sender}-{$n}";
            }
        }
        $received = json_decode($reader->getOutput(), true, flags: JSON_THROW_ON_ERROR);

        expect(array_values(array_diff($expected, $received)))->toBe([], 'frames were lost')
            ->and(array_keys(array_filter(array_count_values($received), fn (int $times) => $times > 1)))->toBe([], 'frames arrived twice');
    } finally {
        foreach ([$reader, ...$senders] as $process) {
            $process->stop(0);
        }
        File::deleteDirectory($path);
    }
});

it('answers ten quick calls once each, every one on a stream opened after posting', function () {
    $path = sys_get_temp_dir().'/relay-calls-'.Str::random(8);
    File::ensureDirectoryExists($path);
    relayOn('file', config: ['path' => $path.'/store', 'lock_path' => $path.'/store']);
    config(['agent-relay.lock_wait_ms' => 5000]);
    Cache::store('file')->put('wb-share:token:procs', hash('sha256', RELAY_TOKEN), 3600);
    $calls = range(1, 10);
    $page = relayWorker($path, 'page');
    $streams = array_map(fn (int $n): Process => relayWorker($path, 'stream', (string) $n), $calls);
    $received = fn (int $n): string => is_file("{$path}/received-{$n}") ? (string) file_get_contents("{$path}/received-{$n}") : '';

    try {
        foreach ([$page, ...$streams] as $process) {
            $process->start();
        }
        expect(relayWaitUntil(fn () => count(glob("{$path}/ready-*")) === 11, 40))->toBeTrue('the processes never started');

        foreach ($calls as $n) {
            $posted = app(AgentRelayController::class)->inbox(relayRequest('POST', relayFrame("call-{$n}")), 'procs');
            expect($posted->getStatusCode())->toBe(200);
            if ($n % 2 === 0) {
                // The answer is out before the stream that will read it exists.
                relayWaitUntil(fn () => is_file("{$path}/answered-call-{$n}"), 5);
            }
            touch("{$path}/open-{$n}");
            relayWaitUntil(fn () => str_contains($received($n), "call-{$n}\""), 2);
            touch("{$path}/close-{$n}");
        }
        // Time for the last closed stream to notice, and for a repeated answer to show up.
        usleep(500_000);

        preg_match_all('/"id":"(call-\d+)"/', implode('', array_map($received, $calls)), $answers);
        expect($answers[1])->toEqualCanonicalizing(array_map(fn (int $n): string => "call-{$n}", $calls));
    } finally {
        foreach ([$page, ...$streams] as $process) {
            $process->stop(0);
        }
        File::deleteDirectory($path);
    }
});
