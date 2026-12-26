<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The Features: the parts of the kit that are whole platforms rather
 * than single components, each with its own micro-site at /features/{slug}.
 *
 * This is the ONE list. The nav dropdown reads it through the shared
 * `features` Inertia prop, the /features index reads it, each micro-site reads
 * its own entry, and the SEO single source ({@see Seo\PageSeo}) names the pages
 * from it. Owner ruling and plan: `.ai/plans/features-microsites.md`.
 *
 * What lives here is only what is true of a FEATURE: its name, a one-line
 * tagline, a Lucide icon name, its identity tokens and which packages it is
 * made of. Facts about a PACKAGE — its display name, install id, language,
 * tagline — are never typed here. Members are named by registry slug and
 * resolved through {@see PackageRegistry}, either directly or through a
 * {@see PackageFamily}, so a renamed or newly mirrored package reaches every
 * micro-site with no second edit. `FeatureSitesTest` fails if a member slug
 * stops resolving.
 *
 * Taglines must be checkable against the shipped packages: nothing that cannot
 * be installed is announced.
 */
final class FeatureSites
{
    /**
     * Display-font roles a Feature may pick. Mapped to the site's own font
     * stacks in resources/css/showcase/features.css; no new typefaces.
     */
    public const FONT_ROLES = ['sans', 'display', 'mono', 'serif'];

