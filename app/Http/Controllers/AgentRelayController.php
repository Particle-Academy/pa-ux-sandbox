<?php

namespace App\Http\Controllers;

use App\Support\AgentRelay\RelayBusy;
use App\Support\AgentRelay\RelayQueues;
use App\Support\SelfSite;
use FancyHeuristics\Facades\Heuristics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * In-memory relay broker for agent ⟷ browser MCP sessions.
 *
 * Generic — it carries any JSON-RPC/MCP frames (co-browse, whiteboard, flow, …),
 * not just whiteboard. Served at /agent-relay/* (and /whiteboard-share/* as a
 * back-compat alias; state is keyed by session id, not path, so the two are
 * interchangeable). Two endpoints, both gated on a shared secret token (the
 * session token generated client-side and embedded in the share URL):
 *
 *   POST /agent-relay/{id}/inbox?token=…
 *     - body: a single JSON-RPC frame (or batch as array)
 *     - effect: enqueue the frame for delivery to all SSE subscribers
 *
 *   GET  /agent-relay/{id}/events?token=…
 *     - response: SSE stream
 *     - delivers each enqueued frame as `event: mcp\ndata: {...}\n\n`
 *
 * The browser-side SseRelayTransport opens the SSE stream; external MCP
 * clients (curl, custom agents) hit `/inbox` to send tool calls. Both
 * directions are JSON-RPC 2.0 framing — no transformation here.
 *
 * Storage is the cache store in config/agent-relay.php; {@see RelayQueues}
 * owns every read and write of it. Each session has a queue of pending frames
 * keyed by subscriber id; the SSE handler looks at its own queue every 200ms
 * and emits whatever's there. Sessions auto-expire after 1 hour of inactivity
 * (cache TTL is bumped on every read/write).
 *
 * A sender that cannot get at the queues in time gets a 503 `relay_busy`. The
 * frame was not accepted, so sending it again is safe.
 */
class AgentRelayController extends Controller
{
    private const POLL_INTERVAL_MS = 200;

    /** Time for a closed connection to answer the first probe. {@see clientIsGone()} */
    private const PROBE_GAP_MS = 5;

    /**
     * The longest a long-poll may park. Well under Cloudflare's 100-second
     * origin timeout (a 524 past it), and it bounds the FPM worker a parked
     * request holds. fancy-cf-relay asks for 20 s by default.
     */
    public const MAX_POLL_WAIT_MS = 25000;

    /**
     * Seconds between SSE keepalive comments. Cloudflare drops an origin
     * connection that sends nothing for 100 s, so an idle stream must speak
     * well inside that.
     */
    public const SSE_KEEPALIVE_SECONDS = 15;

    public function __construct(private readonly RelayQueues $queues) {}

    /**
     * The park window for a requested `wait`, clamped to 0..MAX_POLL_WAIT_MS.
     */
    public static function parkWindowMs(int $requested): int
    {
        return max(0, min($requested, self::MAX_POLL_WAIT_MS));
    }

