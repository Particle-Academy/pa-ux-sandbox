<?php

/*
 * Stand-ins for the three global functions the relay's SSE loop calls, so a test can step the
 * loop round by round and close its connection. PHP looks in the calling namespace first.
 *
 * Loaded by the test files at the top, before the controller runs any of these calls: PHP
 * remembers the first function each call resolved to. With no stream running they do exactly
 * what the global functions do.
 */

namespace App\Http\Controllers;

use Tests\Support\Relay\SteppedStream;

function usleep(int $microseconds): void
{
    if (SteppedStream::running() === null) {
        \usleep($microseconds);

        return;
    }

    \Fiber::suspend();
}

function connection_aborted(): int
{
    return SteppedStream::running()?->isClosed() ? 1 : \connection_aborted();
}

function time(): int
{
    return \time() + (SteppedStream::running()?->clockOffset ?? 0);
}
