<?php

namespace App\Http\Middleware;

use App\Services\PlayerProfile;
use App\Support\FeatureSites;
use App\Support\PlayerIdentity;
use App\Support\SelfSite;
use FancySeo\Facades\FancySeo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     */
    protected $rootView = 'showcase-app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Default shared props for every Inertia response.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'csrfToken' => csrf_token(),
            'auth' => [
                'user' => $user ? [
                    'name' => $user->name,
                    'github_username' => $user->github_username,
                    'avatar_url' => $user->avatar_url,
                    // How this user is drawn anywhere the chrome shows them —
                    // display name + avatar + owned cosmetics in one payload.
                    // See App\Support\PlayerIdentity.
                    'identity' => PlayerIdentity::for($user),
                    // Gamification summary for the chrome chip. Lazy so it
                    // only resolves on full page loads / when requested.
                    'player' => fn () => app(PlayerProfile::class)->summary($user),
                ] : null,
                // Admin chrome link, computed server-side from the `admin` Gate
                // — NOT the raw users.is_admin column, which is never sent to the
                // browser. Non-admins and guests get null, so their payload
                // carries no admin reference at all. This is a UI convenience
                // only: every /admin route is independently protected by the
                // `can:admin` middleware, so faking this client-side reveals and
                // grants nothing.
                'admin' => $user && Gate::forUser($user)->allows('admin')
                    ? ['url' => route('admin.dashboard', absolute: false)] // relative, like the other nav links (Inertia client visit)
                    : null,
            ],
            'flash' => [
                'auth_error' => fn () => $request->session()->get('auth_error'),
                'submitted' => fn () => $request->session()->get('submitted'),
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                // A freshly minted agent access key — shown ONCE (only its hash is stored).
                'agent_key_plaintext' => fn () => $request->session()->get('agent_key_plaintext'),
                // The commission rows a /referrals "simulate activity" run produced,
                // surfaced back to the page for immediate visual feedback.
                'mlm_rewards' => fn () => $request->session()->get('mlm_rewards'),
            ],
            // The showcase's own heuristics identity (read from the pasted Fancy
            // Pixel tracker), so the in-browser agent sink can attribute
            // agent-driven activity to the same site humans are tracked under.
            // Lazy: only resolves on full loads / explicit partial requests.
            'heuristicsSelf' => fn () => ($key = SelfSite::key()) === null ? null : [
                'siteKey' => $key,
                'endpoint' => SelfSite::endpoint(),
            ],
            // The pasted Fancy Pixel, as mount options for the client, which
            // mounts it only under `analytics` consent (ShowcaseAnalytics.tsx).
            'selfPixel' => fn () => SelfSite::pixel(),
            // This page's Laravel route, for the analytics collector's v2
            // `route` field (fancy-heuristics-js 0.4): reports group by the
            // pattern, so /packages/a and /packages/b are one page.
            'analyticsRoute' => fn (): array => $this->analyticsRoute($request),
            // The head SeoServiceProvider resolved for this page, for the client
            // <ServerSeo> to replay after hydration and on SPA navigation. Pages
            // used to pass their own title and description to <Seo>, and the
            // browser then showed a different head than the one the server sent.
            'seo' => function () use ($request): array {
                $seo = FancySeo::forRequest($request);

                return [
                    'title' => $seo->title,
                    'description' => $seo->description,
                    'canonical' => $seo->canonical,
                    'image' => $seo->image,
                    'type' => $seo->type,
                    // The robots value itself, not a derived flag: the invite page
                    // serves indexable meta to card scrapers, and a `noindex` key
                    // in the page payload would read as the directive it is not.
                    'robots' => $seo->robots,
                ];
            },
            // The Features dropdown, the mobile flyout's Features section and the
            // footer column all read this — App\Support\FeatureSites is the one
            // list, so the nav cannot drift from the pages it links to.
            'features' => fn (): array => FeatureSites::nav(),
            // The package advisor's nav entry, or null while config('advisor.enabled')
            // is off, so no page links to a route that answers 404.
            'advisor' => fn (): ?array => config('advisor.enabled') === true
                ? ['name' => 'Package advisor', 'href' => route('advisor.index', absolute: false)]
                : null,
        ];
    }

    /**
     * The matched route's name and URI pattern, e.g. `docs.show` and
     * `/docs/{slug}`. Either is null when there is none (an unnamed route, or
     * a fallback).
     *
     * @return array{name: ?string, pattern: ?string}
     */
    private function analyticsRoute(Request $request): array
    {
        $route = $request->route();
        if ($route === null) {
            return ['name' => null, 'pattern' => null];
        }

        return [
            'name' => $route->getName(),
            'pattern' => '/'.ltrim($route->uri(), '/'),
        ];
    }
}