    /**
     * In nav order. `members` is ordered as the page lists them: a bare slug is
     * one registry package, and `family:<slug>` expands to every visible member
     * of that {@see PackageFamily}, so a mirror added to a family joins its
     * Feature with no edit here. `bridges` lists the agent-integrations bridges
     * a micro-site's "How it fits" names — empty where the Feature has no
     * Human+ surface of its own. `course` is the slug of the Feature's course
     * in the curriculum (FancyCurriculumContent), or null for a Feature that has
     * no course yet; the page links to it only while that course is published
     * and listed.
     *
     * `runtime` (optional) lists the agent runtime underneath a Feature's UI,
     * one row per capability; see {@see runtime()}.
     *
     * `whenPublished` (optional) names packages that belong to the Feature but
     * are still in {@see PackageRegistry::PLANNED}. Each one joins the members
     * by itself on the day it moves into the registry (when
     * {@see PackageRegistry::findAny()} resolves it), and not before: a planned
     * package is never advertised. `FeatureSitesTest` fails on a slug that is
     * neither planned nor resolvable, so a typo cannot hide here for good.
     *
     * @var array<string, array{course: ?string, name: string, tagline: string, icon: string, component: string, theme: array{accent: string, accentDark: string, surface: string, surfaceDark: string, font: string}, members: list<string>, whenPublished?: list<string>, subagents?: list<string>, runtime?: list<array{lead: string, core?: bool, with?: list<string>, withLabel?: string}>, bridges: list<array{name: string, import: string, tools: string}>}>
     */
    private const SITES = [
        // FIRST, because it is the suite's headline capability: humans and
        // agents sharing one UI and trading control through MCP bridges
        // (docs/human-plus-ux.md). `bridges` is every bridge subpath that
        // @particle-academy/agent-integrations 0.59.0 exports, with the tool
        // prefixes its v0.59.0 source registers. `HumanPlusFeatureTest` fails
        // when the installed package exports a bridge this list lacks.
        'human-plus' => [
            'course' => null,
            'name' => 'Human+',
            'tagline' => 'Humans and agents share one UI and trade control through MCP bridges, with presence, undo and proposals a person confirms.',
            'icon' => 'handshake',
            'component' => 'Features/HumanPlus/Index',
            'theme' => ['accent' => '#0891b2', 'accentDark' => '#22d3ee', 'surface' => '#ecfeff', 'surfaceDark' => '#06171b', 'font' => 'display'],
            'members' => ['agent-integrations', 'fancy-auto-common', 'fancy-screens', 'fancy-diff', 'fancy-cf-relay', 'mcp-relay-client', 'fancy-devtools', 'fancy-pixel', 'fancy-cms', 'fancy-cms-ui', 'charlotte'],
            'bridges' => [
                ['name' => 'registerNavigationBridge', 'import' => '@particle-academy/agent-integrations/bridges/navigation', 'tools' => 'page_* / nav_*'],
                ['name' => 'registerFormBridge', 'import' => '@particle-academy/agent-integrations/bridges/forms', 'tools' => 'form_*'],
                ['name' => 'registerScreensBridge', 'import' => '@particle-academy/agent-integrations/bridges/screens', 'tools' => 'screens_*'],
                ['name' => 'registerScreenDocBridge', 'import' => '@particle-academy/agent-integrations/bridges/screen-doc', 'tools' => 'screen_*'],
                ['name' => 'registerDocBridge', 'import' => '@particle-academy/agent-integrations/bridges/doc', 'tools' => '<surface>_* (get_node / set_props / …)'],
                ['name' => 'registerCmsBridge', 'import' => '@particle-academy/agent-integrations/bridges/cms', 'tools' => 'cms_*'],
                ['name' => 'registerWhiteboardBridge', 'import' => '@particle-academy/agent-integrations/bridges/whiteboard', 'tools' => 'whiteboard_*'],
                ['name' => 'registerArtboardBridge', 'import' => '@particle-academy/agent-integrations/bridges/artboard', 'tools' => 'artboard_*'],
                ['name' => 'registerFlowBridge', 'import' => '@particle-academy/agent-integrations/bridges/flow', 'tools' => 'flow_*'],
                ['name' => 'registerSheetsBridge', 'import' => '@particle-academy/agent-integrations/bridges/sheets', 'tools' => 'sheet_*'],
                ['name' => 'registerGridBridge', 'import' => '@particle-academy/agent-integrations/bridges/grid', 'tools' => 'grid_*'],
                ['name' => 'registerCodeBridge', 'import' => '@particle-academy/agent-integrations/bridges/code', 'tools' => 'code_*'],
                ['name' => 'registerChartsBridge', 'import' => '@particle-academy/agent-integrations/bridges/charts', 'tools' => 'chart_*'],
                ['name' => 'registerSlidesBridge', 'import' => '@particle-academy/agent-integrations/bridges/slides', 'tools' => 'deck_* / slide_* / element_*'],
                ['name' => 'registerSceneBridge', 'import' => '@particle-academy/agent-integrations/bridges/scene', 'tools' => 'scene_*'],
                ['name' => 'registerGraphBridge', 'import' => '@particle-academy/agent-integrations/bridges/graph', 'tools' => 'graph_*'],
                ['name' => 'registerMapBridge', 'import' => '@particle-academy/agent-integrations/bridges/map', 'tools' => 'map_*'],
                ['name' => 'registerFilesBridge', 'import' => '@particle-academy/agent-integrations/bridges/files', 'tools' => 'files_*'],
                ['name' => 'registerAudioBridge', 'import' => '@particle-academy/agent-integrations/bridges/audio', 'tools' => 'audio_*'],
                ['name' => 'registerTerminalBridge', 'import' => '@particle-academy/agent-integrations/bridges/terminal', 'tools' => 'terminal_*'],
                ['name' => 'registerTuiBridge', 'import' => '@particle-academy/agent-integrations/bridges/tui', 'tools' => 'tui_* / human_plus_events_*'],
                ['name' => 'registerGitBridge', 'import' => '@particle-academy/agent-integrations/bridges/git', 'tools' => 'git_*'],
                ['name' => 'registerCatalogBridge', 'import' => '@particle-academy/agent-integrations/bridges/catalog', 'tools' => 'catalog_*'],
                ['name' => 'registerFeaturesBridge', 'import' => '@particle-academy/agent-integrations/bridges/features', 'tools' => 'features_*'],
                ['name' => 'registerPasskeyBridge', 'import' => '@particle-academy/agent-integrations/bridges/passkeys', 'tools' => 'passkey_*'],
                ['name' => 'registerContentReactionBridge', 'import' => '@particle-academy/agent-integrations/bridges/content-reaction', 'tools' => 'reaction_*'],
                ['name' => 'registerCoworkBridge', 'import' => '@particle-academy/agent-integrations/bridges/cowork', 'tools' => 'cowork_*'],
                ['name' => 'registerSignBridge', 'import' => '@particle-academy/agent-integrations/bridges/sign', 'tools' => 'sign_*'],
                ['name' => 'registerTemplateBridge', 'import' => '@particle-academy/agent-integrations/bridges/template', 'tools' => 'tpl_*'],
                ['name' => 'registerAgentChatBridge', 'import' => '@particle-academy/agent-integrations/bridges/agent-chat', 'tools' => 'chat_* / hitl_list / knowledge_search'],
            ],
        ],
        // The agent-facing UI of the kit, gathered (owner, 2026-11-27): chat,
        // the knowledge-graph viewer, presence and the agent panel, Human+
        // diff, cross-screen presence and the TAC authoring surface. Members
        // are PUBLISHED UI packages only; the headless backends behind them
        // (fancy-chat-php / -js, fancy-cowork / -js, fancy-auto-common) are
        // named on the page, not listed. `subagents` are the headless agent
        // packages, each shown with the UI it pairs with; a planned one joins
        // the day the registry resolves it (the same rule as `whenPublished`).
        'ai' => [
            'course' => null,
            'name' => 'AI',
            'tagline' => 'The UI where people work with agents: streamed agent chat with approvals and questions, knowledge-graph maps, agent presence, and proposals a person accepts.',
            'icon' => 'sparkles',
            'component' => 'Features/Ai/Index',
            'theme' => ['accent' => '#7e22ce', 'accentDark' => '#d8b4fe', 'surface' => '#fdf4ff', 'surfaceDark' => '#170b1f', 'font' => 'sans'],
            'members' => ['fancy-chat-ui', 'fancy-graph', 'agent-integrations', 'fancy-diff', 'fancy-screens', 'teachers-aid-ui'],
            'subagents' => ['charlotte', 'teachers-aid', 'prism-agent-docs', 'agent-flo', 'agent-guard', 'charlotte-js', 'charlotte-py'],
            // The agent runtime underneath the UI (owner, 2026-11-30): Prism is
            // a registered first-party estate and the chat is built on it, so
            // its published packages are listed here. Each row names one Prism
            // capability by its PHP lead; every language of that capability in
            // the `prism` PackageFamily is resolved with it. Descriptions are
            // the registry's own: Prism owns its docs. AiFeatureTest fails when
            // a published prism* package is in no row.
            'runtime' => [
                ['lead' => 'prism-harness', 'core' => true, 'with' => ['fancy-chat-php', 'fancy-chat-ui'], 'withLabel' => 'Chat runs on it'],
                ['lead' => 'prism', 'core' => true],
                ['lead' => 'prism-acp'],
                ['lead' => 'prism-memory'],
                ['lead' => 'prism-graph', 'with' => ['fancy-graph'], 'withLabel' => 'Explore it with'],
                ['lead' => 'prism-browser'],
                ['lead' => 'prism-human-plus'],
                ['lead' => 'prism-mcp'],
                ['lead' => 'prism-mcp-server-ts'],
                ['lead' => 'prism-workspace'],
                ['lead' => 'prism-opentelemetry'],
                ['lead' => 'prism-perplexity'],
                ['lead' => 'prism-agent-docs', 'with' => ['last-word', 'last-word-ui'], 'withLabel' => 'Writes and shows it with'],
            ],
            'bridges' => [
                ['name' => 'registerAgentChatBridge', 'import' => '@particle-academy/agent-integrations/bridges/agent-chat', 'tools' => 'chat_* / hitl_list / knowledge_search'],
                ['name' => 'registerGraphBridge', 'import' => '@particle-academy/agent-integrations/bridges/graph', 'tools' => 'graph_*'],
                ['name' => 'registerScreensBridge', 'import' => '@particle-academy/agent-integrations/bridges/screens', 'tools' => 'screens_*'],
            ],
        ],
        'flow' => [
            'course' => 'fancy-flow',
            'name' => 'Flow',
            'tagline' => 'Workflow graphs humans and agents build together, run by one engine in TypeScript, PHP and Python.',
            'icon' => 'workflow',
            'component' => 'Features/Flow/Index',
            'theme' => ['accent' => '#0284c7', 'accentDark' => '#38bdf8', 'surface' => '#f0f9ff', 'surfaceDark' => '#0a1722', 'font' => 'sans'],
            'members' => ['family:fancy-flow', 'fancy-flow-mcp', 'agent-flo'],
            'bridges' => [['name' => 'registerFlowBridge', 'import' => '@particle-academy/agent-integrations/bridges/flow', 'tools' => 'flow_*']],
        ],
        'tui' => [
            'course' => 'fancy-tui',
            'name' => 'TUI',
            'tagline' => 'Ink components for terminal apps that an agent can drive over MCP.',
            'icon' => 'square-terminal',
            'component' => 'Features/Tui/Index',
            'theme' => ['accent' => '#16a34a', 'accentDark' => '#4ade80', 'surface' => '#f0fdf4', 'surfaceDark' => '#06140b', 'font' => 'mono'],
            'members' => ['fancy-tui'],
            'bridges' => [['name' => 'registerTuiBridge', 'import' => '@particle-academy/agent-integrations/bridges/tui', 'tools' => 'tui_*']],
        ],
        'cms' => [
            'course' => 'fancy-cms',
            'name' => 'CMS',
            'tagline' => 'A WYSIWYG page editor in React on a Laravel content backend.',
            'icon' => 'layout-template',
            'component' => 'Features/Cms/Index',
            'theme' => ['accent' => '#e11d48', 'accentDark' => '#fb7185', 'surface' => '#fff1f2', 'surfaceDark' => '#1d0a10', 'font' => 'serif'],
            'members' => ['fancy-cms', 'fancy-cms-ui', 'charlotte'],
            'bridges' => [['name' => 'registerCmsBridge', 'import' => '@particle-academy/agent-integrations/bridges/cms', 'tools' => 'set_style / set_layout / …']],
        ],
        'documents' => [
            'course' => 'fancy-documents',
            'name' => 'Documents',
            'tagline' => 'Write and read xlsx, pptx, docx and PDF from JSON, fill templates, price with formulas, add QR codes, view pages in the browser and collect e-signatures.',
            'icon' => 'file-text',
            'component' => 'Features/Documents/Index',
            'theme' => ['accent' => '#2563eb', 'accentDark' => '#60a5fa', 'surface' => '#eff6ff', 'surfaceDark' => '#0a1124', 'font' => 'serif'],
            // fancy-sign joined 2026-11-18 (owner, 2026-11-13: signing is a
            // Documents feature). Every package in PackageRegistry's `documents`
            // group is a member; DocumentsFeatureSiteTest fails on one left out,
            // so a new member cannot be forgotten. The two commons are internal
            // shared cores and appear under "Built on".
            'members' => [
                'family:holy-sheet', 'family:dark-slide', 'family:last-word', 'last-word-ui', 'family:fine-print',
                'fancy-template', 'fancy-template-ui', 'fancy-formula', 'family:fancy-qr', 'family:fancy-sign',
                'fancy-doc-commons', 'fancy-file-commons',
            ],
            'bridges' => [],
        ],
        // Every media component the kit ships (owner, 2026-11-14): react-fancy's
        // viewers, StreamingAudio and the channel components (react-fancy
        // 6.26.0; a channel is one track, a playlist or a live stream), and
        // fancy-code's FileViewer. Plan: .ai/plans/media-channels.md.
        // No bridge yet: registerMediaBridge is planned, not built.
        'media' => [
            'course' => null,
            'name' => 'Media',
            'tagline' => 'Image, video, audio and PDF viewers, controlled players for tracks, playlists and Icecast live streams, and a file viewer that picks the right one.',
            'icon' => 'clapperboard',
            'component' => 'Features/Media/Index',
            'theme' => ['accent' => '#9333ea', 'accentDark' => '#c084fc', 'surface' => '#faf5ff', 'surfaceDark' => '#150a1f', 'font' => 'display'],
            'members' => ['react-fancy', 'fancy-code'],
            'bridges' => [],
        ],
        'git' => [
            'course' => 'fancy-git',
            'name' => 'Git',
            'tagline' => 'Provider-neutral Git for PHP and Node, with GitHub, GitLab and Bitbucket adapters and a React UI.',
            'icon' => 'git-branch',
            'component' => 'Features/Git/Index',
            'theme' => ['accent' => '#ea580c', 'accentDark' => '#fb923c', 'surface' => '#fff7ed', 'surfaceDark' => '#1a0e05', 'font' => 'mono'],
            'members' => ['family:fancy-git'],
            'bridges' => [['name' => 'registerGitBridge', 'import' => '@particle-academy/agent-integrations/bridges/git', 'tools' => 'git_*']],
        ],
        '3d' => [
            'course' => 'fancy-3d',
            'name' => '3D',
            'tagline' => 'Engine-agnostic 3D scenes, rendered in the DOM or through Babylon.js or three.js, and knowledge-graph maps in 2D and 3D.',
            'icon' => 'box',
            'component' => 'Features/ThreeD/Index',
            'theme' => ['accent' => '#7c3aed', 'accentDark' => '#a78bfa', 'surface' => '#f5f3ff', 'surfaceDark' => '#120c22', 'font' => 'display'],
            // fancy-graph joined 2026-11-27 with 0.1.0: its 3D view runs on
            // fancy-3d-three's Stage, and its 2D canvas is the same graph.
            'members' => ['family:fancy-3d', 'fancy-graph'],
            'bridges' => [['name' => 'registerSceneBridge', 'import' => '@particle-academy/agent-integrations/bridges/scene', 'tools' => 'scene_*']],
        ],
        'ecommerce' => [
            'course' => 'fancy-ecommerce',
            'name' => 'Ecommerce',
            'tagline' => 'Stripe catalog and checkout, plan and metered feature gating, and multi-level referrals.',
            'icon' => 'shopping-cart',
            'component' => 'Features/Ecommerce/Index',
            'theme' => ['accent' => '#059669', 'accentDark' => '#34d399', 'surface' => '#ecfdf5', 'surfaceDark' => '#05170f', 'font' => 'sans'],
            'members' => ['laravel-catalog', 'fancy-catalog-js', 'laravel-fms', 'fancy-features-js', 'family:fancy-mlm'],
            'bridges' => [
                ['name' => 'registerCatalogBridge', 'import' => '@particle-academy/agent-integrations/bridges/catalog', 'tools' => 'catalog_*'],
                ['name' => 'registerFeaturesBridge', 'import' => '@particle-academy/agent-integrations/bridges/features', 'tools' => 'features_*'],
            ],
        ],
        'gamification' => [
            'course' => 'fancy-gamification',
            'name' => 'Gamification',
            'tagline' => 'XP, achievements, prizes and leaderboards for Laravel apps, with React surfaces to show them.',
            'icon' => 'trophy',
            'component' => 'Features/Gamification/Index',
            'theme' => ['accent' => '#d97706', 'accentDark' => '#fbbf24', 'surface' => '#fffbeb', 'surfaceDark' => '#1a1204', 'font' => 'display'],
            'members' => ['family:laravel-fun-lab'],
            'bridges' => [],
        ],
        'compliance' => [
            'course' => null,
            'name' => 'Compliance',
            'tagline' => 'Consent banners and preferences backed by an append-only consent record, and a server gate other code checks before it collects.',
            'icon' => 'shield-check',
            'component' => 'Features/Compliance/Index',
            'theme' => ['accent' => '#0d9488', 'accentDark' => '#2dd4bf', 'surface' => '#f0fdfa', 'surfaceDark' => '#041a17', 'font' => 'serif'],
            // Captcha moved to Security (owner, 2026-11-13: "Features are about
            // features, not just specific packages").
            'members' => ['family:fancy-compliance'],
            'bridges' => [],
        ],
        // Interaction analytics as a capability (owner, 2026-11-16): the
        // heuristics servers and browser collector (one family, PHP, Python + Node)
        // and the pixel that embeds them on a site in one script tag.
        'heuristics' => [
            'course' => null,
            'name' => 'Analytics & Heuristics',
            'tagline' => 'Human and agent interaction analytics: one embed collects clicks, scroll, dwell and focus heatmaps, and a Laravel backend reports them, split by who acted.',
            'icon' => 'activity',
            'component' => 'Features/Heuristics/Index',
            'theme' => ['accent' => '#db2777', 'accentDark' => '#f472b6', 'surface' => '#fdf2f8', 'surfaceDark' => '#1c0a14', 'font' => 'sans'],
            'members' => ['family:fancy-heuristics', 'fancy-pixel'],
            'bridges' => [],
        ],
        // Every security-shaped capability in the kit, across packages. Only
        // published packages are members. The service tokens and request guards
        // (CC-fancy-0030, CC-fancy-0031) and the audit log are listed through
        // `whenPublished`, and all are published. Signing belongs under Documents, not here.
        'security' => [
            'course' => null,
            'name' => 'Security',
            'tagline' => 'Passkey sign-in, bot protection without a third party, and a security.txt from one declarative registry.',
            'icon' => 'lock-keyhole',
            'component' => 'Features/Security/Index',
            'theme' => ['accent' => '#dc2626', 'accentDark' => '#f87171', 'surface' => '#fef2f2', 'surfaceDark' => '#1c0808', 'font' => 'mono'],
            'members' => ['family:fancy-passkeys', 'family:fancy-captcha', 'family:fancy-x-files'],
            'whenPublished' => ['fancy-service-token', 'fancy-service-token-js', 'fancy-service-token-py', 'fancy-http-guard', 'fancy-http-guard-py', 'fancy-http-errors', 'fancy-audit-log'],
            'bridges' => [
                ['name' => 'registerPasskeyBridge', 'import' => '@particle-academy/agent-integrations/bridges/passkeys', 'tools' => 'passkey_*'],
            ],
        ],
        'accessibility' => [
            'course' => null,
            'name' => 'Accessibility',
            'tagline' => 'How '.Brand::NAME.' meets WCAG: contrast, focus and keyboard, language and direction, target sizes and status messages.',
            'icon' => 'accessibility',
            'component' => 'Features/Accessibility/Index',
            'theme' => ['accent' => '#4f46e5', 'accentDark' => '#818cf8', 'surface' => '#eef2ff', 'surfaceDark' => '#0d0f24', 'font' => 'sans'],
            'members' => ['react-fancy'],
            'bridges' => [],
        ],
        // The connectors themselves are not PackageRegistry rows: Weaver
        // generates them per provider and they are listed from connectors.json
        // ({@see Registry\ConnectorCatalogue}). The members here are the runtime
        // every connector is built on and the engine that runs its nodes.
        'connectors' => [
            'course' => null,
            'name' => 'Connectors',
            'tagline' => 'One connector per service, for Laravel and PHP, Node, React and Python, that also runs as a fancy-flow node.',
            'icon' => 'plug',
            'component' => 'Features/Connectors/Index',
            'theme' => ['accent' => '#c026d3', 'accentDark' => '#e879f9', 'surface' => '#fdf4ff', 'surfaceDark' => '#1a0a1c', 'font' => 'sans'],
            'members' => ['fancy-connector-core', 'fancy-flow'],
            'bridges' => [],
        ],
    ];

