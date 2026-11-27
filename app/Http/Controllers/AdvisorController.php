<?php

namespace App\Http\Controllers;

use App\Models\AdvisorChat;
use App\Models\User;
use App\Support\Advisor\AdvisorLimits;
use App\Support\Advisor\AdvisorSpendLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * /advisor: the package advisor chat.
 *
 * Signed out, the page is a GitHub sign-in prompt and nothing else. Signed in,
 * it lists the user's OWN chats and opens one; every chat route resolves the
 * chat through the user, so another user's chat is a 404.
 */
class AdvisorController extends Controller
{
    public function __construct(private AdvisorLimits $limits, private AdvisorSpendLedger $ledger) {}

    public function index(Request $request): Response
    {
        return $this->page($request, null);
    }

    public function show(Request $request, string $thread): Response
    {
        $chat = AdvisorChat::ownedThread($thread, $request->user()?->getKey());
        abort_if($chat === null, 404);

        return $this->page($request, $chat);
    }

    public function store(Request $request): RedirectResponse
    {
        $chat = AdvisorChat::query()->create(['user_id' => $request->user()->getKey()]);

        return redirect()->route('advisor.show', $chat->thread_id);
    }

    /** Sign in with GitHub and come back here. */
    public function signIn(Request $request): RedirectResponse
    {
        $request->session()->put('url.intended', route('advisor.index', absolute: false));

        return redirect()->route('auth.github');
    }

    private function page(Request $request, ?AdvisorChat $chat): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        $paused = $this->ledger->paused();

        return Inertia::render('Advisor/Index', [
            'signedIn' => $user !== null,
            'signInUrl' => route('advisor.sign-in', absolute: false),
            'paused' => $paused,
            'pausedMessage' => $paused ? AdvisorLimits::pausedMessage() : null,
            'chats' => $user === null ? [] : AdvisorChat::query()
                ->where('user_id', $user->getKey())
                ->latest('updated_at')
                ->limit(50)
                ->get()
                ->map(fn (AdvisorChat $c): array => [
                    'threadId' => $c->thread_id,
                    'title' => $c->title,
                    'updatedAt' => $c->updated_at?->toIso8601String(),
                ])
                ->values()
                ->all(),
            'activeChat' => $chat === null ? null : [
                'threadId' => $chat->thread_id,
                'title' => $chat->title,
                'turnsUsed' => $this->limits->turnsUsed($chat),
            ],
            'limits' => [
                'messagesPerDay' => $this->limits->messagesPerDay(),
                'remainingToday' => $user === null ? null : $this->limits->remainingToday($user),
                'turnsPerChat' => $this->limits->turnsPerChat(),
                'messageChars' => $this->limits->messageChars(),
            ],
            'chatBaseUrl' => '/'.trim((string) config('fancy-chat.prefix', 'fancy-chat'), '/'),
        ]);
    }
}
