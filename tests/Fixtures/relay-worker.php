<?php

/*
 * One side of the relay, in a process of its own, against a file store at the given path.
 *
 *   relay-worker.php <path> send <name> <count>   post <count> frames, retrying a 503
 *   relay-worker.php <path> read <count>          long-poll until <count> frames arrived, or
 *                                                 none has for a while; print their ids as JSON
 *
 * Used by AgentRelayConcurrencyTest.
 */

use App\Http\Controllers\AgentRelayController;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $path, $mode] = $argv;
$token = 'tok-1234567890abcdef';
config([
    'cache.stores.relay-processes' => ['driver' => 'file', 'path' => $path.'/store', 'lock_path' => $path.'/store'],
    'agent-relay.cache_store' => 'relay-processes',
]);
$relay = $app->make(AgentRelayController::class);
$request = fn (string $method, array $query = [], string $body = ''): Request => Request::create(
    '/agent-relay/procs/x?'.http_build_query(['token' => $token, ...$query]),
    $method,
    content: $body,
);

if ($mode === 'send') {
    [, , , $name, $count] = $argv;
    // Wait for the reader, and for the other sender, so that all three really overlap.
    touch("{$path}/sender-{$name}");
    $giveUp = microtime(true) + 30;
    while (! file_exists("{$path}/reader") || count(glob("{$path}/sender-*")) < 2) {
        if (microtime(true) > $giveUp) {
            fwrite(STDERR, 'the other processes never started');
            exit(1);
        }
        clearstatcache();
        usleep(1000);
    }
    for ($n = 1; $n <= (int) $count; $n++) {
        $frame = (string) json_encode(['jsonrpc' => '2.0', 'id' => "{$name}-{$n}", 'method' => 'ping']);
        do {
            $status = $relay->inbox($request('POST', body: $frame), 'procs')->getStatusCode();
        } while ($status === 503);
        if ($status !== 200) {
            fwrite(STDERR, "unexpected status {$status}");
            exit(1);
        }
    }
    exit(0);
}

Cache::store('relay-processes')->put('wb-share:token:procs', hash('sha256', $token), 3600);
$ids = [];
$subscriber = '';
$idleSince = microtime(true) + 20;
do {
    $data = $relay->poll($request('GET', ['subscriber' => $subscriber, 'wait' => $subscriber === '' ? 0 : 250]), 'procs')->getData(true);
    $subscriber = $data['subscriber'];
    touch("{$path}/reader");
    foreach ($data['frames'] as $frame) {
        $ids[] = json_decode($frame, true)['id'];
        $idleSince = microtime(true);
    }
} while (count($ids) < (int) $argv[3] && microtime(true) - $idleSince < 3);
// One more look: a frame delivered twice would arrive after the count is reached.
foreach ($relay->poll($request('GET', ['subscriber' => $subscriber, 'wait' => 250]), 'procs')->getData(true)['frames'] as $frame) {
    $ids[] = json_decode($frame, true)['id'];
}
echo json_encode($ids);