    /** @return list<string> */
    public static function slugs(): array
    {
        return array_keys(self::SITES);
    }

    /**
     * Every `family:` reference, so a test can prove each names a real family:
     * a typo would otherwise expand to nothing and quietly drop its packages.
     *
     * @return list<string>
     */
    public static function familyReferences(): array
    {
        $families = [];
        foreach (self::SITES as $site) {
            foreach ($site['members'] as $entry) {
                if (str_starts_with($entry, 'family:')) {
                    $families[] = substr($entry, strlen('family:'));
                }
            }
        }

        return array_values(array_unique($families));
    }

    /**
     * Every Feature, in nav order, with its member SLUGS (unresolved).
     *
     * @return list<array{slug: string, name: string, tagline: string, icon: string, href: string, component: string, theme: array{accent: string, accentDark: string, surface: string, surfaceDark: string, font: string}, memberSlugs: list<string>, bridges: list<array{name: string, import: string, tools: string}>, course: ?string}>
     */
    public static function all(): array
    {
        return array_map(self::find(...), self::slugs());
    }

    /**
     * One Feature with its member slugs, or null.
     *
     * @return array{slug: string, name: string, tagline: string, icon: string, href: string, component: string, theme: array{accent: string, accentDark: string, surface: string, surfaceDark: string, font: string}, memberSlugs: list<string>, bridges: list<array{name: string, import: string, tools: string}>, course: ?string}|null
     */
    public static function find(string $slug): ?array
    {
        $site = self::SITES[$slug] ?? null;
        if ($site === null) {
            return null;
        }

        return [
            'slug' => $slug,
            'name' => $site['name'],
            'tagline' => $site['tagline'],
            'icon' => $site['icon'],
            'href' => "/features/{$slug}",
            'component' => $site['component'],
            'theme' => $site['theme'],
            'memberSlugs' => self::memberSlugs($site),
            'bridges' => $site['bridges'],
            'course' => $site['course'],
        ];
    }

