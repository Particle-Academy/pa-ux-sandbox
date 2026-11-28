<?php

use App\Http\Controllers\ActiveUsersController;
use App\Http\Controllers\Admin\AdminCurriculumController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminFeaturesController;
use App\Http\Controllers\Admin\AdminGamificationController;
use App\Http\Controllers\Admin\AdminHeuristicsController;
use App\Http\Controllers\Admin\AdminMcpController;
use App\Http\Controllers\Admin\AdminMlmController;
use App\Http\Controllers\Admin\AdminPlansController;
use App\Http\Controllers\Admin\AdminProductsController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminShopController;
use App\Http\Controllers\Admin\AdminSitesController;
use App\Http\Controllers\Admin\AdminUsersController;
use App\Http\Controllers\Admin\AdminWellKnownFilesController;
use App\Http\Controllers\AdvisorController;
use App\Http\Controllers\AgentRelayController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Api\XpController;
use App\Http\Controllers\Auth\GitHubLoginController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DarkSlideExportController;
use App\Http\Controllers\DevLoginController;
use App\Http\Controllers\EasterEggController;
use App\Http\Controllers\HolySheetExportController;
use App\Http\Controllers\LastWordExportController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\OgImageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RadioAudioController;
use App\Http\Controllers\ServiceWorkerController;
use App\Http\Controllers\Showcase\AgentKeyController;
use App\Http\Controllers\Showcase\ConnectorRegistryController;
use App\Http\Controllers\Showcase\DocsController;
use App\Http\Controllers\Showcase\DocumentsDemoController;
use App\Http\Controllers\Showcase\DreamingController;
use App\Http\Controllers\Showcase\FancifiedBadgeController;
use App\Http\Controllers\Showcase\FancyTuiController;
use App\Http\Controllers\Showcase\FeatureSiteController;
use App\Http\Controllers\Showcase\GalleryController;
use App\Http\Controllers\Showcase\HomeController;
use App\Http\Controllers\Showcase\InspirationController;
use App\Http\Controllers\Showcase\LeaderboardController;
use App\Http\Controllers\Showcase\NodeRegistryController;
use App\Http\Controllers\Showcase\PackagesController;
use App\Http\Controllers\Showcase\ProfileController;
use App\Http\Controllers\Showcase\ReferralController;
use App\Http\Controllers\Showcase\RegistryController;
use App\Http\Controllers\Showcase\SchemaController;
use App\Http\Controllers\Showcase\ShopController;
use App\Http\Controllers\Showcase\ShowcaseSubmissionController;
use App\Http\Controllers\Showcase\StarterKitController;
use App\Http\Controllers\Showcase\StarterKitDownloadController;
use App\Http\Controllers\Showcase\TemplateBuilderPreviewController;
use App\Http\Controllers\Showcase\VoteController;
use App\Http\Controllers\Showcase\WhatsNewController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\UseCaseController;
use App\Http\Controllers\Webhooks\GitHubWebhookController;
use App\Http\Controllers\WhiteboardAgentController;
use App\Http\Middleware\GuardAdvisorChat;
use App\Http\Middleware\RecordMcpUsage;
use App\Http\Middleware\StreamSafeHeaders;
use App\Http\Middleware\TrackPackageBrowsing;
use App\Mcp\Servers\FancyUiRegistry;
use App\Models\ShowcaseSubmission;
use App\Support\FeatureSites;
use App\Support\Radio\RadioTracks;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Mcp\Facades\Mcp;

// SEO / discovery + well-known endpoints (robots.txt, sitemap.xml, llms.txt,
// llms-full.txt, .well-known/security.txt, humans.txt) are auto-registered by
// particle-academy/fancy-seo; their content comes from config/fancy-seo.php +
// App\Providers\SeoServiceProvider (sitemap + llms providers).

// Dynamic Open Graph / social-card images (branded 1200×630 PNGs, GD-drawn +
// cached). Referenced by the per-route og:image in SeoServiceProvider.
Route::get('/og/default.png', [OgImageController::class, 'default'])->name('og.default');
Route::get('/og/packages/{package}.png', [OgImageController::class, 'package'])
    ->where('package', '[a-z0-9\-]+')
    ->name('og.package');
Route::get('/og/join/{username}.png', [OgImageController::class, 'join'])
    ->where('username', '[A-Za-z0-9\-]+')
    ->name('og.join');
// Every other page's own card, keyed the way App\Support\Seo\PageSeo keys it.
// The key may hold one slash (`fieldwork/swiss`, `react-fancy/button`, `0.4/theming`).
Route::get('/og/{kind}/{key}.png', [OgImageController::class, 'page'])
    ->where('kind', 'pages|families|features|docs|docs-archive|components|use-cases|starter-kits|inspiration|learn')
    ->where('key', '[A-Za-z0-9._\-]+(/[A-Za-z0-9._\-]+)?')
    ->name('og.page');

