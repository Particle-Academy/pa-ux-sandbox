<?php

namespace App\Support\AgentRelay;

use Closure;
use ErrorException;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use LogicException;

/**
 * The relay's shared state: who is listening, what each listener still has to read, and the
 * frames held back while nobody listens.
 *
 * All three are lists in the cache, so every change is a read followed by a write. Each of
 * them happens under one lock per session and direction, on the same store. Without it a frame
 * written between somebody's read and their write disappears after its sender was told "ok",
 * or is delivered twice. {@see hasFrames()} is the only read outside the lock.
 *
 * Every frame gets a number when it is sent, shared by all its copies, and the ledger keeps
 * the numbers of the frames somebody took. That is how the frames a subscriber leaves behind
 * can go to a reader who came later, without anyone getting one twice: {@see passOn()}.
 *
 * Where a crash between two writes could either lose a frame or deliver it twice, the order
 * chosen loses it: a tool call that runs twice is worse than one that never runs.
 *
 * Releases before the numbers existed stored a frame as a plain string and a subscriber as a
 * plain timestamp. Both are still read.
 *
 * @phpstan-type Frame array{n: int|null, frame: string}
 * @phpstan-type Subscribers array<string, array{seen: int, joined: int}>
 * @phpstan-type Ledger array{last: int, floor: int, taken: array<int, int>}
 */
class RelayQueues
{
    /** Sessions expire after an hour without activity. */
    public const TTL_SECONDS = 3600;

    /** Max frames held for a session nobody has joined yet. */
    private const PENDING_CAP = 64;

    /** A subscriber not heard from for this long is gone. */
    private const SUBSCRIBER_TTL_SECONDS = 60;

    /**
     * The configured store. Refuses one without locks: the relay would look healthy on it and
     * lose frames.
     */
    public function store(): Repository
    {
        $name = config('agent-relay.cache_store');
        $store = Cache::store($name);

        if (! $store->getStore() instanceof LockProvider) {
            throw new LogicException(sprintf(
                'The agent relay needs a cache store with atomic locks, and [%s] has none. Set AGENT_RELAY_CACHE_STORE to a redis, database or memcached store. A file store works too, except on Windows with several PHP workers, where its locks fail.',
                $name ?? config('cache.default'),
            ));
        }

        return $store;
    }

    /** How long a sender waits for the lock before it is told to try again. */
    public function lockWaitMs(): int
    {
        return max(0, (int) config('agent-relay.lock_wait_ms', 5000));
    }

    /**
     * Put a subscriber on the list, or refresh the entry it has. A new one takes the frames
     * held back while nobody listened; the next one does not get them too.
     *
     * @return bool Whether it was not on the list.
     *
     * @throws RelayBusy
     */
    public function join(string $session, string $direction, string $subscriberId, int $waitMs): bool
    {
        return $this->locked($session, $direction, $waitMs, function (Repository $cache) use ($session, $direction, $subscriberId): bool {
            [$subscribers, $ledger] = $this->read($cache, $session, $direction);
            $isNew = ! isset($subscribers[$subscriberId]);
            $subscribers[$subscriberId] = [
                'seen' => time(),
                'joined' => $isNew ? $ledger['last'] : $subscribers[$subscriberId]['joined'],
            ];
            $this->dropSilent($cache, $session, $direction, $subscribers, $ledger);
            $this->write($cache, $session, $direction, $subscribers, $ledger);

            $frames = $this->frames($cache, $this->queueKey($session, $direction, $subscriberId));
            if ($isNew) {
                $pendingKey = $this->pendingKey($session, $direction);
                array_push($frames, ...$this->frames($cache, $pendingKey));
                $cache->forget($pendingKey);
            }
            // Written even when empty, so the queue exists for as long as its reader does.
            // hasFrames() depends on that.
            $this->putFrames($cache, $this->queueKey($session, $direction, $subscriberId), $frames);

            return $isNew;
        });
    }

    /**
     * Whether there is something to take. Cheap enough to ask several times a second.
     *
     * It reads without the lock, which is only safe on a queue that already exists: the file
     * store deletes a file it finds empty or expired, and a file is empty for an instant while
     * it is being created. {@see join()} creates it before its reader ever looks, and take()
     * and join() keep it from expiring.
     */
    public function hasFrames(string $session, string $direction, string $subscriberId): bool
    {
        return $this->store()->get($this->queueKey($session, $direction, $subscriberId), []) !== [];
    }