    /** Inbound frames from external MCP clients → forwarded to all browser subscribers. */
    public function inbox(Request $request, string $session): JsonResponse
    {
        if (! $this->authenticates($request, $session)) {
            return response()->json(['error' => 'invalid_token'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        $payload = $request->getContent();
        if ($payload === '' || ! str_contains($payload, '"jsonrpc"')) {
            return response()->json(['error' => 'invalid_frame'], 400);
        }

        if (! $this->send($session, 'inbound', $payload)) {
            return $this->busy();
        }

        // Record agent tool calls as heuristics activity (server-side path —
        // catches headless relay clients that never open a collecting browser
        // tab). Best-effort: never let analytics break frame delivery.
        $this->recordAgentActivity($session, $payload);

        return response()->json(['ok' => true]);
    }

    /**
     * Translate inbound `tools/call` JSON-RPC frames into `actor:"agent"`
     * heuristics events, attributed to the showcase's own site. No-ops when the
     * site isn't dogfooding a pixel yet (no tracker snippet) or the frame isn't
     * a tool call. Wrapped so a malformed frame or a down collector can never
     * 500 the relay.
     */
    private function recordAgentActivity(string $session, string $payload): void
    {
        try {
            $siteKey = SelfSite::key();
            if ($siteKey === null) {
                return;
            }

            $decoded = json_decode($payload, true);
            if (! is_array($decoded)) {
                return;
            }
            // A frame may arrive singly or as a JSON-RPC batch (list of frames).
            $frames = array_is_list($decoded) ? $decoded : [$decoded];

            $events = [];
            foreach ($frames as $frame) {
                if (! is_array($frame) || ($frame['method'] ?? null) !== 'tools/call') {
                    continue;
                }
                $params = is_array($frame['params'] ?? null) ? $frame['params'] : [];
                $tool = (string) ($params['name'] ?? 'tool');
                $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

                $events[] = [
                    'kind' => 'click',
                    'actor' => 'agent',
                    'path' => isset($args['path']) && is_string($args['path']) ? $args['path'] : '/',
                    'ts' => (int) round(microtime(true) * 1000),
                    'targetId' => $tool,
                    'label' => str_replace('_', ' ', $tool),
                    'meta' => ['action' => $tool, 'source' => 'agent', 'via' => 'relay'],
                ];
            }

            if ($events === []) {
                return;
            }

            Heuristics::collect([
                'siteKey' => $siteKey,
                'sessionId' => 'relay-'.$session,
                'events' => $events,
            ]);
        } catch (\Throwable) {
            // best-effort — analytics must never break the relay
        }
    }

    /** Outbound frames from the browser-side server → forwarded to all external clients. */
    public function outbox(Request $request, string $session): JsonResponse
    {
        if (! $this->authenticates($request, $session)) {
            return response()->json(['error' => 'invalid_token'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        $payload = $request->getContent();
        if ($payload === '' || ! str_contains($payload, '"jsonrpc"')) {
            return response()->json(['error' => 'invalid_frame'], 400);
        }

        if (! $this->send($session, 'outbound', $payload)) {
            return $this->busy();
        }

        return response()->json(['ok' => true]);
    }

    /**
     * SSE stream. The `direction` query param decides which side this
     * subscriber is on: `inbound` for browsers (they want to RECEIVE frames
     * from external clients) or `outbound` for external clients (they want
     * to RECEIVE frames the browser-side server sent).
     */
    public function events(Request $request, string $session): StreamedResponse
    {
        if (! $this->authenticates($request, $session)) {
            return response()->stream(
                fn () => print "event: error\ndata: invalid_token\n\n",
                401,
                ['content-type' => 'text/event-stream', 'WWW-Authenticate' => 'Bearer', 'cache-control' => 'no-cache, no-transform', 'x-accel-buffering' => 'no'],
            );
        }

        // Default direction: a browser subscribes to inbound (frames from
        // external clients). Pass ?direction=outbound for the opposite.
        $direction = $request->query('direction', 'inbound') === 'outbound' ? 'outbound' : 'inbound';
        $subscriberId = bin2hex(random_bytes(8));

        return response()->stream(function () use ($session, $direction, $subscriberId) {
            @set_time_limit(0);
            @ini_set('output_buffering', 'off');
            @ini_set('zlib.output_compression', '0');

            // Outlive the client. By default PHP ends the script inside the write that
            // finds the client gone, and the cleanup below never runs.
            ignore_user_abort(true);

            // Register first, so frames are queued for this stream before the client
            // hears that it is open. A busy lock is no reason to fail: the loop tries again.
            $joined = $this->join($session, $direction, $subscriberId) !== null;
            // Outbound subscribers are external agents reading frames from
            // the browser. Notify the browser (inbound side) when one joins.
            $announce = $direction === 'outbound';

            echo "retry: 2000\n\n";
            $this->flush();

            $lastBeat = time();
            $unwritten = [];
            while (! connection_aborted()) {
                $joined = $joined || $this->join($session, $direction, $subscriberId) !== null;
                if ($joined && $announce) {
                    $announce = ! $this->announce($session, 'notifications/peer_joined', $subscriberId, self::POLL_INTERVAL_MS);
                }

                if ($this->queues->hasFrames($session, $direction, $subscriberId)) {
                    if ($this->clientIsGone()) {
                        break;
                    }

                    $unwritten = $this->take($session, $direction, $subscriberId);
                    while ($unwritten !== [] && ! connection_aborted()) {
                        // Off the list BEFORE the write: once it may have reached the
                        // client it must never be delivered again.
                        $frame = array_shift($unwritten);
                        echo "event: mcp\n";
                        echo 'data: '.$frame['frame']."\n\n";
                        $this->flush();
                    }
                }

                if ((time() - $lastBeat) >= self::SSE_KEEPALIVE_SECONDS) {
                    echo ": keepalive\n\n";
                    $this->flush();
                    $lastBeat = time();
                    // Join again: it keeps this stream fresh so a sender's 60s prune
                    // spares it, and puts it back if it fell off the list.
                    $joined = false;
                }
                usleep(self::POLL_INTERVAL_MS * 1000);
            }

            try {
                $this->queues->leave($session, $direction, $subscriberId, $unwritten);
            } catch (RelayBusy $e) {
                report($e);
            }

            if ($direction === 'outbound' && ! $this->announce($session, 'notifications/peer_left', $subscriberId, $this->queues->lockWaitMs())) {
                report(new RelayBusy("Could not announce that a peer left session [{$session}]."));
            }
        }, 200, [
            'content-type' => 'text/event-stream',
            // no-transform stops a proxy/CDN (Cloudflare) from buffering or
            // re-encoding the stream. NOTE: this does NOT fix Cloudflare's
            // HTTP/3 (QUIC) resetting long-lived SSE → net::ERR_QUIC_PROTOCOL_ERROR
            // — that needs HTTP/3 disabled at the edge (Cloudflare → Network →
            // HTTP/3 (with QUIC) → off) so the browser falls back to HTTP/2.
            'cache-control' => 'no-cache, no-transform',
            'x-accel-buffering' => 'no',
            'connection' => 'keep-alive',
        ]);
    }

    /**
     * Long-poll receive leg — the Cloudflare/CDN-safe alternative to {@see events()}.
     * A bounded version of the SSE drain loop: register the subscriber, park up to
     * ~`wait` ms draining its queue, then return JSON. Short requests sail through a
     * Cloudflare HTTP/3 (QUIC) edge that resets long-lived SSE streams. The client
     * (`@particle-academy/fancy-cf-relay`) re-polls immediately, echoing back the
     * `subscriber` id we hand out so it reads the same queue each time.
     *
     * The park is capped for FPM safety: each parked request holds one PHP-FPM
     * worker for the window — bounded here, unlike SSE which held one indefinitely.
     */
    public function poll(Request $request, string $session): JsonResponse
    {
        if (! $this->authenticates($request, $session)) {
            return response()->json(['error' => 'invalid_token'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        $direction = $request->query('direction', 'inbound') === 'outbound' ? 'outbound' : 'inbound';
        $subscriberId = (string) $request->query('subscriber', '');
        if (! preg_match('/^[a-f0-9]{16}$/', $subscriberId)) {
            $subscriberId = bin2hex(random_bytes(8));
        }
        // Cap the park so a parked request never ties up an FPM worker too long
        // (the actual cap is the $deadline below). The execution budget is only
        // ever RAISED to cover the park + headroom — never lowered: shrinking an
        // unlimited budget (CLI/tests, where set_time_limit persists across the
        // whole process) fataled the test suite five seconds after the first poll.
        $waitMs = self::parkWindowMs((int) $request->query('wait', 20000));
        $needed = (int) ceil(($waitMs + $this->queues->lockWaitMs()) / 1000) + 5;
        $current = (int) ini_get('max_execution_time');
        if ($current !== 0 && $current < $needed) {
            @set_time_limit($needed);
        }

        $deadline = microtime(true) + ($waitMs / 1000);
        $joined = false;
        $frames = [];
        do {
            // A busy lock is not an error for a reader: nothing is lost, and the next
            // round, or the next poll, tries again.
            if (! $joined && ($isNew = $this->join($session, $direction, $subscriberId)) !== null) {
                $joined = true;
                // A newly-arrived external (outbound) subscriber notifies the browser side,
                // mirroring the SSE handler.
                if ($isNew && $direction === 'outbound'
                    && ! $this->announce($session, 'notifications/peer_joined', $subscriberId, $this->queues->lockWaitMs())) {
                    report(new RelayBusy("Could not announce that a peer joined session [{$session}]."));
                }
            }
            if ($this->queues->hasFrames($session, $direction, $subscriberId)) {
                $frames = $this->take($session, $direction, $subscriberId);
            }
            if ($frames !== [] || microtime(true) >= $deadline || connection_aborted()) {
                break;
            }
            usleep(self::POLL_INTERVAL_MS * 1000);
        } while (true);

        // Keep this subscriber fresh (a sender prunes ones it hasn't heard from). One that
        // never got on the list joins on its next poll, which can still announce it.
        if ($joined) {
            $this->join($session, $direction, $subscriberId);
        }

        return response()->json(['subscriber' => $subscriberId, 'frames' => array_column($frames, 'frame')]);
    }

    /** Register a session token. Browsers POST here on share start. */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{4,64}$/'],
            'token' => ['required', 'string', 'min:16', 'max:128'],
        ]);
        $this->queues->store()->put($this->tokenKey($data['session']), hash('sha256', $data['token']), RelayQueues::TTL_SECONDS);

        return response()->json(['ok' => true]);
    }

    /** Unregister a session (host stops sharing). */
    public function unregister(Request $request, string $session): JsonResponse
    {
        if (! $this->authenticates($request, $session)) {
            return response()->json(['error' => 'invalid_token'], 401, ['WWW-Authenticate' => 'Bearer']);
        }
        $this->queues->store()->forget($this->tokenKey($session));

        return response()->json(['ok' => true]);
    }

    /** Whether the frame was accepted. False when the queues were busy; it can be sent again. */
    private function send(string $session, string $direction, string $payload, ?int $waitMs = null): bool
    {
        try {
            $this->queues->send($session, $direction, $payload, $waitMs ?? $this->queues->lockWaitMs());

            return true;
        } catch (RelayBusy) {
            return false;
        }
    }

    private function busy(): JsonResponse
    {
        return response()->json(['error' => 'relay_busy'], 503, ['Retry-After' => '1']);
    }

    /** Tell the browser side that an external subscriber came or went. */
    private function announce(string $session, string $method, string $subscriberId, int $waitMs): bool
    {
        return $this->send($session, 'inbound', (string) json_encode([
            'jsonrpc' => '2.0',
            'method' => $method,
            'params' => ['subscriberId' => $subscriberId, 'ts' => time() * 1000],
        ]), $waitMs);
    }

    /** Whether the subscriber is new, or null when the queues were busy. */
    private function join(string $session, string $direction, string $subscriberId): ?bool
    {
        try {
            return $this->queues->join($session, $direction, $subscriberId, $this->readerWaitMs());
        } catch (RelayBusy) {
            return null;
        }
    }

    /**
     * @return list<array{n: int|null, frame: string}> Empty when the queues were busy; the frames are still there.
     */
    private function take(string $session, string $direction, string $subscriberId): array
    {
        try {
            return $this->queues->take($session, $direction, $subscriberId, $this->readerWaitMs());
        } catch (RelayBusy) {
            return [];
        }
    }

    /** A reader comes back every round, so it never waits longer than one. */
    private function readerWaitMs(): int
    {
        return min(self::POLL_INTERVAL_MS, $this->queues->lockWaitMs());
    }

    private function authenticates(Request $request, string $session): bool
    {
        $token = $this->sessionToken($request);

        return $token !== null && $this->validateToken($session, $token);
    }

    /**
     * The session token from `Authorization: Bearer`, or from `?token=` for older clients.
     *
     * A header that is present but malformed is refused; it never falls back to the
     * address. So are a repeated token, and a header and an address that differ.
     */
    private function sessionToken(Request $request): ?string
    {
        $query = $request->query('token');
        $sent = preg_match_all('/(?:^|&)token(?:%5B|[\[=&]|$)/i', (string) $request->server('QUERY_STRING'));
        if (($query !== null && ! is_string($query)) || $sent > 1) {
            return null;
        }
        if (! $request->headers->has('Authorization')) {
            return $query;
        }
        $headers = $request->headers->all('authorization');
        if (count($headers) !== 1 || preg_match('/^Bearer ([^\s,]+)$/iD', (string) $headers[0], $match) !== 1) {
            return null;
        }

        return $query === null || hash_equals($match[1], $query) ? $match[1] : null;
    }

    private function validateToken(string $session, string $token): bool
    {
        if ($session === '' || $token === '') {
            return false;
        }
        $stored = $this->queues->store()->get($this->tokenKey($session));
        if ($stored === null) {
            return false;
        }

        return hash_equals((string) $stored, hash('sha256', $token));
    }

    private function tokenKey(string $session): string
    {
        return "wb-share:token:{$session}";
    }

    /**
     * Ask the connection before taking frames that would otherwise be written to nobody.
     *
     * PHP only learns that the client left when a write fails, so this writes a comment, which
     * SSE clients ignore. Twice: over TCP the first write after a disconnect still succeeds,
     * and it is the answer to that one that makes the next fail. Not a guarantee. A proxy that
     * keeps its side open, or a client that vanished without closing, still looks connected.
     */
    private function clientIsGone(): bool
    {
        foreach ([1, 2] as $attempt) {
            if ($attempt === 2) {
                usleep(self::PROBE_GAP_MS * 1000);
            }
            echo ": probe\n\n";
            $this->flush();
            if (connection_aborted()) {
                return true;
            }
        }

        return false;
    }

    private function flush(): void
    {
        if (function_exists('ob_get_level') && ob_get_level() > 0) {
            @ob_flush();
        }
        @flush();
    }
}