// Authentication routes. GitHub is the ONLY way to sign in or register
// (owner ruling): /login renders a page with one GitHub button, and there is no
// password login, sign-up, or password reset. The explicit 404 on POST /login
// exists so a password submission reads as "nothing here", not as a 405 that
// advertises a route. tests/Feature/Auth/GitHubOnlyAuthTest.php guards this.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', fn () => abort(404));

    // Local-only one-click dev login. The route is not even registered in
    // production, and DevLoginController aborts unless the server is `local`
    // (see App\Support\DevAccounts::enabled()). Belt and suspenders — neither
    // gate is reachable from the frontend.
    if (! app()->isProduction()) {
        Route::post('/dev-login', DevLoginController::class)->name('dev-login');
    }
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // XP analytics endpoints — JS demos + bridge hosts post here to credit
    // the signed-in user. Throttled inside XpAwarder so reload-farm and
    // agentic loops can't inflate scores.
    Route::post('/api/xp/demo', [XpController::class, 'demo'])
        ->middleware('throttle:60,1')
        ->name('xp.demo');
    Route::post('/api/xp/bridge', [XpController::class, 'bridge'])
        ->middleware('throttle:120,1')
        ->name('xp.bridge');

    // Player profile + gamification opt-out.
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::post('/profile/opt-out', [ProfileController::class, 'toggleOptOut'])->name('profile.opt-out');

    // Refer-a-friend — the gamified downline dashboard + share kit (fancy-mlm + fancy-mlm-ui).
    Route::get('/referrals', [ReferralController::class, 'show'])->name('referrals');
    // Username settings power the /join/{username} referral link.
    Route::post('/profile/username', [ProfileController::class, 'updateUsername'])
        ->name('profile.username');

    // Pro Analytics Suite — Pro-gated dashboard over the live Fancy Heuristics
    // feed. Auth required; the controller's FMS `analytics-suite` check splits
    // Pro users (real dashboard) from everyone else (upsell panel).
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    // Hidden Easter-egg story endings → unlock the secret achievements.
    Route::post('/api/easter-eggs/ending', [EasterEggController::class, 'ending'])
        ->middleware('throttle:60,1')
        ->name('easter-egg.ending');
});

// Public referral entry — a member's shareable /join/{username} link. Renders
// a real invite landing page (personalized OG meta + card, so shares get a
// rich preview) and stores a 30-day attribution cookie; the sponsor attaches
// when the referred visitor's member row is first created
// (MlmProgram::memberForUser). Unknown usernames redirect home silently (no
// user enumeration).
Route::get('/join/{username}', [ReferralController::class, 'join'])
    ->where('username', '[A-Za-z0-9\-]+')
    ->name('referrals.join');

// xlsx export endpoint for the fancy-sheets demo. The controller is owned
// by the sandbox app — Holy Sheet ships only the writer + facade. Apps
// build their own routes (see app/Http/Controllers/HolySheetExportController).
Route::post('/holy-sheet/export', HolySheetExportController::class)
    ->withoutMiddleware([PreventRequestForgery::class])
    ->name('holy-sheet.export');

// pptx export endpoint for the fancy-slides demo. Same shape as
// holy-sheet/export — sandbox owns the controller; dark-slide ships
// only the writer + facade.
Route::post('/dark-slide/export', DarkSlideExportController::class)
    ->withoutMiddleware([PreventRequestForgery::class])
    ->name('dark-slide.export');

// docx export endpoint. The third of three, and the one that was missing:
// last-word was listed in the registry, in a package family and in a use case
// while being wired to no surface at all, so every route into it dead-ended.
//
// Calls `LastWord\Agent` directly rather than a facade, because unlike its two
// siblings last-word ships no Laravel integration. See the controller.
Route::post('/last-word/export', LastWordExportController::class)
    ->withoutMiddleware([PreventRequestForgery::class])
    ->name('last-word.export');

// GitHub issues webhook → bug-hunter-xp. HMAC-verified in the controller;
// CSRF-exempt (see bootstrap/app.php). No auth — GitHub posts server-to-server.
Route::post('/webhooks/github', GitHubWebhookController::class)
    ->name('webhooks.github');

// ─── Live "active users" feed ──────────────────────────────────────────
// REST seed the frontend hydrates with before subscribing to the public
// `active-users` Echo channel.
Route::get('/active-users', [ActiveUsersController::class, 'index'])->name('active-users.index');

// ─── Service-worker tombstone ──────────────────────────────────────────
// The site-wide PWA was removed (the SW served its offline page to online users
// and risked intercepting dynamic / SSR content). /sw.js now ALWAYS serves a
// self-unregistering tombstone so any SW from a prior deploy tears itself down
// on its next update check. Invokable controller — NOT a closure — so
// route:cache stays intact. The contained PWA demo lives at /packages/fancy-pwa.
Route::get('/sw.js', ServiceWorkerController::class)->name('sw');

// ─── Fancy Dev Kit Showcase ─────────────────────────────────────────────────
Route::get('/', HomeController::class)->name('home');

