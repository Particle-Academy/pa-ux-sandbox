<?php

/*
 * The clock RelayQueues judges silence by, so a test can let a minute pass. Loaded before the
 * class runs: PHP remembers the first function a call resolved to.
 */

namespace App\Support\AgentRelay;

function time(): int
{
    return \time() + (int) config('relay-test.seconds_ahead', 0);
}
