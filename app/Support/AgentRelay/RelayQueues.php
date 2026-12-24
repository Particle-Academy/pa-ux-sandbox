<?php

namespace App\Support\AgentRelay;

use Closure;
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
 * Where a crash between two writes could either lose a frame or deliver it twice, the order
 * chosen loses it: a tool call that runs twice is worse than one that never runs.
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
                'The agent relay needs a cache store with atomic locks, and [%s] has none. Set AGENT_RELAY_CACHE_STORE to a file, redis, database or memcached store.',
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
            $subsKey = $this->subscribersKey($session, $direction);
            $queueKey = $this->queueKey($session, $direction, $subscriberId);

            $subscribers = $cache->get($subsKey, []);
            $isNew = ! isset($subscribers[$subscriberId]);
            $subscribers[$subscriberId] = time();
            $cache->put($subsKey, $subscribers, self::TTL_SECONDS);

            $frames = $cache->get($queueKey, []);
            if ($isNew) {
                array_push($frames, ...$cache->pull($this->pendingKey($session, $direction), []));
            }
            // Written even when empty, so the queue exists for as long as its reader does.
            // hasFrames() depends on that.
            $cache->put($queueKey, $frames, self::TTL_SECONDS);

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
     * Take everything queued for a subscriber. The frames are the caller's from here on.
     *
     * @return list<string>
     *
     * @throws RelayBusy
     */
    public function take(string $session, string $direction, string $subscriberId, int $waitMs): array
    {
        return $this->locked($session, $direction, $waitMs, function (Repository $cache) use ($session, $direction, $subscriberId): array {
            $queueKey = $this->queueKey($session, $direction, $subscriberId);
            $frames = $cache->get($queueKey, []);
            $cache->put($queueKey, [], self::TTL_SECONDS);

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
            $subsKey = $this->subscribersKey($session, $direction);
            // Drop subscribers we haven't heard from: a crashed SSE stream, or a browser that
            // stopped long-polling. Otherwise their queues pile up. Live ones stay fresh: SSE
            // refreshes on each 15s keepalive, long-poll on each ≤25s round-trip.
            $now = time();
            $subscribers = array_filter(
                $cache->get($subsKey, []),
                fn ($seenAt): bool => ($now - (int) $seenAt) < self::SUBSCRIBER_TTL_SECONDS,
            );

            if ($subscribers === []) {
                // Nobody is listening YET. Hold the frame for the first subscriber to arrive
                // rather than discarding it: an external agent that posts `initialize` before
                // the browser's receive leg has connected used to get a 200 for a frame that
                // went nowhere, then wait for a reply that could never come.
                $this->hold($cache, $session, $direction, [
                    ...$cache->get($this->pendingKey($session, $direction), []),
                    $frame,
                ]);
            }

            foreach (array_keys($subscribers) as $subscriberId) {
                $queueKey = $this->queueKey($session, $direction, (string) $subscriberId);
                $cache->put($queueKey, [...$cache->get($queueKey, []), $frame], self::TTL_SECONDS);
            }

            $cache->put($subsKey, $subscribers, self::TTL_SECONDS);
        });
    }

    /**
     * Take a closed stream off the list. When it was the last one, the frames it never wrote go
     * back to being held for the next subscriber. While others are listed they have their own
     * copy, and handing it back would deliver the frame twice.
     *
     * Nobody is waiting for this answer, so it outlasts even a lock whose holder died.
     *
     * @param  list<string>  $unwritten  Frames taken from the queue but never written.
     *
     * @throws RelayBusy
     */
    public function leave(string $session, string $direction, string $subscriberId, array $unwritten = []): void
    {
        $waitMs = $this->lockSeconds() * 1000 + $this->lockWaitMs();

        $this->locked($session, $direction, $waitMs, function (Repository $cache) use ($session, $direction, $subscriberId, $unwritten): void {
            $subsKey = $this->subscribersKey($session, $direction);
            $subscribers = $cache->get($subsKey, []);
            unset($subscribers[$subscriberId]);
            $cache->put($subsKey, $subscribers, self::TTL_SECONDS);

            $undelivered = [...$unwritten, ...$cache->pull($this->queueKey($session, $direction, $subscriberId), [])];
            if ($subscribers === [] && $undelivered !== []) {
                // Anything already held came after this stream fell off the list.
                $this->hold($cache, $session, $direction, [
                    ...$undelivered,
                    ...$cache->get($this->pendingKey($session, $direction), []),
                ]);
            }
        });
    }

    /**
     * Store the held frames. Bounded: a session that is shared and never joined must not grow
     * without limit. Oldest frames go first, since a stale handshake is worth less than the
     * call that follows it.
     *
     * @param  list<string>  $frames
     */
    private function hold(Repository $cache, string $session, string $direction, array $frames): void
    {
        $cache->put($this->pendingKey($session, $direction), array_slice($frames, -self::PENDING_CAP), self::TTL_SECONDS);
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
        while (! $lock->get()) {
            if (microtime(true) >= $deadline) {
                throw new RelayBusy("The relay queues of session [{$session}] are busy.");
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

    private function queueKey(string $session, string $direction, string $subscriberId): string
    {
        return "wb-share:queue:{$session}:{$direction}:{$subscriberId}";
    }
}