    /**
     * Take everything queued for a subscriber. The frames are the caller's from here on, and
     * count as delivered unless it hands them back to {@see leave()}.
     *
     * @return list<Frame>
     *
     * @throws RelayBusy
     */
    public function take(string $session, string $direction, string $subscriberId, int $waitMs): array
    {
        return $this->locked($session, $direction, $waitMs, function (Repository $cache) use ($session, $direction, $subscriberId): array {
            [$subscribers, $ledger] = $this->read($cache, $session, $direction);
            $queueKey = $this->queueKey($session, $direction, $subscriberId);
            $frames = $this->frames($cache, $queueKey);

            foreach ($frames as ['n' => $n]) {
                if ($n !== null) {
                    $ledger['taken'][$n] = ($ledger['taken'][$n] ?? 0) + 1;
                }
            }
            $this->write($cache, $session, $direction, $subscribers, $ledger);
            $this->putFrames($cache, $queueKey, []);

            return $frames;
        });
    }

    /**
     * Queue a frame for every subscriber, or hold it for the first one to arrive.
     *
     * @throws RelayBusy
     */
    public function send(string $session, string $direction, string $frame, int $waitMs): void
    {
        $this->locked($session, $direction, $waitMs, function (Repository $cache) use ($session, $direction, $frame): void {
            [$subscribers, $ledger] = $this->read($cache, $session, $direction);
            $this->dropSilent($cache, $session, $direction, $subscribers, $ledger);
            $sent = ['n' => ++$ledger['last'], 'frame' => $frame];
            $this->write($cache, $session, $direction, $subscribers, $ledger);

            if ($subscribers === []) {
                // Nobody is listening YET. Hold the frame for the first subscriber to arrive
                // rather than discarding it: an external agent that posts `initialize` before
                // the browser's receive leg has connected used to get a 200 for a frame that
                // went nowhere, then wait for a reply that could never come.
                $this->hold($cache, $session, $direction, [$sent]);
            }

            foreach (array_keys($subscribers) as $subscriberId) {
                $queueKey = $this->queueKey($session, $direction, (string) $subscriberId);
                $this->putFrames($cache, $queueKey, [...$this->frames($cache, $queueKey), $sent]);
            }
        });
    }

    /**
     * Take a closed stream off the list, and pass on the frames it never wrote.
     *
     * Nobody is waiting for this answer, so it outlasts even a lock whose holder died.
     *
     * @param  list<Frame>  $unwritten  Frames taken from the queue but never written.
     *
     * @throws RelayBusy
     */
    public function leave(string $session, string $direction, string $subscriberId, array $unwritten = []): void
    {
        $waitMs = $this->lockSeconds() * 1000 + $this->lockWaitMs();

        $this->locked($session, $direction, $waitMs, function (Repository $cache) use ($session, $direction, $subscriberId, $unwritten): void {
            [$subscribers, $ledger] = $this->read($cache, $session, $direction);
            foreach ($unwritten as ['n' => $n]) {
                // Counted, because another subscriber may have taken its own copy.
                if ($n !== null && isset($ledger['taken'][$n]) && --$ledger['taken'][$n] === 0) {
                    unset($ledger['taken'][$n]);
                }
            }

            $this->remove($cache, $session, $direction, $subscriberId, $subscribers, $ledger, $unwritten);
            $this->dropSilent($cache, $session, $direction, $subscribers, $ledger);
            $this->write($cache, $session, $direction, $subscribers, $ledger);
        });
    }

    /**
     * Drop subscribers we haven't heard from: a crashed SSE stream, or a browser that stopped
     * long-polling. Otherwise their queues pile up. Live ones stay fresh: SSE refreshes on each
     * 15s keepalive, long-poll on each ≤25s round-trip.
     *
     * Their unread frames are passed on like those of a closed stream. The queue goes with
     * them, so one that comes back under the same id starts empty and cannot repeat a frame.
     *
     * @param  Subscribers  $subscribers
     * @param  Ledger  $ledger
     */
    private function dropSilent(Repository $cache, string $session, string $direction, array &$subscribers, array $ledger): void
    {
        foreach ($subscribers as $subscriberId => $subscriber) {
            if ($this->isSilent($subscriber)) {
                $this->remove($cache, $session, $direction, (string) $subscriberId, $subscribers, $ledger);
            }
        }
    }

