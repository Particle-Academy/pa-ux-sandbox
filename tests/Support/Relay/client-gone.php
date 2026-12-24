<?php

/*
 * Lets relay-worker.php play a client that closes its end: the relay finds out at the first
 * write after that, as it does on a real connection.
 */

namespace App\Http\Controllers;

function connection_aborted(): int
{
    return ($GLOBALS['relayClientGone'] ?? false) ? 1 : 0;
}