// CMS demo: the WHOLE Home page rendered from a seeded fancy-cms document
// (read-only, inline EditMode). Fed the same payload as the live Home route so
// it re-authors the exact same page. The sandbox IS the CMS demo — see
// resources/js/cms/.
Route::get('/cms/home', fn (HomeController $home) => Inertia::render('CmsHome', $home->props()))->name('cms.home');

Route::middleware(TrackPackageBrowsing::class)->group(function () {
    Route::get('/packages', [PackagesController::class, 'index'])->name('packages.index');
    // Families live on their OWN path so a family slug can never collide with a
    // member's package slug (fancy-3d, fancy-flow, … are both). Must be
    // declared before /packages/{package}/{component}, which is also 3 segments.
    Route::get('/packages/family/{family}', [PackagesController::class, 'family'])->name('packages.family');
    Route::get('/packages/{package}', [PackagesController::class, 'show'])->name('packages.show');
    Route::get('/packages/{package}/{component}', [PackagesController::class, 'component'])->name('packages.component');
});

// "I have this problem" -> "here is how the suite solves it". The package list
// only helps a reader who already knows the vocabulary; this is the entry point
// for one who does not.
Route::get('/use-cases', [UseCaseController::class, 'index'])->name('use-cases.index');
Route::get('/use-cases/{slug}', [UseCaseController::class, 'show'])
    ->where('slug', '[a-z0-9\-]+')
    ->name('use-cases.show');

Route::get('/starter-kits', [StarterKitController::class, 'index'])->name('starter-kits.index');
Route::get('/starter-kits/{slug}', [StarterKitController::class, 'show'])->name('starter-kits.show');
// The CMS-authored twin of the page above. Declared BEFORE nothing in
// particular — {slug} would not swallow it either way — but kept adjacent so
// the two stay obviously paired.
Route::get('/starter-kits/{slug}/cms', [StarterKitController::class, 'cmsShow'])->name('starter-kits.cms');
Route::get('/starter-kits/{slug}/download.zip', StarterKitDownloadController::class)
    ->where('slug', '[a-z0-9\-]+')
    ->name('starter-kits.download');

// ─── Inspiration Gallery ───────────────────────────────────────────────
// Fictional businesses, each designed 20 ways: "fieldwork" (FIELDWORK, a
// studio portfolio, common → experimental) and "mom-n-pops" (a Milwaukee
// food truck, one cuisine per style, storefront → data surface). The index
// lands on every collection; each style gets its own bespoke page. Legacy
// pre-collection URLs (/inspiration/{style}) 301 to their collection via
// InspirationController::collection().
Route::get('/inspiration', [InspirationController::class, 'index'])->name('inspiration.index');
Route::get('/inspiration/{collection}', [InspirationController::class, 'collection'])
    ->where('collection', '[a-z0-9\-]+')
    ->name('inspiration.collection');
Route::get('/inspiration/{collection}/{style}', [InspirationController::class, 'show'])
    ->where('collection', '[a-z0-9\-]+')
    ->where('style', '[a-z0-9\-]+')
    ->name('inspiration.show');