    /**
     * What the nav needs and nothing more — it rides on every response.
     *
     * @return list<array{slug: string, name: string, tagline: string, icon: string, href: string}>
     */
    public static function nav(): array
    {
        return array_map(
            static fn (array $f): array => ['slug' => $f['slug'], 'name' => $f['name'], 'tagline' => $f['tagline'], 'icon' => $f['icon'], 'href' => $f['href']],
            self::all(),
        );
    }

    /**
     * A Feature with its members resolved through the registry, for its page.
     *
     * A member that does not resolve is dropped rather than shown: a listed
     * package nobody can install is the one thing these pages must not do.
     * The test suite fails on such a slug, so in practice none is dropped.
     *
     * @return array<string, mixed>|null
     */
    public static function resolved(string $slug): ?array
    {
        $feature = self::find($slug);
        if ($feature === null) {
            return null;
        }

        $members = [];
        foreach ($feature['memberSlugs'] as $memberSlug) {
            $member = self::member($memberSlug);
            if ($member !== null) {
                $members[] = $member;
            }
        }

        $languages = [];
        foreach ($members as $member) {
            if (! in_array($member['language'], $languages, true)) {
                $languages[] = $member['language'];
            }
        }

        unset($feature['memberSlugs']);

        return [...$feature, 'members' => $members, 'languages' => $languages, 'subagents' => self::subagents($slug), 'runtime' => self::runtime($slug)];
    }

