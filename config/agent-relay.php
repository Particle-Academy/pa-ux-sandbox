<?php

return [
    /*
    | Keep relay queues away from the application's database cache. Long-poll
    | subscribers update these keys concurrently; SQLite cannot safely serve
    | that workload under Herd. Production may set this to a shared Redis store.
    |
    | The store must support atomic locks (file, redis, database, memcached,
    | dynamodb, and array in tests); the relay refuses one that does not. The file
    | store and its locks only cover ONE server: several servers need a shared
    | store such as Redis. Do not use a `failover` store, which would split the
    | queues between two stores.
    */
    'cache_store' => env('AGENT_RELAY_CACHE_STORE', env('APP_ENV') === 'testing' ? 'array' : 'file'),

    /*
    | Every change to a session's queues happens under a lock, held for a few
    | milliseconds. `lock_seconds` is when the lock of a process that died is
    | given up; keep it far above the time a change takes, because a process that
    | is slower than this no longer has the queues to itself. `lock_wait_ms` is how
    | long a sender waits for the lock before it gets a 503 and must send again.
    | Readers wait 200 ms at most, then try again on their next round.
    */
    'lock_seconds' => (int) env('AGENT_RELAY_LOCK_SECONDS', 10),
    'lock_wait_ms' => (int) env('AGENT_RELAY_LOCK_WAIT_MS', 5000),

    /*
    | How many delivered frames the relay remembers per session and direction.
    | When a stream closes with frames it never wrote, they go to a reader that
    | came later, unless somebody else already got them. A frame too old to be
    | remembered is dropped, never repeated.
    */
    'remembered_frames' => (int) env('AGENT_RELAY_REMEMBERED_FRAMES', 1000),
];