    /**
     * @param  Subscribers  $subscribers
     * @param  Ledger  $ledger
     * @param  list<Frame>  $unwritten
     */
    private function remove(Repository $cache, string $session, string $direction, string $subscriberId, array &$subscribers, array $ledger, array $unwritten = []): void
    {
        unset($subscribers[$subscriberId]);
        $queueKey = $this->queueKey($session, $direction, $subscriberId);
        $left = [...$unwritten, ...$this->frames($cache, $queueKey)];
        $cache->forget($queueKey);

        if ($left !== []) {
            $this->passOn($cache, $session, $direction, $left, $subscribers, $ledger);
        }
    }

    /**
     * Find a new reader for frames whose subscriber is gone and never delivered them.
     *
     * A frame another subscriber still has queued, or took (even one that has left since), is
     * dropped: it was or will be delivered. So is one the ledger cannot vouch for. Any other
     * goes to exactly one subscriber, the earliest to join after it was sent, or is held when
     * nobody is listening.
     *
     * @param  list<Frame>  $frames
     * @param  Subscribers  $subscribers  Those still listed. Silent ones may hold a copy, and
     *                                    are never given one.
     * @param  Ledger  $ledger
     */
    private function passOn(Repository $cache, string $session, string $direction, array $frames, array $subscribers, array $ledger): void
    {
        $queued = [];
        foreach (array_keys($subscribers) as $subscriberId) {
            foreach ($this->frames($cache, $this->queueKey($session, $direction, (string) $subscriberId)) as ['n' => $n]) {
                $queued[$n ?? 0] = true;
            }
        }

        $listening = array_filter($subscribers, fn (array $subscriber): bool => ! $this->isSilent($subscriber));
        // Earliest first. Stable, so two that joined between the same frames keep their order.
        uasort($listening, fn (array $a, array $b): int => $a['joined'] <=> $b['joined']);

        $held = [];
        $given = [];
        foreach ($frames as $frame) {
            $n = $frame['n'];
            if ($n === null || $n <= $ledger['floor'] || isset($ledger['taken'][$n]) || isset($queued[$n])) {
                continue;
            }
            if ($listening === []) {
                $held[] = $frame;

                continue;
            }
            // Somebody who was listed when it was sent got a copy then. If that copy is neither
            // queued nor recorded as taken, its fate is unknown, and the frame is not repeated.
            $heir = array_find_key($listening, fn (array $subscriber): bool => $subscriber['joined'] >= $n);
            if ($heir !== null) {
                $given[$heir][] = $frame;
            }
        }

        if ($held !== []) {
            $this->hold($cache, $session, $direction, $held);
        }
        foreach ($given as $subscriberId => $new) {
            $queueKey = $this->queueKey($session, $direction, (string) $subscriberId);
            $this->putFrames($cache, $queueKey, [...$this->frames($cache, $queueKey), ...$new]);
        }
    }

    /**
     * Hold frames for the next subscriber. Bounded: a session that is shared and never joined
     * must not grow without limit. Oldest frames go first, since a stale handshake is worth
     * less than the call that follows it.
     *
     * @param  list<Frame>  $frames
     */
    private function hold(Repository $cache, string $session, string $direction, array $frames): void
    {
        $pendingKey = $this->pendingKey($session, $direction);
        $this->putFrames($cache, $pendingKey, [...$this->frames($cache, $pendingKey), ...$frames], self::PENDING_CAP);
    }

    /** @return list<Frame> */
    private function frames(Repository $cache, string $key): array
    {
        return array_map(
            fn (array|string $frame): array => is_array($frame) ? $frame : ['n' => null, 'frame' => $frame],
            $cache->get($key, []),
        );
    }

    /**
     * Store a list of frames in the order they were sent. Those without a number are older.
     *
     * @param  list<Frame>  $frames
     */
    private function putFrames(Repository $cache, string $key, array $frames, ?int $keepNewest = null): void
    {
        usort($frames, fn (array $a, array $b): int => ($a['n'] ?? 0) <=> ($b['n'] ?? 0));
        $cache->put($key, $keepNewest === null ? $frames : array_slice($frames, -$keepNewest), self::TTL_SECONDS);
    }