    /**
     * A Feature's agent runtime: one row per Prism capability, led by the
     * package named in `runtime`, with every visible language of that
     * capability from its {@see PackageFamily} section.
     *
     * A lead the registry does not resolve is left out, and so is any port
     * that is hidden or unresolved: only published packages are listed.
     *
     * @return list<array{slug: string, name: string, label: string, tagline: string, href: string, core: bool, packages: list<array{slug: string, name: string, language: string, href: string}>, with: list<array{slug: string, name: string, href: string}>, withLabel: ?string}>
     */
    public static function runtime(string $slug): array
    {
        $rows = [];
        foreach (self::SITES[$slug]['runtime'] ?? [] as $entry) {
            $lead = self::member($entry['lead']);
            if ($lead === null) {
                continue;
            }

            $section = self::familySectionOf($entry['lead']);
            $packages = [];
            foreach ($section['members'] ?? [['slug' => $entry['lead'], 'language' => $lead['language']]] as $port) {
                $resolved = self::member((string) $port['slug']);
                if ($resolved !== null) {
                    $packages[] = ['slug' => $resolved['slug'], 'name' => $resolved['name'], 'language' => (string) $port['language'], 'href' => $resolved['href']];
                }
            }

            $with = [];
            foreach ($entry['with'] ?? [] as $withSlug) {
                $record = PackageRegistry::findAny($withSlug);
                if ($record !== null && ! PackageRegistry::isHidden($withSlug)) {
                    $with[] = ['slug' => $withSlug, 'name' => (string) ($record['name'] ?? $withSlug), 'href' => "/packages/{$withSlug}"];
                }
            }

            $rows[] = [
                'slug' => $lead['slug'],
                'name' => $lead['name'],
                'label' => (string) ($section['label'] ?? $lead['name']),
                'tagline' => $lead['tagline'],
                'href' => $lead['href'],
                'core' => (bool) ($entry['core'] ?? false),
                'packages' => $packages,
                'with' => $with,
                'withLabel' => $with === [] ? null : ($entry['withLabel'] ?? null),
            ];
        }

        return $rows;
    }

