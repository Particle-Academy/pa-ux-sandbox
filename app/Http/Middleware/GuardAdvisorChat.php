<?php

namespace App\Http\Middleware;

use App\Models\AdvisorChat;
use App\Support\Advisor\AdvisorLimits;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stands in front of every fancy-chat-php route (`/fancy-chat/*`).
 *
 * - The advisor switched off: 404, as if the routes did not exist.
 * - A thread route for a chat that is not the signed-in user's: 404. (The
 *   package's access resolver refuses it too; this answers first and says less.)
 * - A message or a retry, which starts a turn: refused before the package sees
 *   it when the month is paused, the day's or the chat's messages are used, it
 *   carries anything but text (no uploads), or it is too long. A turn that was
 *   accepted is recorded, and that record is what the limits count.
 */
class GuardAdvisorChat
{
    public function __construct(private AdvisorLimits $limits) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! AdvisorLimits::enabled()) {
            abort(404);
        }

        $threadId = $request->route('thread');
        $chat = null;
        if (is_string($threadId)) {
            $chat = AdvisorChat::ownedThread($threadId, $request->user()?->getKey());
            if ($chat === null) {
                abort(404);
            }
        }

        $startsTurn = $chat !== null && $request->routeIs('fancy-chat.send', 'fancy-chat.retry');
        if (! $startsTurn) {
            return $next($request);
        }

        $text = null;
        if ($request->routeIs('fancy-chat.send')) {
            $parts = $request->input('parts');
            if (! is_array($parts) || $parts === []) {
                return self::refuse('advisor.empty', 422, 'Type a message first.');
            }
            $texts = [];
            foreach ($parts as $part) {
                if (! is_array($part) || ($part['kind'] ?? null) !== 'text' || ! is_string($part['text'] ?? null)) {
                    return self::refuse('advisor.attachments', 422, 'The advisor takes text only: no files or images.');
                }
                $texts[] = $part['text'];
            }
            $text = implode("\n", $texts);
            if (mb_strlen($text) > $this->limits->messageChars()) {
                return self::refuse('advisor.too_long', 422, "Keep a message under {$this->limits->messageChars()} characters.");
            }
        }

        $refusal = $this->limits->refusal($request->user(), $chat);
        if ($refusal !== null) {
            return self::refuse($refusal['error'], $refusal['status'], $refusal['message']);
        }

        $response = $next($request);
        if ($response->getStatusCode() === 201) {
            $this->limits->record($request->user(), $chat, $text);
        }

        return $response;
    }

    private static function refuse(string $error, int $status, string $message): JsonResponse
    {
        return new JsonResponse(['error' => $error, 'message' => $message], $status);
    }
}
