<?php

namespace App\Support\AgentRelay;

use RuntimeException;

/** The relay's lock could not be had in time. Nothing was changed; trying again is safe. */
final class RelayBusy extends RuntimeException {}