    /**
     * The visible family section a package slug sits in, or null.
     *
     * @return array{label: string, capability: string, members: list<array{language: string, slug: string}>}|null
     */
    private static function familySectionOf(string $slug): ?array
    {
        foreach (PackageFamily::find($slug)['sections'] ?? [] as $section) {
            foreach ($section['members'] as $member) {
                if ($member['slug'] === $slug) {
                    return $section;
                }
            }
        }

        return null;
    }

    /**
     * A Feature's headless subagent packages, resolved through the registry,
     * each with the packages it pairs with (the registry's own `pairs`).
     *
     * A slug the registry does not resolve (a PLANNED one) is left out, so a
     * subagent appears the day it is published and never before.
     *
     * @return list<array{slug: string, name: string, tagline: string, language: string, registry: ?string, distribution: ?string, install: ?string, href: string, repoUrl: ?string, pairs: list<array{slug: string, name: string, href: string}>, showcase: list<array<string, mixed>>}>
     */
    public static function subagents(string $slug): array
    {
        $resolved = [];
        foreach (self::SITES[$slug]['subagents'] ?? [] as $subagent) {
            $member = self::member($subagent);
            if ($member === null) {
                continue;
            }

            $pairs = [];
            foreach (PackageRegistry::findAny($subagent)['pairs'] ?? [] as $pair) {
                $record = PackageRegistry::findAny((string) $pair);
                if ($record !== null) {
                    $pairs[] = ['slug' => (string) $pair, 'name' => (string) ($record['name'] ?? $pair), 'href' => "/packages/{$pair}"];
                }
            }

            $resolved[] = [...$member, 'pairs' => $pairs, 'showcase' => SubagentShowcase::for($subagent)];
        }

        return $resolved;
    }

