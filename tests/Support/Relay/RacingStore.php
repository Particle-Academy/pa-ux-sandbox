<?php

namespace Tests\Support\Relay;

use Closure;
use ErrorException;
use Illuminate\Cache\ArrayLock;
use Illuminate\Cache\ArrayStore;

/**
 * An array store that runs a callback just before it writes or deletes a key: the moment
 * between somebody's read and their write, where another request can get in.
 */
final class RacingStore extends ArrayStore
{
    /** @var list<int> The hold time asked for by each lock. */
    public array $lockSeconds = [];

    /** How many of the next locks cannot be opened, as when another process deletes the file. */
    public int $unopenableLocks = 0;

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

        return new class($this, $name, $seconds, $owner) extends ArrayLock
        {
            public function acquire()
            {
                if ($this->store->unopenableLocks > 0) {
                    $this->store->unopenableLocks--;

                    throw new ErrorException('fopen(): Failed to open stream: Permission denied');
                }

                return parent::acquire();
            }
        };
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