// Inspiration Gallery "grab" blueprints — agent-readable design recipes (read-only
// inspiration to re-implement + mix-and-match, NOT vendored source). Parallels /r/.
// /gallery/index.json — every collection + every style card.
// /gallery/{collection}/{style}.json — one style's full grab-blueprint
//   ({style} "index" returns the collection's own index).
// /gallery/{style}.json — legacy pre-collection lookup (ids stay unique).
Route::get('/gallery/index.json', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('/gallery/{collection}/{style}', [GalleryController::class, 'show'])
    ->where('collection', '[a-z0-9\-]+')
    ->where('style', '[a-z0-9\-\.]+')
    ->name('gallery.show');
Route::get('/gallery/{style}', [GalleryController::class, 'legacy'])
    ->where('style', '[a-z0-9\-\.]+')
    ->name('gallery.legacy');

Route::get('/dreaming', [DreamingController::class, 'index'])->name('dreaming.index');
Route::get('/dreaming/archived', [DreamingController::class, 'archived'])->name('dreaming.archived');

Route::get('/leaderboard', LeaderboardController::class)->name('leaderboard');
// JSON feed the Leaderboard page refetches via fancy-query on scope toggle.
Route::get('/api/leaderboard/contributors', [LeaderboardController::class, 'contributors'])->name('leaderboard.contributors');

// Agent Playground — anonymous, ephemeral MCP session where a visitor's own
// external agent generates Fancy Dev Kit screens + data and drives the full kit
// over MCP. No auth, no DB writes; the page owns an in-browser MicroMcpServer.
Route::get('/agent-playground', fn () => Inertia::render('AgentPlayground'))->name('agent-playground');

// ─── Features ──────────────────────────────────────────────────────────
// The platforms in the kit, each with its own micro-site. One list:
// App\Support\FeatureSites (nav, index, pages and SEO all read it). An unknown
// slug never matches, so it 404s. Plan: .ai/plans/features-microsites.md.
Route::get('/features', [FeatureSiteController::class, 'index'])->name('features.index');
Route::get('/features/{slug}', [FeatureSiteController::class, 'show'])
    ->whereIn('slug', FeatureSites::slugs())
    ->name('features.show');
// The solar system as a fancy-graph cosmos, under the 3D Feature (and the AI
// Feature's knowledge-graph example). Linked from the nav's Features menu.
Route::get('/features/3d/solar-system', [FeatureSiteController::class, 'solarSystem'])->name('features.3d.solar-system');
// One connector's setup wizard, linked from each "Set up" on /features/connectors.
// The connector must be in the served index (ConnectorCatalogue); others 404.
Route::get('/features/connectors/{service}/setup', [FeatureSiteController::class, 'connectorSetup'])
    ->where('service', '[a-z0-9]+(-[a-z0-9]+)*')
    ->name('features.connectors.setup');
// The showcase radio's own tracks (the drawer under the header). Served with
// HTTP Range support so the player can seek; the files sit outside the web root.
Route::get('/radio/{track}.mp3', RadioAudioController::class)
    ->whereIn('track', RadioTracks::slugs())
    ->name('radio.track');
// The live captcha demo on /features/security (it moved from Compliance on
// 2026-11-13). fancy-captcha's middleware is the whole check: a refused submit
// comes back with a `captcha` error, a passed one simply redirects back.
// Nothing posted is read or stored.
Route::post('/features/security/captcha', fn () => back())
    ->middleware(['throttle:20,1', 'captcha:feature-demo'])
    ->name('features.security.captcha');
// The live demos on /features/documents that need PHP: the quote (priced by
// fancy-formula, filled by fancy-template, written by fine-print, last-word
// and holy-sheet) and fancy-qr's server QR. GET, nothing stored, throttled.
// The template builder's exact preview (fancy-template-ui): render + write the
// posted template, keep the PDF for ten minutes under the visitor's session.
// Its page images are fine-print's PageImages route (AppServiceProvider).
Route::post('/packages/fancy-template-ui/preview', [TemplateBuilderPreviewController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('packages.fancy-template-ui.preview');
Route::get('/features/documents/quote', [DocumentsDemoController::class, 'quote'])
    ->middleware('throttle:60,1')
    ->name('features.documents.quote');
Route::get('/features/documents/quote.{format}', [DocumentsDemoController::class, 'file'])
    ->whereIn('format', ['pdf', 'docx', 'xlsx'])
    ->middleware('throttle:30,1')
    ->name('features.documents.quote.file');
Route::get('/features/documents/qr.{format}', [DocumentsDemoController::class, 'qr'])
    ->whereIn('format', ['svg', 'png'])
    ->middleware('throttle:60,1')
    ->name('features.documents.qr');
// The old top-level pages moved under Features. 301 with the query string, so
// links and search ranking carry over. Only the PAGES moved: the TUI session
// API below stays at /fancy-tui/session.
Route::get('/flow', [FeatureSiteController::class, 'legacy'])->defaults('feature', 'flow')->name('flow.legacy');
Route::get('/fancy-tui', [FeatureSiteController::class, 'legacy'])->defaults('feature', 'tui')->name('fancy-tui.legacy');

// /pw — a standalone password generator. Shell-less by design: no site header,
// no nav, no footer, and the only Fancy branding is the Pixel badge the root
// Blade view already injects on every page. Entirely client-side — this handler
// passes no props and does no work, because the generator never talks to it.
Route::get('/pw', fn () => Inertia::render('Pw'))->name('pw');

// The whole TUI is one live session: start/feed/end a persistent Ink app, and
// long-poll its frames. `session` carries a keystroke per request (generous
// human-typing ceiling); the stream is one held-open request per viewer. The
// service caps concurrent sessions and holds each poll ~2s.
Route::post('/fancy-tui/session', [FancyTuiController::class, 'session'])
    ->middleware('throttle:240,1')
    ->name('fancy-tui.session');
Route::get('/fancy-tui/session/stream', [FancyTuiController::class, 'sessionStream'])
    ->middleware(['throttle:600,1', StreamSafeHeaders::class])
    ->name('fancy-tui.session.stream');

Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::post('/shop/{item:slug}/purchase', [ShopController::class, 'purchase'])
    ->middleware('auth')
    ->name('shop.purchase');

// ─── Public registry (shadcn-compatible) ──────────────────────────────
// /r/index.json — list of all installable components.
// /r/{slug}.json — full source bundle for one component.
Route::get('/r/index.json', [RegistryController::class, 'index'])->name('registry.index');

// Node marketplace — third-party fancy-flow node packages. Registered BEFORE
// /r/{slug} so `nodes` is not swallowed by the component route's pattern.
// Core builtins are absent on purpose: they ship with fancy-flow and are not
// installable.
Route::get('/r/nodes/index.json', [NodeRegistryController::class, 'index'])->name('registry.nodes.index');
Route::get('/r/connectors/index.json', [ConnectorRegistryController::class, 'index'])->name('registry.connectors.index');
Route::get('/r/nodes/{slug}', [NodeRegistryController::class, 'show'])
    ->where('slug', '[a-z0-9_\-\.]+')
    ->name('registry.nodes.show');

Route::get('/r/{slug}', [RegistryController::class, 'show'])
    ->where('slug', '[a-z0-9\-\.]+')
    ->name('registry.show');

// JSON Schemas for the documents above, at the `$schema` URLs they declare.
// Served from resources/schema/ and validated against the live responses.
Route::get('/schema/{name}', [SchemaController::class, 'show'])
    ->where('name', '[a-z0-9\-]+\.json')
    ->name('schema.show');

// ─── Install-MCP server ──────────────────────────────────────────────
// Hosted MCP endpoint so any MCP-capable IDE (Claude Code, Cursor, VS Code,
// Codex) can browse, search, and install Fancy Dev Kit components conversationally.
// Tools: list_components, search_components, get_component, install_instructions.
// Usage is recorded for /admin/mcp after the response is sent; see
// App\Http\Middleware\RecordMcpUsage and config/mcp-stats.php.
// StreamSafeHeaders: a tool may answer as text/event-stream, which Cloudflare
// and nginx must pass through unbuffered.
Mcp::web('/mcp', FancyUiRegistry::class)->middleware([RecordMcpUsage::class, StreamSafeHeaders::class]);

// ─── Fancy Dev Kit Curriculum ─────────────────────────────────────────────
// The kit teaching itself, on laravel-courses + @particle-academy/classroom —
// both installed from real registries, like any external consumer. The
// catalogue is public; enrolling and earning a certificate need an account,
// because laravel-courses resolves the learner from the authenticated user.
Route::get('/learn', [LearnController::class, 'index'])->name('learn.index');
Route::get('/learn/{slug}', [LearnController::class, 'course'])
    ->where('slug', '[a-z0-9\-]+')
    ->name('learn.course');

// Learner actions. These are session-authenticated `web` routes rather than the
// package's own `api/courses/*` ones: that group carries no session in Laravel
// 11+, and laravel-courses correctly refuses to take a learner id from the
// request body. They delegate to the package's services, which is the layer
// those are built for.
Route::middleware('auth')->group(function (): void {
    Route::post('/learn/enroll', [LearnController::class, 'enroll'])->name('learn.enroll');
    Route::post('/learn/lessons/{lesson}/complete', [LearnController::class, 'completeLesson'])
        ->name('learn.lesson.complete');
    Route::post('/learn/tests/{test}/attempts', [LearnController::class, 'startAttempt'])
        ->name('learn.attempt.start');
    Route::post('/learn/attempts/{attempt}/submit', [LearnController::class, 'submitAttempt'])
        ->name('learn.attempt.submit');
});

// ─── What's new (fancy-whats-new, dogfooded) ─────────────────────────
// The groups newer than ?since= (package releases + curated feature notices),
// read from committed files. Public: guests keep their cursor in localStorage.
Route::get('/whats-new', [WhatsNewController::class, 'index'])->name('whats-new');

// A signed-in person's last-seen cursor, for fancy-inertia's createHttpStorage.
Route::middleware('auth')->group(function (): void {
    Route::get('/me/seen-notices', [WhatsNewController::class, 'seen'])->name('whats-new.seen');
    Route::put('/me/seen-notices', [WhatsNewController::class, 'updateSeen'])->name('whats-new.seen.update');
});

// ─── Docs hub ────────────────────────────────────────────────────────
Route::get('/docs', [DocsController::class, 'show'])->name('docs.index');

// Frozen snapshots of older kit lines. Declared BEFORE /docs/{slug} for
// clarity, though the two cannot collide: a version contains a dot and the
// slug pattern does not allow one.
Route::get('/docs/{version}/{slug?}', [DocsController::class, 'showVersioned'])
    ->where('version', '\d+\.\d+')
    ->where('slug', '[a-z0-9\-]+')
    ->name('docs.versioned');

Route::get('/docs/{slug}', [DocsController::class, 'show'])
    ->where('slug', '[a-z0-9\-]+')
    ->name('docs.show');

// Public, embeddable "Fancified" badge for repo READMEs. OUTSIDE the auth
// group so GitHub's README renderer (and the verifier) can hot-link it.
Route::get('/badge/fancified.svg', FancifiedBadgeController::class)->name('showcase.badge.fancified');

Route::get('/showcase', [ShowcaseSubmissionController::class, 'index'])->name('showcase.showcase.index');
Route::middleware('auth')->group(function () {
    Route::get('/showcase/mine', [ShowcaseSubmissionController::class, 'mine'])->name('showcase.showcase.mine');
    Route::get('/showcase/submit', [ShowcaseSubmissionController::class, 'create'])->name('showcase.showcase.create');
    Route::post('/showcase/submit', [ShowcaseSubmissionController::class, 'store'])->name('showcase.showcase.store');
    Route::get('/showcase/submit/{submission}/installed', [ShowcaseSubmissionController::class, 'installed'])->name('showcase.showcase.installed');
    Route::post('/showcase/submit/{submission}/rescan', [ShowcaseSubmissionController::class, 'rescan'])->name('showcase.showcase.rescan');
    Route::delete('/showcase/submit/{submission}', [ShowcaseSubmissionController::class, 'destroy'])->name('showcase.showcase.destroy');

    // Agent access keys — minted here, presented by an AI agent to the showcase
    // MCP tools (register / status / rescan) to act on the user's behalf.
    Route::post('/showcase/agent-keys', [AgentKeyController::class, 'store'])->name('showcase.agent-keys.store');
    Route::delete('/showcase/agent-keys/{agentKey}', [AgentKeyController::class, 'destroy'])->name('showcase.agent-keys.destroy');
});

// Vote endpoints (auth required for cast; tallies are public).
Route::get('/api/votes', [VoteController::class, 'tallies'])->name('votes.tallies');
Route::middleware('auth')->post('/api/votes', [VoteController::class, 'cast'])->name('votes.cast');

// GitHub auth.
Route::get('/auth/github', [GitHubLoginController::class, 'redirect'])->name('auth.github');
Route::get('/auth/github/callback', [GitHubLoginController::class, 'callback'])->name('auth.github.callback');
Route::post('/auth/logout', [GitHubLoginController::class, 'logout'])->name('auth.logout');

// The package advisor chat. Behind config('advisor.enabled'), off by default:
// GuardAdvisorChat answers 404 for all of it while the flag is off, and for a
// chat that is not the signed-in user's. Its chat API is fancy-chat-php's own
// routes under /fancy-chat, behind the same guard (AdvisorServiceProvider).
Route::middleware(GuardAdvisorChat::class)->group(function () {
    Route::get('/advisor', [AdvisorController::class, 'index'])->name('advisor.index');
    Route::get('/advisor/sign-in', [AdvisorController::class, 'signIn'])->name('advisor.sign-in');
    Route::middleware('auth')->group(function () {
        Route::post('/advisor/chats', [AdvisorController::class, 'store'])->name('advisor.chats.store');
        Route::get('/advisor/{thread}', [AdvisorController::class, 'show'])->where('thread', 'adv_[a-z0-9]{26}')->name('advisor.show');
    });
});

// ─── laravel-catalog package demo storefront (preserved at /catalog-demo) ──
Route::get('/catalog-demo', [ProductController::class, 'index'])->name('catalog-demo.home');
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');

// Go Pro. The pricing page is PUBLIC — it's the pitch, and bouncing a curious
// visitor to a login form to read it is how you lose them. Only checkout and the
// post-checkout returns need an owner to attach a subscription to.
Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
Route::middleware(['auth'])->group(function () {
    Route::post('/subscriptions/create/{price}', [SubscriptionController::class, 'create'])->name('subscriptions.create');
    Route::get('/subscriptions/success', [SubscriptionController::class, 'success'])->name('subscriptions.success');
    Route::get('/subscriptions/cancel', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
});

// Custom Admin routes using facades
Route::prefix('admin')->name('admin.')->middleware(['web', 'auth', 'can:admin'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Custom Plans Management (recurring products using Catalog facade)
    Route::resource('plans', AdminPlansController::class);
    Route::post('plans/{plan}/sync', [AdminPlansController::class, 'sync'])->name('plans.sync');

    // Custom Products Management (using Catalog facade)
    Route::resource('products', AdminProductsController::class);
    Route::post('products/{product}/sync', [AdminProductsController::class, 'sync'])->name('products.sync');
    Route::post('products/sync-all', [AdminProductsController::class, 'syncAll'])->name('products.sync-all');

    // Features Management (using FMS facade)
    Route::get('features', [AdminFeaturesController::class, 'index'])->name('features.index');
    Route::post('features/test', [AdminFeaturesController::class, 'test'])->name('features.test');

    // Referral program config (fancy-mlm compensation plan + downline shape)
    Route::get('mlm', [AdminMlmController::class, 'index'])->name('mlm.index');
    Route::put('mlm', [AdminMlmController::class, 'update'])->name('mlm.update');

    // Referral network member management (create / re-organize / splice-delete / demo purge)
    Route::post('mlm/members', [AdminMlmController::class, 'storeMember'])->name('mlm.members.store');
    Route::post('mlm/members/purge-demo', [AdminMlmController::class, 'purgeDemoMembers'])->name('mlm.members.purge-demo');
    Route::put('mlm/members/{member}', [AdminMlmController::class, 'updateMember'])->name('mlm.members.update');
    Route::delete('mlm/members/{member}', [AdminMlmController::class, 'destroyMember'])->name('mlm.members.destroy');

    // Coin Shop Management
    Route::resource('shop', AdminShopController::class)->except(['show']);
    Route::post('shop/{shop}/toggle', [AdminShopController::class, 'toggle'])->name('shop.toggle');

    // User Management + manual grants
    Route::get('users', [AdminUsersController::class, 'index'])->name('users.index');
    Route::get('users/{user}', [AdminUsersController::class, 'show'])->name('users.show');
    Route::post('users/{user}/grant-xp', [AdminUsersController::class, 'grantXp'])->name('users.grant-xp');
    Route::post('users/{user}/grant-coins', [AdminUsersController::class, 'grantCoins'])->name('users.grant-coins');
    Route::post('users/{user}/grant-achievement', [AdminUsersController::class, 'grantAchievement'])->name('users.grant-achievement');
    Route::post('users/{user}/grant-prize', [AdminUsersController::class, 'grantPrize'])->name('users.grant-prize');
    Route::post('users/{user}/toggle-opt-out', [AdminUsersController::class, 'toggleOptOut'])->name('users.toggle-opt-out');
    Route::post('users/{user}/toggle-admin', [AdminUsersController::class, 'toggleAdmin'])->name('users.toggle-admin');
    Route::post('users/{user}/toggle-pro', [AdminUsersController::class, 'togglePro'])->name('users.toggle-pro');
    Route::post('users/{user}/toggle-suspend', [AdminUsersController::class, 'toggleSuspend'])->name('users.toggle-suspend');

    // Gamification taxonomy (achievements + prizes)
    Route::get('gamification', [AdminGamificationController::class, 'index'])->name('gamification.index');
    Route::get('gamification/achievements/create', [AdminGamificationController::class, 'editAchievement'])->name('gamification.achievements.create');
    Route::post('gamification/achievements', [AdminGamificationController::class, 'saveAchievement'])->name('gamification.achievements.store');
    Route::get('gamification/achievements/{achievement}/edit', [AdminGamificationController::class, 'editAchievement'])->name('gamification.achievements.edit');
    Route::put('gamification/achievements/{achievement}', [AdminGamificationController::class, 'saveAchievement'])->name('gamification.achievements.update');
    Route::post('gamification/achievements/{achievement}/toggle', [AdminGamificationController::class, 'toggleAchievement'])->name('gamification.achievements.toggle');
    Route::get('gamification/prizes/create', [AdminGamificationController::class, 'editPrize'])->name('gamification.prizes.create');
    Route::post('gamification/prizes', [AdminGamificationController::class, 'savePrize'])->name('gamification.prizes.store');
    Route::get('gamification/prizes/{prize}/edit', [AdminGamificationController::class, 'editPrize'])->name('gamification.prizes.edit');
    Route::put('gamification/prizes/{prize}', [AdminGamificationController::class, 'savePrize'])->name('gamification.prizes.update');
    Route::post('gamification/prizes/{prize}/toggle', [AdminGamificationController::class, 'togglePrize'])->name('gamification.prizes.toggle');

    // Unified Sites admin — a showcase submission IS an analytics site, so
    // moderation + analytics + the owner's Pro tier live on one surface.
    Route::get('sites', [AdminSitesController::class, 'index'])->name('sites.index');
    Route::get('sites/{submission}', [AdminSitesController::class, 'show'])->name('sites.show');
    Route::post('sites/bulk', [AdminSitesController::class, 'bulk'])->name('sites.bulk');
    Route::post('sites/{submission}/verify', [AdminSitesController::class, 'verify'])->name('sites.verify');
    Route::post('sites/{submission}/reject', [AdminSitesController::class, 'reject'])->name('sites.reject');
    Route::post('sites/{submission}/rescan', [AdminSitesController::class, 'rescan'])->name('sites.rescan');
    Route::post('sites/{submission}/recapture', [AdminSitesController::class, 'recapture'])->name('sites.recapture');
    Route::post('sites/{submission}/feature', [AdminSitesController::class, 'feature'])->name('sites.feature');
    Route::post('sites/{submission}/unfeature', [AdminSitesController::class, 'unfeature'])->name('sites.unfeature');
    Route::post('sites/{submission}/suspend', [AdminSitesController::class, 'suspend'])->name('sites.suspend');
    Route::post('sites/{submission}/unsuspend', [AdminSitesController::class, 'unsuspend'])->name('sites.unsuspend');
    Route::post('sites/{submission}/nsfw-confirm', [AdminSitesController::class, 'confirmNsfw'])->name('sites.nsfw-confirm');
    Route::post('sites/{submission}/nsfw-clear', [AdminSitesController::class, 'clearNsfw'])->name('sites.nsfw-clear');
    Route::post('sites/{submission}/category', [AdminSitesController::class, 'setCategory'])->name('sites.category');
    Route::post('sites/{submission}/toggle-pro', [AdminSitesController::class, 'toggleOwnerPro'])->name('sites.toggle-pro');
    Route::post('sites/{submission}/verify-pixel', [AdminSitesController::class, 'verifyPixel'])->name('sites.verify-pixel');

    // Legacy routes → unified Sites admin. Old per-site heuristics drilldown
    // (incl. the non-submission dogfood site) stays available for deep links.
    Route::get('submissions', fn () => redirect()->route('admin.sites.index'))->name('submissions.index');
    Route::get('submissions/{submission}', fn (ShowcaseSubmission $submission) => redirect()->route('admin.sites.show', $submission))->name('submissions.show');
    Route::get('heuristics', fn () => redirect()->route('admin.sites.index'))->name('heuristics.index');
    Route::get('heuristics/{site:site_key}', [AdminHeuristicsController::class, 'show'])->name('heuristics.show');
    Route::post('heuristics/{site:site_key}/verify', [AdminHeuristicsController::class, 'verify'])->name('heuristics.verify');

    // Learning — the operator view of the curriculum: enrolment, progress,
    // attempts, certificates. Read-only; lessons are authored in
    // FancyCurriculumContent and reconciled by `fancy:build-curriculum`.
    Route::get('curriculum', [AdminCurriculumController::class, 'index'])->name('curriculum.index');

    // MCP usage analytics — how agents use the hosted fancy-ui server at /mcp.
    // Every page takes ?days=7|30 or ?from=&to= and carries it into its links.
    Route::get('mcp', [AdminMcpController::class, 'index'])->name('mcp.index');
    Route::get('mcp/tools/{tool}', [AdminMcpController::class, 'tool'])->where('tool', '[^/]+')->name('mcp.tools.show');
    Route::get('mcp/clients/{client}', [AdminMcpController::class, 'client'])->where('client', '.+')->name('mcp.clients.show');
    Route::get('mcp/sessions/{session}', [AdminMcpController::class, 'session'])->where('session', '[^/]+')->name('mcp.sessions.show');
    Route::get('mcp/errors', [AdminMcpController::class, 'errors'])->name('mcp.errors.index');
    Route::get('mcp/errors/calls', [AdminMcpController::class, 'errorCalls'])->name('mcp.errors.calls');
    Route::get('mcp/search-demand', [AdminMcpController::class, 'searchDemand'])->name('mcp.search-demand');
    // Live: raw rows only, polled by the page; the feed is bounded by a row cap + id cursor.
    Route::get('mcp/live', [AdminMcpController::class, 'live'])->name('mcp.live');
    Route::get('mcp/live/feed', [AdminMcpController::class, 'liveFeed'])->name('mcp.live.feed');
    Route::get('mcp/countries/{country}', [AdminMcpController::class, 'country'])->where('country', '[A-Za-z][A-Za-z0-9]')->name('mcp.countries.show');

    // App settings — admin-editable config (e.g. the tracker/pixel snippet).
    Route::get('settings', [AdminSettingsController::class, 'index'])->name('settings.index');
    Route::post('settings', [AdminSettingsController::class, 'update'])->name('settings.update');

    // Well-known files editor (robots.txt / security.txt / humans.txt / …),
    // served by fancy-x-files from the saved model.
    Route::get('well-known-files', [AdminWellKnownFilesController::class, 'index'])->name('well-known-files.index');
    Route::post('well-known-files', [AdminWellKnownFilesController::class, 'update'])->name('well-known-files.update');
    Route::post('well-known-files/reset', [AdminWellKnownFilesController::class, 'reset'])->name('well-known-files.reset');
});

// React demos (SPA catch-all)

// Shared whiteboard agent — proxies Anthropic messages so the browser
// can drive an MCP-style tool-use loop against the local board state.
Route::post('/whiteboard-agent/turn', WhiteboardAgentController::class)
    ->middleware('throttle:20,1')
    ->name('whiteboard-agent.turn');

// Agent relay — token-gated SSE + POST broker that lets external MCP clients
// reach a browser-side MicroMcpServer. Generic (co-browse / whiteboard / flow /
// …). See app/Http/Controllers/AgentRelayController.php for the wire model.
// `/whiteboard-share/*` is kept as a back-compat alias (the relay keys state by
// session id, not path, so old + new clients interoperate on the same session).
foreach (['agent-relay', 'whiteboard-share'] as $relayPrefix) {
    Route::post("/{$relayPrefix}/register", [AgentRelayController::class, 'register']);
    Route::post("/{$relayPrefix}/{session}/unregister", [AgentRelayController::class, 'unregister']);
    Route::post("/{$relayPrefix}/{session}/inbox", [AgentRelayController::class, 'inbox']);
    Route::post("/{$relayPrefix}/{session}/outbox", [AgentRelayController::class, 'outbox']);
    Route::get("/{$relayPrefix}/{session}/events", [AgentRelayController::class, 'events'])
        ->middleware(StreamSafeHeaders::class);
    // CDN/Cloudflare-safe receive leg (bounded long-poll) — survives an HTTP/3
    // edge that resets SSE. Client: @particle-academy/fancy-cf-relay.
    Route::get("/{$relayPrefix}/{session}/poll", [AgentRelayController::class, 'poll'])
        ->middleware(StreamSafeHeaders::class);
}