    /**
     * Every `subagents` slug a Feature names, whether or not it resolves yet.
     *
     * @return array<string, list<string>>
     */
    public static function subagentSlugs(): array
    {
        $named = [];
        foreach (self::SITES as $slug => $site) {
            if (($site['subagents'] ?? []) !== []) {
                $named[$slug] = $site['subagents'];
            }
        }

        return $named;
    }

    /**
     * One member package, as the micro-site kit renders it.
     *
     * @return array{slug: string, name: string, tagline: string, language: string, registry: ?string, distribution: ?string, install: ?string, href: string, repoUrl: ?string}|null
     */
    public static function member(string $slug): ?array
    {
        $record = PackageRegistry::findAny($slug);
        if ($record === null) {
            return null;
        }

        [$registry, $distribution, $install] = match (true) {
            is_string($record['npm'] ?? null) => ['npm', $record['npm'], "npm install {$record['npm']}"],
            is_string($record['composer'] ?? null) => ['composer', $record['composer'], "composer require {$record['composer']}"],
            is_string($record['pypi'] ?? null) => ['pypi', $record['pypi'], "pip install {$record['pypi']}"],
            default => [null, null, null],
        };

        return [
            'slug' => $slug,
            'name' => (string) ($record['name'] ?? $slug),
            'tagline' => (string) ($record['tagline'] ?? ''),
            'language' => self::languageOf($slug, $record),
            'registry' => $registry,
            'distribution' => $distribution,
            'install' => $install,
            'href' => "/packages/{$slug}",
            'repoUrl' => isset($record['repo']) ? "https://github.com/{$record['repo']}" : null,
        ];
    }