    /**
     * The subscribers, each with when it was last heard from and the last frame number at the
     * moment it joined; and the ledger.
     *
     * The ledger has the last number given out, how many subscribers took each frame, and a
     * floor. Only so many taken numbers are remembered, and at or below the floor nothing is
     * known any more. A new ledger starts at the clock, not at zero, so that if the cache loses
     * one, frames numbered by it are below the floor and their numbers are not used again.
     *
     * @return array{Subscribers, Ledger}
     */
    private function read(Repository $cache, string $session, string $direction): array
    {
        $now = (int) (microtime(true) * 1_000_000);

        return [
            array_map(
                fn (array|int $subscriber): array => is_array($subscriber) ? $subscriber : ['seen' => $subscriber, 'joined' => 0],
                $cache->get($this->subscribersKey($session, $direction), []),
            ),
            $cache->get($this->ledgerKey($session, $direction)) ?? ['last' => $now, 'floor' => $now, 'taken' => []],
        ];
    }

    /**
     * @param  Subscribers  $subscribers
     * @param  Ledger  $ledger
     */
    private function write(Repository $cache, string $session, string $direction, array $subscribers, array $ledger): void
    {
        $tooMany = count($ledger['taken']) - max(0, (int) config('agent-relay.remembered_frames', 1000));
        if ($tooMany > 0) {
            ksort($ledger['taken']);
            $forgotten = array_slice($ledger['taken'], 0, $tooMany, true);
            $ledger['taken'] = array_slice($ledger['taken'], $tooMany, null, true);
            $ledger['floor'] = max($ledger['floor'], array_key_last($forgotten));
        }

        $cache->put($this->ledgerKey($session, $direction), $ledger, self::TTL_SECONDS);
        $cache->put($this->subscribersKey($session, $direction), $subscribers, self::TTL_SECONDS);
    }

    /** @param  array{seen: int, joined: int}  $subscriber */
    private function isSilent(array $subscriber): bool
    {
        return time() - $subscriber['seen'] >= self::SUBSCRIBER_TTL_SECONDS;
    }

    /**
     * Run a change under the lock of this session and direction. Never write to a client or
     * wait for anything inside it.
     *
     * @template T
     *
     * @param  Closure(Repository): T  $change
     * @return T
     *
     * @throws RelayBusy
     */
    private function locked(string $session, string $direction, int $waitMs, Closure $change): mixed
    {
        $cache = $this->store();
        $lock = $cache->getStore()->lock("wb-share:lock:{$session}:{$direction}", $this->lockSeconds());

        $deadline = microtime(true) + $waitMs / 1000;
        while (true) {
            $failure = null;
            try {
                if ($lock->get()) {
                    break;
                }
            } catch (ErrorException $e) {
                // On Windows the file store cannot open a lock file that another process is
                // deleting at that moment. The next try can. A lasting error still surfaces.
                $failure = $e;
            }

            if (microtime(true) >= $deadline) {
                throw $failure ?? new RelayBusy("The relay queues of session [{$session}] are busy.");
            }
            // Irregular, so that waiting requests do not keep colliding.
            usleep(random_int(2000, 10000));
        }

        try {
            return $change($cache);
        } finally {
            $lock->release();
        }
    }

    private function lockSeconds(): int
    {
        return max(1, (int) config('agent-relay.lock_seconds', 10));
    }

    /**
     * Frames fanned out while no subscriber was registered.
     *
     * Per SESSION rather than per subscriber-at-send-time, which is the whole
     * point: the subscriber it is for does not exist yet.
     */
    private function pendingKey(string $session, string $direction): string
    {
        return "wb-share:pending:{$session}:{$direction}";
    }

    private function subscribersKey(string $session, string $direction): string
    {
        return "wb-share:subs:{$session}:{$direction}";
    }

    private function ledgerKey(string $session, string $direction): string
    {
        return "wb-share:ledger:{$session}:{$direction}";
    }

    private function queueKey(string $session, string $direction, string $subscriberId): string
    {
        return "wb-share:queue:{$session}:{$direction}:{$subscriberId}";
    }
}
