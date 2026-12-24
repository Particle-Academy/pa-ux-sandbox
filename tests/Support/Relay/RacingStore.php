<?php

namespace Tests\Support\Relay;

use Closure;
use Illuminate\Cache\ArrayStore;

/**
 * An array store that runs a callback just before it writes or deletes a key: the moment
 * between somebody's read and their write, where another request can get in.
 */
final class RacingStore extends ArrayStore
{
    /** @var list<int> The hold time asked for by each lock. */
    public array $lockSeconds = [];

    private ?Closure $rival = null;

    private string $key = '';

    private int $remaining = 0;

    /** True while the rival runs: its own writes must not set it off again. */
    private bool $racing = false;

    /** Run $rival before each of the next $times writes to $key. */
    public function race(string $key, Closure $rival, int $times = 1): void
    {
        $this->key = $key;
        $this->rival = $rival;
        $this->remaining = $times;
    }

    public function stopRacing(): void
    {
        $this->rival = null;
    }

    public function put($key, $value, $seconds)
    {
        $this->letRivalIn($key);

        return parent::put($key, $value, $seconds);
    }

    public function forget($key)
    {
        $this->letRivalIn($key);

        return parent::forget($key);
    }

    public function lock($name, $seconds = 0, $owner = null)
    {
        $this->lockSeconds[] = $seconds;

        return parent::lock($name, $seconds, $owner);
    }

    private function letRivalIn(string $key): void
    {
        if ($this->rival === null || $this->racing || $this->remaining === 0 || $key !== $this->key) {
            return;
        }

        $this->remaining--;
        $this->racing = true;

        try {
            ($this->rival)();
        } finally {
            $this->racing = false;
        }
    }
}