    /**
     * The member's language label, as its family section names it ("React",
     * "Node / TypeScript", "PHP", "Python"). Outside a family the registry's
     * own field is mapped onto the same labels.
     *
     * @param  array<string, mixed>  $record
     */
    private static function languageOf(string $slug, array $record): string
    {
        $family = PackageFamily::find($slug);
        foreach ($family['sections'] ?? [] as $section) {
            foreach ($section['members'] as $member) {
                if ($member['slug'] === $slug) {
                    return (string) $member['language'];
                }
            }
        }

        return match ((string) ($record['language'] ?? '')) {
            'PHP' => 'PHP',
            'Python' => 'Python',
            default => ($record['kind'] ?? null) === 'ui' ? 'React' : 'Node / TypeScript',
        };
    }

    /**
     * Every `whenPublished` slug, by Feature, whether or not it has joined yet.
     *
     * @return array<string, list<string>>
     */
    public static function whenPublished(): array
    {
        $pending = [];
        foreach (self::SITES as $slug => $site) {
            if (($site['whenPublished'] ?? []) !== []) {
                $pending[$slug] = $site['whenPublished'];
            }
        }

        return $pending;
    }

    /**
     * @param  array{members: list<string>, whenPublished?: list<string>}  $site
     * @return list<string>
     */
    private static function memberSlugs(array $site): array
    {
        $slugs = [];
        foreach ($site['members'] as $entry) {
            if (str_starts_with($entry, 'family:')) {
                array_push($slugs, ...PackageFamily::memberSlugsOf(substr($entry, strlen('family:'))));
            } else {
                $slugs[] = $entry;
            }
        }

        // A planned package joins the day the registry resolves it, never before.
        foreach ($site['whenPublished'] ?? [] as $entry) {
            if (PackageRegistry::findAny($entry) !== null) {
                $slugs[] = $entry;
            }
        }

        return array_values(array_unique($slugs));
    }
}
