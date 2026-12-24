<?php

namespace Tests\Support\Relay;

use Closure;
use Fiber;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * An SSE response run one loop round at a time, so a test decides exactly what happens
 * between two rounds, or while another request is half way through a change.
 *
 * The loop's own `usleep()` is where it pauses; see controller-functions.php.
 */
final class SteppedStream
{
    private static ?self $current = null;

    public string $output = '';

    /** Seconds the loop's clock runs ahead of the real one. */
    public int $clockOffset = 0;

    /** @var Closure(self): bool */
    private Closure $closed;

    private Fiber $fiber;

    public function __construct(StreamedResponse $response)
    {
        $this->closed = fn (): bool => false;
        $this->fiber = new Fiber(fn () => $response->sendContent());
    }

    public static function running(): ?self
    {
        return self::$current;
    }

    public function isClosed(): bool
    {
        return ($this->closed)($this);
    }

    /**
     * Close the client's end. PHP only finds out when a write fails, so a test can pass the
     * condition under which it does.
     *
     * @param  (Closure(self): bool)|null  $noticed
     */
    public function close(?Closure $noticed = null): self
    {
        $this->closed = $noticed ?? fn (): bool => true;

        return $this;
    }

    /** Run up to the end of the next round (or to the end of the response). */
    public function step(int $rounds = 1): self
    {
        for ($i = 0; $i < $rounds && ! $this->fiber->isTerminated(); $i++) {
            $outer = self::$current;
            self::$current = $this;
            ob_start(function (string $chunk): string {
                $this->output .= $chunk;

                return '';
            });

            try {
                $this->fiber->isStarted() ? $this->fiber->resume() : $this->fiber->start();
            } finally {
                ob_end_flush();
                self::$current = $outer;
            }
        }

        return $this;
    }

    public function hasEnded(): bool
    {
        return $this->fiber->isTerminated();
    }

    /** @return list<string> The frames written to the client, in order. */
    public function frames(): array
    {
        preg_match_all('/^event: mcp\ndata: (.*)$/m', $this->output, $matches);

        return $matches[1];
    }
}
