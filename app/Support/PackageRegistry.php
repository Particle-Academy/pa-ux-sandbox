<?php

namespace App\Support;

/**
 * Registry of Fancy Dev Kit packages + their components. Drives /packages,
 * /packages/{slug}, and /packages/{slug}/{component} routes.
 *
 * Future: scan each submodule's src/components/* at build time to keep
 * this in sync automatically. For Phase 1 we hand-curate.
 */
class PackageRegistry
{
    /**
     * Slugs hidden from every public surface — the package grid, /packages,
     * per-package detail pages, the on-site docs, the sitemap, and the compiled
     * registry.json (so the helper MCP / install tooling won't surface them
     * either). Use this for packages that are still in preview and not yet
     * released; their definitions stay below, so re-listing one is just deleting
     * its slug from this list (and re-running `php artisan registry:build`).
     *
     * {@see PackageFamily} honors this too: a family whose members are all
     * hidden shows no card and serves no page, so the listing can never invite
     * someone to `composer require` something that 404s.
     */
    public const HIDDEN = [
        // `prism-agent-docs` -- live on Packagist, hidden at Prism's request
        // (2026-12-21). The reason is in HIDDEN_REASONS. Prism says when to
        // list it again, by setting its manifest entry to public.
        'prism-agent-docs',

        // The two removals behind this list are the lesson worth keeping.
        //
        // `fancy-walkthrough` was removed 2026-09-29, the day it published.
        // It had sat here correctly: the npm name did not exist, and OIDC
        // cannot claim a new one, so the first publish had to be the owner's.
        //
        // `fancy-trading-ui` sat here from 2026-08-27. It was hidden for a
        // GOOD reason -- it had been un-hidden once on the strength of a tag,
        // and the live site briefly offered `npm install
        // @particle-academy/fancy-trading-ui` for a name that 404s.
        //
        // The comment then said: remove this slug ONLY after `npm view` returns
        // a version. **It returned 0.1.0, and nobody re-checked for weeks.** So
        // a PUBLISHED, installable package stayed invisible to /packages, the
        // MCP and `npx fancy-cli add` -- a correct guard whose subject had
        // moved out from under it.
        //
        // It cost a real consumer a planning cycle: they searched the registry
        // for "candlestick" and "chart", found nothing that could draw one, and
        // concluded TWICE IN WRITING that Fancy had no trading chart surface.
        // They only learned otherwise when their owner named the package.
        //
        // **If you add a slug here, the condition for removing it is a fact
        // about a registry, and nothing re-checks facts. `HiddenPackagesAreNotPublishedTest`
        // now does.**

        // The mechanism, and why it is kept even when empty: it is how a
        // built-but-unreleased
        // package stays out of the grid, /packages, the docs, the sitemap and
        // registry.json — and therefore out of `npx fancy-cli add` and the MCP —
        // without deleting its definition.
        //
        // It held four slugs until 2026-08-09 on the grounds that they were
        // "BUILT but UNPUBLISHED — no npm release, no Packagist release, no
        // tag". Every one of them was live by then: fancy-motion 0.1.0,
        // particle-academy/fancy-passkeys v0.2.0 on Packagist,
        // @particle-academy/fancy-passkeys 0.2.0 and fancy-passkeys-ui 0.2.0 on
        // npm. Four shipped packages were invisible to everyone.
        //
        // The lesson, since this list has no expiry: hiding is keyed on a claim
        // about a REGISTRY, and nothing re-checks it. Verify against the
        // registry before adding a slug, and again before believing one.
    ];

    /**
     * Why a HIDDEN slug stays hidden AFTER it is published, keyed by slug.
     *
     * A hidden package that 404s needs no entry here: hiding an uninstallable
     * package is the ordinary use of {@see HIDDEN}. A hidden package that is
     * LIVE is the `fancy-trading-ui` failure -- a shipped package invisible to
     * every surface -- unless somebody decided it on purpose, and this is where
     * that decision is written down. `kit:catalog-drift` fails any HIDDEN slug
     * that is published without a reason here, and any Prism manifest entry
     * marked `catalog: hidden` that has no HIDDEN slug and reason to match.
     *
     * Empty is the good state.
     *
     * @var array<string, string>
     */
    public const HIDDEN_REASONS = [
        'prism-agent-docs' => '0.1.0 to 0.1.2 are on Packagist, but no further release ships until the package reaches full parity with Word (owner decision, 2026-11-22), so it stays out of the public catalogue until then. Prism manifest: catalog_reason.',
    ];

    /**
     * Packages that are DECIDED but do not exist yet.
     *
     * ## Why this list exists
     *
     * `fancy-trading` was designed in full — a 1,900-line plan, a seven-package
     * split approved by the owner, measured evidence behind every decision — and
     * then ONE package was built. The other six were not cancelled, deferred or
     * rejected. They were simply never started, and **nothing anywhere said so**,
     * because a package that does not exist appears in no registry, no repo
     * list, and no listing. It was found by someone asking "what happened to the
     * trading UI?" months later.
     *
     * A backlog held only in a plan document is a backlog nobody reads. This
     * list is the one place a decided-but-unbuilt package is visible, and
     * `php artisan kit:status` reports it beside the built ones so the gap is
     * impossible to miss.
     *
     * ## The rule
     *
     * **Add the entry BEFORE the work starts, not when the package ships.** An
     * entry added at publish time records history; an entry added at decision
     * time is what stops the package being lost between the two.
     *
     * Remove a slug from here in the same commit that adds its real entry to
     * {@see META} and {@see all()}. `PackageStatusTest` fails if a slug is in
     * both, because a package that is both planned and built is a list that has
     * stopped being maintained.
     *
     * Planned packages appear on NO public surface — not the grid, not the docs,
     * not `registry.json`, not the MCP. They are a development-status record, and
     * announcing something that cannot be installed is worse than saying nothing.
     *
     * `registries` names every registry + package name the entry will publish
     * under (`npm`, `packagist`, `pypi`, `crates`). It is what lets
     * `kit:catalog-drift` ask whether a planned package has quietly shipped --
     * and whether its name already belongs to somebody else. `name` alone could
     * not answer either: `fancy-flow` is our PyPI package AND the planned Rust
     * crate, so a name with no registry is ambiguous by construction.
     *
     * @var array<string, array{name: string, repo: string, registries: array<string,string>, why: string}>
     */
    public const PLANNED = [
        // Language-parity ports, tiers 1 and 2: owner decided 2026-12-17
        // (q_71352981). Scoped the same day; every name answered 404 on its
        // registry, which says the exact name is free, not that it will be accepted.
        'charlotte-js' => [
            'name' => '@particle-academy/charlotte',
            'repo' => 'Particle-Academy/charlotte-js',
            'registries' => ['npm' => '@particle-academy/charlotte'],
            'why' => 'Node/TypeScript core twin of Charlotte. Owner 2026-10-27: build Charlotte for all supported languages AFTER the PHP core works perfectly. It will sit on the TypeScript prism-harness and follow the same event contract and fixtures as the PHP core. NOT YET STARTED, and deliberately sequenced after PHP. npm name verified free 2026-10-26.',
        ],
        'charlotte-py' => [
            'name' => 'fancy-charlotte',
            'repo' => 'Particle-Academy/charlotte-py',
            'registries' => ['pypi' => 'fancy-charlotte'],
            'why' => 'Python core twin of Charlotte, under the same owner ruling: all supported languages after PHP works perfectly. NOT YET STARTED, sequenced after PHP. Check whether a Python prism-harness exists before starting. NAMED `fancy-charlotte`, like the other Python siblings (fancy-holy-sheet, fancy-flow): this entry originally planned the bare PyPI name `charlotte`, which is TAKEN by an unrelated project (author Jack King, github.com/Jack-Kingdom/charlotte, 17 releases, 0.2.4). The 2026-10-27 catalog audit found the collision; `fancy-charlotte` answered 404 on PyPI the same day. Re-check at publish time: a 404 says the exact name is free, not that PyPI will accept it.',
        ],
        'fancy-translations' => [
            'name' => 'particle-academy/fancy-translations',
            'repo' => 'Particle-Academy/fancy-translations',
            'registries' => ['packagist' => 'particle-academy/fancy-translations'],
            'why' => 'Crowd-sourced translation corrections for Laravel: members propose fixes to UI strings in their language, speakers vote, acceptance at a configurable threshold, history, and export to lang files and JSON. Owner decided 2026-11-05. NOT YET STARTED.',
        ],
        'fancy-translations-ui' => [
            'name' => '@particle-academy/fancy-translations-ui',
            'repo' => 'Particle-Academy/fancy-translations-ui',
            'registries' => ['npm' => '@particle-academy/fancy-translations-ui'],
            'why' => 'React surfaces for fancy-translations: propose a correction, the voting queue per language, string context, progress to the threshold, history. Owner decided 2026-11-05. NOT YET STARTED.',
        ],
        'fine-print-js' => [
            'name' => '@particle-academy/fine-print',
            'repo' => 'Particle-Academy/fine-print-js',
            'registries' => ['npm' => '@particle-academy/fine-print'],
            'why' => 'Node/TypeScript port of fine-print (PDF): writer, reader with the security layer, and page renderer. Owner ruled "full ports" on 2026-10-27. The trigger: fancy-template\'s TS leg can already produce fine-print documents that nothing outside PHP can render, and the planned cross-format export layer needs "export to PDF when fine-print is installed" in every language. Zero runtime dependencies, like the PHP original. Held to the PHP package by shared fancy-conformance tables, as holy-sheet-js is. The writer ships first. Plan: .ai/plans/fine-print-ports.md. NOT YET STARTED; registered first.',
        ],
        'fancy-connector-core-py' => [
            'name' => 'fancy-connector-core',
            'repo' => 'Particle-Academy/fancy-connector-core-py',
            'registries' => ['pypi' => 'fancy-connector-core'],
            'why' => 'Python twin of the connector runtime -- the third after TS and PHP. Today every generated fancy-<provider> package carries its own urllib + hmac shim, which is the copy-cannot-be-upgraded problem the connector pivot exists to kill, reproduced once per provider. Seed exists: Weaver`s template/embed/py/_fake.py + _runtime.py, already proven byte-identical against the PHP and TS fakers by a suite that spawns all three. BUILT BY WEAVER, per the owner ruling of 2026-08-23 that Weaver owns everything connector-related in every language the kit supports -- do not build a connector runtime in parallel with it. Weaver is also the ONLY consumer: this entry once implied the Impactium chain wanted it, which was wrong (zero Python across all eight of their repos, and they declined), so build it to fit the generator rather than a hypothetical third party. PyPI name verified free 2026-08-23.',
        ],
        'fancy-json-rs' => [
            'name' => 'fancy-json',
            'repo' => 'Particle-Academy/fancy-json-rs',
            'registries' => ['crates' => 'fancy-json'],
            'why' => 'A lightweight, zero-dependency JSON parser + serializer in Rust, split out of fancy-flow-rs as its own crate on the owner\'s decision (2026-08-23). Rust has no JSON in its standard library -- the one thing PHP and Python ports get free -- so own it rather than depend on it. BUILT AND GREEN (53 tests); publish AUTHORISED but GATED. The original entry named the Impactium chain as the consumer -- that was WRONG, and the correction is kept rather than deleted because it is the useful part: they verified serde_json in exactly three crates, ALL host-side tooling, none in the deterministic state machine, and f64/f32 absent from the entire chain source, so our exact-integer/float split is a guarantee nobody there can violate. The property that would actually earn adoption is BYTE-DETERMINISM ACROSS TARGETS AND VERSIONS -- two runs must parse and re-serialise identical bytes identically, number formatting and key ordering included, because a non-determinism there is a chain halt rather than a bug. It must be tested AND STATED before the tag, since it constrains the serialiser permanently. Objects already use Vec<(String, Value)> plus a BTreeMap index rather than a HashMap, so the worst hazard -- per-process randomised key order -- is avoided by construction. The owner also holds that Impactium should avoid third-party where we can help it, so the small-audit-surface goal stands ALONGSIDE determinism, not instead of it. no_std + alloc, exact-integer/float split so money-shaped numbers never touch f64. Crate name `fancy-json` verified free on crates.io 2026-08-23 (a UA-less request 403s -- send a User-Agent and keep a known-published control, or every name looks taken).',
        ],
        'fancy-flow-rs' => [
            'name' => 'fancy-flow',
            'repo' => 'Particle-Academy/fancy-flow-rs',
            'registries' => ['crates' => 'fancy-flow'],
            'why' => 'Rust runtime twin of the fancy-flow engine -- the fourth language after TS, PHP and Python. BUILT AND GREEN (74 tests, 0 ignored, one first-party dependency), asserted against the same fancy-conformance tables -- 104 shared cases across FIVE tables -- so parity is a test result rather than a claim. Gained the graph-connectivity refusal on 2026-08-27, matching PHP 0.48.1 / TS 0.64 / Python 0.16. HELD UNPUBLISHED INDEFINITELY by owner decision 2026-08-23, recorded here so it does not read as work in flight: it was started for a blockchain consumer needing the engine in-process, and that consumer then could not confirm the requirement -- their dynamic-workflow layer is designed but not built. Their words: "There is no committed requirement today, and I do not want a crate tagged against a guess I made." A crates.io name can never be unpublished, so it waits here until a consumer commits. NOT abandoned and NOT to be deleted -- it stays compiling, and its dependency re-points to the published fancy-json once that ships. Crate name `fancy-flow` verified free on crates.io 2026-08-23 (a UA-less request 403s -- send a User-Agent or every name looks taken).',
        ],
        'fancy-trading-php' => [
            'name' => 'particle-academy/fancy-trading-php',
            'repo' => 'Particle-Academy/fancy-trading-php',
            'registries' => ['packagist' => 'particle-academy/fancy-trading-php'],
            'why' => 'The domain core in PHP, asserted against the same fancy-conformance table as the TS one.',
        ],
        'fancy-trading-py' => [
            'name' => 'fancy-trading',
            'repo' => 'Particle-Academy/fancy-trading-py',
            'registries' => ['pypi' => 'fancy-trading'],
            'why' => 'The domain core in Python. Quants live in Python; it is the runtime they reach for.',
        ],
        'fancy-trading-connect-js' => [
            'name' => '@particle-academy/fancy-trading-connect',
            'repo' => 'Particle-Academy/fancy-trading-connect-js',
            'registries' => ['npm' => '@particle-academy/fancy-trading-connect'],
            'why' => 'Venue sessions: book sync, private-state reconciliation, the fake/sandbox/live rule, per-venue adapters.',
        ],
        'fancy-trading-connect-php' => [
            'name' => 'particle-academy/fancy-trading-connect-php',
            'repo' => 'Particle-Academy/fancy-trading-connect-php',
            'registries' => ['packagist' => 'particle-academy/fancy-trading-connect-php'],
            'why' => 'The same, for a Laravel backend.',
        ],
        'fancy-support' => [
            'name' => 'fancy-support',
            'repo' => 'Particle-Academy/fancy-support',
            'registries' => ['npm' => '@particle-academy/fancy-support', 'packagist' => 'particle-academy/fancy-support'],
            'why' => 'A BOLT-ON HELPDESK -- tickets, threads, queues, canned answers -- for an app that already has users, auth and a UI, rather than a standalone support product. Decided 2026-10-08 and registered here the same hour, before a line exists, which is the whole point of this list.

NOT SPECCED YET, deliberately. Nothing below is a commitment: no language split, no package count, no surface. The owner`s words were "we will spec it later", so anyone reading this should treat the scope as OPEN and write the spec rather than infer one from this paragraph. What is decided is that it exists and that it is a bolt-on.

The one thing worth recording now is the SHAPE OF THE DECISION still to be made, because it is the same fork every server capability in the kit has faced: a matched PHP + Node pair behind one React surface (holy-sheet / dark-slide / laravel-catalog), or PHP-only. A helpdesk is mostly storage + state machine + notification, so the pair question is real rather than ceremonial, and it is cheaper to answer in the spec than to retrofit.

Both registry names read as unclaimed on 2026-10-08 -- `@particle-academy/fancy-support` on npm and `particle-academy/fancy-support` on Packagist both 404. RE-CHECK AT SPEC TIME: a 404 today says nothing about the day you tag, and the first publish of a name that does not exist yet is an OWNER action either way (npm cannot claim a name by OIDC).',
        ],
        'agent-guard' => [
            'name' => 'agent-guard',
            'repo' => 'Particle-Academy/agent-guard',
            'registries' => ['packagist' => 'particle-academy/agent-guard'],
            'why' => 'A STANDALONE PROMPT-INJECTION DEFENCE for any harness agent that reads text it did not author: Triage (fancy-support), Charlotte, and MOIC`s own admin chat. Decided by the owner 2026-10-27 (fancy-support plan, D23), because MOIC asked for the defence without having to install the support agent.

Four parts: untrusted content is fenced as data, never instructions; a redaction guard runs on every customer-written string (fine-print`s AgentReadGuard); each agent mode gets a declarative tool list (a reply mode cannot read internal notes); and output is checked before a human sees a draft.

PHP first, depending only on fine-print`s guard. TS/Python twins follow the guard`s own conformance data and are not registered yet. `particle-academy/agent-guard` on Packagist and `@particle-academy/agent-guard` on npm both 404 on 2026-10-27.',
        ],
        'fancy-raster' => [
            'name' => '@particle-academy/fancy-raster',
            'repo' => 'Particle-Academy/fancy-raster',
            'registries' => ['npm' => '@particle-academy/fancy-raster'],
            'why' => 'Our own tiled raster graphics engine, zero runtime dependencies: XYZ tiles, pan/zoom/inertia/pinch/keyboard, retina, markers and popups, a prioritised tile cache, and a 2D to 3D path (Canvas2D, own WebGL for tilt/globe, and a fancy-3d CanvasEngine + TileSource). Becomes fancy-map\'s default provider and replaces Leaflet, which fails the freshness rule (owner, 2026-11-12). Certified by the flabs "Maps & 3D" lab. Design: .ai/plans/fancy-raster-map-engine.md (owner approved 2026-11-12). Phase 0 in progress; nothing published. npm name `@particle-academy/fancy-raster` 404 on 2026-11-11 (control @particle-academy/fancy-3d resolved); re-check at bootstrap.',
        ],
        // CC-fancy-0030: all three fancy-service-token legs published 0.1.0 on
        // 2026-11-18 and moved to META.
        // CC-fancy-0031: fancy-http-guard-py (PyPI) and fancy-http-errors (npm)
        // published on 2026-11-18, and the Laravel leg, fancy-http-guard, was
        // on Packagist by 2026-12-21. All three are in META.
        // CC-fancy-0036 -- e-signature. Owner approved 2026-11-13, eIDAS
        // ADVANCED included. Design: .ai/plans/fancy-sign.md. Phase 1 (SES)
        // shipped 2026-11-18: fancy-sign and fancy-sign-ui moved to META. What
        // is left here is not built: the Node twin (blocked on the
        // fine-print-js writer) and the PAdES phases.
        'fancy-sign-js' => [
            'name' => '@particle-academy/fancy-sign',
            'repo' => 'Particle-Academy/fancy-sign-js',
            'registries' => ['npm' => '@particle-academy/fancy-sign'],
            'why' => 'Node twin of fancy-sign (CC-fancy-0036): the same core and wire contract, held to the PHP leg by fancy-conformance sign/* tables, node:crypto only. BLOCKED on the fine-print-js writer (planned above), which it needs to render the PDF. Design: .ai/plans/fancy-sign.md. NOT YET STARTED; registered first. npm name 404 on 2026-11-13 (control @particle-academy/fancy-passkeys resolved).',
        ],
        'fancy-sign-pades' => [
            'name' => 'particle-academy/fancy-sign-pades',
            'repo' => 'Particle-Academy/fancy-sign-pades-php',
            'registries' => ['packagist' => 'particle-academy/fancy-sign-pades'],
            'why' => 'PAdES layer for fancy-sign, PHP (CC-fancy-0036 phases 2 and 3): an org seal as PAdES B-T/B-LT so any PDF reader detects changes, then per-signer eIDAS ADVANCED signatures through a trust service over the CSC API. Separate from fancy-sign so SES users never install third-party code. Its CMS library (tecnickcom/tc-lib-pdf-sign proposed), TSA, certificate and trust-service provider are APPROVAL REQUESTS in the plan, not decisions. Design: .ai/plans/fancy-sign.md. NOT YET STARTED; registered first. Packagist name 404 on 2026-11-13.',
        ],
        'fancy-sign-pades-js' => [
            'name' => '@particle-academy/fancy-sign-pades',
            'repo' => 'Particle-Academy/fancy-sign-pades-js',
            'registries' => ['npm' => '@particle-academy/fancy-sign-pades'],
            'why' => 'Node twin of fancy-sign-pades (CC-fancy-0036 phases 2 and 3). Its CMS/TSP library (pkijs proposed) is an APPROVAL REQUEST in the plan, not a decision. Design: .ai/plans/fancy-sign.md. NOT YET STARTED; registered first. npm name 404 on 2026-11-13.',
        ],
    ];

    /**
     * Every package the kit knows about, HIDDEN included, featured + companion.
     *
     * `kit:status` reads THIS rather than `all()` + `companions()`. Those two
     * apply {@see visible()}, so a slug in {@see HIDDEN} — which is exactly how
     * a BUILT-BUT-UNPUBLISHED package is marked — would have been dropped from
     * the one report that exists to surface it, and the command would have
     * reported a clean run over a package nobody could install.
     *
     * Never a public surface. `all()` and `companions()` remain the public ones.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function everything(): array
    {
        return [...self::allRows(), ...self::companionRows()];
    }

    /** Decided-but-unbuilt packages, for `kit:status`. Never a public surface. */
    public static function planned(): array
    {
        return collect(self::PLANNED)
            ->map(fn (array $row, string $slug) => ['slug' => $slug] + $row)
            ->values()
            ->all();
    }

    /** Whether a slug is hidden from every public surface. */
    public static function isHidden(string $slug): bool
    {
        return in_array($slug, self::HIDDEN, true);
    }

    /**
     * Per-package design classification — the source of truth for the
     * /packages redesign's grouping + visual system. Mirrors the design
     * mockup's `pkgdata.jsx` shape: each slug carries
     *   group     — core | human | companion  (which tier it lists under)
     *   ecosystem — ts | php | polyglot        (drives the install-snippet + eco badge)
     *   kind      — ui | bridge | headless | block  (UI/bridge/block render preview tiles; headless render install-snippet tiles)
     *   accent    — hex                         (the package's signature color: glyph + hero gradient)
     *
     * Groups honor the design (e.g. fancy-seo / fancy-query / fancy-app-update
     * are CORE even though they live in companions() today). Slugs absent from
     * the design mockup use the sensible fallbacks called out in the brief.
     *
     * @var array<string, array{group:string, ecosystem:string, kind:string, accent:string}>
     */
    private const META = [
        // ── Fancy Core ───────────────────────────────────────────────────────
        'react-fancy' => ['group' => 'core', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#8b5cf6'],
        'fancy-inertia' => ['group' => 'core', 'ecosystem' => 'ts', 'kind' => 'bridge', 'accent' => '#6366f1'],
        'fancy-query' => ['group' => 'core', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#10b981'],
        'fancy-app-update' => ['group' => 'core', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#f59e0b'],
        'fancy-whats-new' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#f59e0b'],
        'fancy-seo' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'fancy-seo-js' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        // An APP TEMPLATE, not a library: Fancy Core already wired into a fresh
        // Laravel app. "Start here" is literally what it is for, so it lists
        // under core. `headless` because it has no component previews to tile;
        // `php` because Packagist distributes it, via `laravel new --using=`.
        'fancy-mobile-starter-kit' => ['group' => 'core', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#f43f5e'],
        'fancy-starter-kit' => ['group' => 'core', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#f43f5e'],

        // ── The Human+ surfaces ──────────────────────────────────────────────
        // agent-integrations lists under Human+ (it carries the "Core of Human+"
        // badge via its core:true flag), per the design mockup.
        'agent-integrations' => ['group' => 'core', 'ecosystem' => 'ts', 'kind' => 'bridge', 'accent' => '#f59e0b'],
        'fancy-whiteboard' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#8b5cf6'],
        'fancy-artboard' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#6366f1'],
        'fancy-flow' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#0ea5e9'],
        'fancy-sheets' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#10b981'],
        'fancy-docs' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#2563eb'],
        'fancy-slides' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#f43f5e'],
        'fancy-code' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#a78bfa'],
        'fancy-term' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#22c55e'],
        'fancy-audio' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#14b8a6'],
        'fancy-tui' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#a78bfa'],
        'fancy-diff' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#eab308'],
        'fancy-pixel' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#f97316'],
        'fancy-echarts' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#0ea5e9'],
        'fancy-mlm-ui' => ['group' => 'commerce', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#14b8a6'],
        'fancy-fun-lab-ui' => ['group' => 'commerce', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#f43f5e'],
        'fancy-compliance-ui' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#0d9488'],
        // Installed for the live demo on /features/compliance, but it ships one
        // component and no component pages, so it lists as a companion; still
        // UI, so it keeps the ui kind.
        'fancy-captcha-ui' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#ea580c'],
        'fancy-git-ui' => ['group' => 'tooling', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#f97316'],
        'fancy-screens' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#8b5cf6'],
        'fancy-3d' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#6366f1'],
        // 3d adapters — not in the design mockup; sensible fallbacks per the brief.
        'fancy-3d-babylon' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#6366f1'],
        'fancy-3d-three' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#6366f1'],
        // A graph viewer: 2D canvas in the core, 3D through fancy-3d-three.
        'fancy-graph' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#0d9488'],
        'fancy-motion' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#f43f5e'],
        'fancy-cms-ui' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#0ea5e9'],
        // Vendorable block (npx fancy-cli@latest add) — not a published package.
        'catalog-fms' => ['group' => 'commerce', 'ecosystem' => 'ts', 'kind' => 'block', 'accent' => '#0ea5e9'],

        // ── Everything else, by theme ────────────────────────────────────────
        // react-fancy UI companions — appear in the companion tier but still UI.
        'fancy-x-files-ui' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#8b5cf6'],
        'fancy-brand-icons' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#8b5cf6'],
        // Headless TS ports / collectors / tooling.
        'prism-ts' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-acp-ts' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-acp-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-browser-ts' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-browser-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-harness-ts' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-harness-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-human-plus-ts' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-mcp-ts' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-memory-ts' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-memory-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-graph-ts' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-opentelemetry-ts' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-perplexity-ts' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-workspace-ts' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-mcp-server-ts' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-human-plus-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-mcp-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-mcp-server-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-opentelemetry-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-perplexity-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-workspace-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#a855f7'],
        'holy-sheet-js' => ['group' => 'documents', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#16a34a'],
        'dark-slide-js' => ['group' => 'documents', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#dc2626'],
        'last-word-js' => ['group' => 'documents', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#2563eb'],
        'last-word-ui' => ['group' => 'documents', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#2563eb'],
        'fancy-template-ui' => ['group' => 'documents', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#2563eb'],
        'fancy-heuristics-js' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'fancy-term-host' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#10b981'],
        'fancy-file-commons' => ['group' => 'documents', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#eab308'],
        'fancy-x-files-js' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#64748b'],
        'fancy-auto-common' => ['group' => 'tooling', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#6366f1'],
        'fancy-pwa' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'docs-mcp' => ['group' => 'tooling', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'fancy-cli' => ['group' => 'tooling', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#a78bfa'],
        // The runtime label layer: a provider and hooks, no rendered UI.
        'fancy-i18n' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#4f46e5'],
        // Headless PHP backends + infra.
        'holy-sheet' => ['group' => 'documents', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#10b981'],
        'dark-slide' => ['group' => 'documents', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#8b5cf6'],
        'last-word' => ['group' => 'documents', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#2563eb'],
        'fine-print' => ['group' => 'documents', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#e11d48'],
        // E-signature (CC-fancy-0036 phase 1, simple electronic signatures),
        // rendered by fine-print. Owner, 2026-11-13: signing is a Documents feature.
        'fancy-sign' => ['group' => 'documents', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#7c3aed'],
        'fancy-sign-ui' => ['group' => 'documents', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#7c3aed'],
        'fancy-hash-chain' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#475569'],
        'fancy-audit-log' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#475569'],
        'fancy-qr' => ['group' => 'documents', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#0f172a'],
        'fancy-heuristics' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#8b5cf6'],
        'fancy-heuristics-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#8b5cf6'],
        'fancy-compliance' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#0d9488'],
        'fancy-captcha' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#ea580c'],
        'fancy-service-token' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#475569'],
        'fancy-service-token-js' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#475569'],
        'fancy-http-guard' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#b91c1c'],
        'fancy-http-errors' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#b91c1c'],
        'fancy-x-files-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#64748b'],
        'fancy-x-files' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#64748b'],
        'fancy-cms' => ['group' => 'surfaces', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'charlotte' => ['group' => 'surfaces', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        // Charlotte's counterpart for workflows: a headless subagent, no UI.
        'agent-flo' => ['group' => 'surfaces', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'fancy-live' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#10b981'],
        'laravel-catalog' => ['group' => 'commerce', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'laravel-fms' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#f59e0b'],
        'laravel-fun-lab' => ['group' => 'commerce', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#f43f5e'],
        'fancy-fun-lab-js' => ['group' => 'commerce', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#f43f5e'],
        'fancy-mlm' => ['group' => 'commerce', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#14b8a6'],
        'fancy-mlm-py' => ['group' => 'commerce', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#14b8a6'],
        'fancy-mlm-js' => ['group' => 'commerce', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#14b8a6'],
        'fancy-git' => ['group' => 'tooling', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#f97316'],
        'fancy-git-py' => ['group' => 'tooling', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#f97316'],
        'fancy-git-js' => ['group' => 'tooling', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#f97316'],
        // Previously unclassified — these silently fell through to the fallback
        // and looked like second-class "companions" despite being first-class.
        'fancy-map' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#10b981'],
        'fancy-catalog-js' => ['group' => 'commerce', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'fancy-features-js' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#f59e0b'],
        // Git provider adapters — a PHP + Node mirror per host (brand accents).
        'fancy-git-github-php' => ['group' => 'tooling', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#6e5494'],
        'fancy-git-github-js' => ['group' => 'tooling', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#6e5494'],
        'fancy-git-github-py' => ['group' => 'tooling', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#6e5494'],
        'fancy-git-gitlab-php' => ['group' => 'tooling', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#fc6d26'],
        'fancy-git-gitlab-js' => ['group' => 'tooling', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#fc6d26'],
        'fancy-git-gitlab-py' => ['group' => 'tooling', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#fc6d26'],
        'fancy-git-bitbucket-php' => ['group' => 'tooling', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#0052cc'],
        'fancy-git-bitbucket-js' => ['group' => 'tooling', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#0052cc'],
        'fancy-git-bitbucket-py' => ['group' => 'tooling', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#0052cc'],
        // Passkeys (WebAuthn) — a PHP + Node backend mirror plus a React UI.
        'fancy-passkeys' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#0891b2'],
        'fancy-passkeys-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#0891b2'],
        'fancy-passkeys-js' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#0891b2'],
        'fancy-passkeys-ui' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#0891b2'],
        'fancy-cowork' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#0d9488'],
        'fancy-cowork-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#0d9488'],
        'fancy-cowork-js' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#0d9488'],
        // Agent chat on Prism Harness (CC-fancy-0042) — a Laravel server, the
        // isomorphic wire contract it speaks, and the React surfaces.
        'fancy-chat-php' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#c026d3'],
        'fancy-chat-js' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#c026d3'],
        'fancy-chat-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#c026d3'],
        'fancy-chat-ui' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#c026d3'],
        // Education — courses, certification, and the authoring agent. A META
        // entry is not optional: a slug missing from here falls through to the
        // fallback bucket and silently reads as a second-class "companion".
        'laravel-courses' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#8b5cf6'],
        'classroom' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#8b5cf6'],
        'teachers-aid' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#a855f7'],
        'teachers-aid-ui' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#a855f7'],
        'laravel-jobs' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#0d9488'],
        'job-board' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#0d9488'],
        // Workflow runtime twin, relay transport, shared document core.
        'fancy-flow-php' => ['group' => 'surfaces', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'fancy-cf-relay' => ['group' => 'tooling', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#f6821f'],
        'fancy-doc-commons' => ['group' => 'documents', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#2563eb'],
        'fancy-schema' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#7c3aed'],
        'fancy-schema-php' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#7c3aed'],
        // Laravel MCP server for building fancy-flow workflows headlessly.
        // FOUND BY SubmodulesAreRegisteredTest on its first run -- the third
        // package in three days to be published and listed nowhere.
        'fancy-flow-mcp' => ['group' => 'tooling', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'fancy-flow-mcp-js' => ['group' => 'tooling', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        // Data grid. Published since 0.2.0 and registered nowhere until now --
        // see the row below for how a half-finished fix produced that.
        'fancy-grid' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#0ea5e9'],
        // The Laravel LLM layer the kit builds on -- a maintained fork.
        'prism' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-harness' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-human-plus' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-mcp' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-opentelemetry' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-perplexity' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-workspace' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-memory' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-graph' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-browser' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#a855f7'],
        'prism-acp' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#a855f7'],
        // A Word-document subagent for prism-harness, writing through last-word.
        'prism-agent-docs' => ['group' => 'platform', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#a855f7'],
        // Published and registered nowhere until the 2026-10-27 catalog audit;
        // each moved here from PLANNED, which still described them as unstarted.
        'fancy-expr' => ['group' => 'tooling', 'ecosystem' => 'polyglot', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'fancy-template' => ['group' => 'documents', 'ecosystem' => 'polyglot', 'kind' => 'headless', 'accent' => '#2563eb'],
        'change-council' => ['group' => 'tooling', 'ecosystem' => 'php', 'kind' => 'headless', 'accent' => '#14b8a6'],
        // Planned 2026-10-28, PHP leg released at 0.1.0. `polyglot` since the
        // TypeScript leg reached npm at 0.2.0 (2026-12-23): the ecosystem badge
        // is a claim about installs, and there are now two.
        'fancy-formula' => ['group' => 'documents', 'ecosystem' => 'polyglot', 'kind' => 'headless', 'accent' => '#16a34a'],
        // Polyglot single-file client.
        'mcp-relay-client' => ['group' => 'tooling', 'ecosystem' => 'polyglot', 'kind' => 'headless', 'accent' => '#22c55e'],
        // Cross-language conformance fixtures -- parity as a test result.
        'fancy-conformance' => ['group' => 'tooling', 'ecosystem' => 'polyglot', 'kind' => 'headless', 'accent' => '#14b8a6'],
        // Suite-aware development diagnostics for React applications.
        'fancy-devtools' => ['group' => 'tooling', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#8b5cf6'],
        // Connector runtime. The installable connectors are generated per
        // provider by Weaver and listed through connectors.json, not here; the
        // vendored `fancy-connectors` catalogue was never published and was
        // retired on 2026-09-14.
        'fancy-connector-core' => ['group' => 'platform', 'ecosystem' => 'polyglot', 'kind' => 'headless', 'accent' => '#f97316'],
        // Trading.
        'fancy-trading-js' => ['group' => 'commerce', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#22c55e'],
        // `kind` was 'react', which is not one of ui|bridge|headless|block.
        // It never failed because HIDDEN excluded this package from the merged
        // catalogue that validates the field -- so the error sat waiting for the
        // publish that removes it from HIDDEN. A HIDDEN package's metadata is
        // NOT validated, which makes hiding a way to bank a latent failure.
        // That publish happened on 2026-08-27 and the field is now validated.
        'fancy-trading-ui' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#22c55e'],
        'fancy-pty' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'fancy-ws' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#0284c7'],
        // Phone apps. Its components cannot render in a browser, so it lists as a
        // companion with install steps, not with live previews.
        'react-native-fancy' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#8b5cf6'],
        'fancy-sockets' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#0284c7'],
        // Onboarding.
        'fancy-walkthrough' => ['group' => 'surfaces', 'ecosystem' => 'ts', 'kind' => 'ui', 'accent' => '#6366f1'],
        // Python backends -- each the third runtime of an existing pair.
        'fancy-flow-py' => ['group' => 'surfaces', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'fancy-inertia-server' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'fancy-inertia-server-js' => ['group' => 'platform', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'fancy-service-token-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#475569'],
        'fancy-http-guard-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#b91c1c'],
        'fancy-features-py' => ['group' => 'platform', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#f59e0b'],
        'fancy-fun-lab-py' => ['group' => 'commerce', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#f43f5e'],
        'fancy-catalog-py' => ['group' => 'commerce', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#0ea5e9'],
        'holy-sheet-py' => ['group' => 'documents', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#16a34a'],
        'dark-slide-py' => ['group' => 'documents', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#dc2626'],
        'last-word-py' => ['group' => 'documents', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#2563eb'],
        'fine-print-py' => ['group' => 'documents', 'ecosystem' => 'py', 'kind' => 'headless', 'accent' => '#e11d48'],
    ];

    /** Fallback classification for any slug missing from {@see META}. */
    private const META_FALLBACK = ['group' => 'tooling', 'ecosystem' => 'ts', 'kind' => 'headless', 'accent' => '#8b5cf6'];

    /**
     * Stamp a package definition with its design classification
     * (group / accent / ecosystem / kind). Hand-set values on the entry win
     * over {@see META}; META wins over {@see META_FALLBACK}.
     *
     * @param  array<string, mixed>  $pkg
     * @return array<string, mixed>
     */
    private static function classify(array $pkg): array
    {
        $meta = self::META[$pkg['slug'] ?? ''] ?? self::META_FALLBACK;

        return $pkg + $meta;
    }

    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return self::visible(self::allRows());
    }

    /**
     * Every featured package, {@see HIDDEN} INCLUDED.
     *
     * For release tooling only — never a public surface. `kit:status` needs it
     * because hiding and not-existing are different states and the command's
     * whole job is to tell them apart: a built-but-unpublished package is
     * hidden from the grid ON PURPOSE, and reading `all()` there would have
     * dropped it from the one report that exists to surface it.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function allRows(): array
    {
        return array_map(self::classify(...), [
            self::reactFancy(),
            self::fancyWhiteboard(),
            self::fancyArtboard(),
            self::fancyFlow(),
            self::fancySheets(),
            self::fancyDocs(),
            self::fancySlides(),
            self::fancyCode(),
            self::catalogFms(),
            self::fancyTerm(),
            self::fancyTui(),
            self::fancyDiff(),
            self::fancyPixel(),
            self::fancyEcharts(),
            self::fancyMlmUi(),
            self::fancyFunLabUi(),
            self::fancyComplianceUi(),
            self::fancyPasskeysUi(),
            self::lastWordUi(),
            self::fancyTemplateUi(),
            self::laravelCourses(),
            self::classroom(),
            self::teachersAid(),
            self::teachersAidUi(),
            self::laravelJobs(),
            self::jobBoard(),
            self::fancyGitUi(),
            self::fancyXFilesUi(),
            self::fancyScreens(),
            self::fancy3d(),
            self::fancy3dBabylon(),
            self::fancy3dThree(),
            self::fancyGraph(),
            self::fancyMap(),
            self::agentIntegrations(),
            self::fancyInertia(),
            self::fancyPwa(),
            self::fancyWhatsNew(),
            self::fancyMotion(),
            self::fancyDevtools(),
            self::fancyCmsUi(),
        ]);
    }

    /**
     * Drop any {@see HIDDEN} (unreleased / preview) packages from a list.
     *
     * @param  array<int, array<string, mixed>>  $packages
     * @return array<int, array<string, mixed>>
     */
    private static function visible(array $packages): array
    {
        return self::withoutHidden($packages, self::HIDDEN);
    }

    /**
     * Drop the given hidden slugs from a list — the filter {@see visible()} applies.
     *
     * Public so the filter can be exercised with a slug hidden FOR THE TEST.
     * `HIDDEN` is usually empty, and a test that only loops over it asserts
     * nothing and passes, which is what `PackageStatusTest` did until PHPUnit
     * flagged it risky.
     *
     * @param  array<int, array<string, mixed>>  $packages
     * @param  list<string>  $hidden
     * @return array<int, array<string, mixed>>
     */
    public static function withoutHidden(array $packages, array $hidden): array
    {
        return array_values(array_filter(
            $packages,
            static fn (array $p): bool => ! in_array($p['slug'] ?? null, $hidden, true),
        ));
    }

    /**
     * The no-UI half of the catalog — headless deps developed alongside the
     * Fancy Dev Kit. holy-sheet + dark-slide are the agentic document writers
     * (xlsx / pptx); the laravel-* trio are composer deps the sandbox develops
     * against. None render a UI surface, so they live in a footnote section on
     * /packages rather than the main component grid; no per-package detail
     * page is generated.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function companions(): array
    {
        return self::visible(self::companionRows());
    }

    /**
     * Every companion package, {@see HIDDEN} included. See {@see allRows()}.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function companionRows(): array
    {
        return array_map(self::classify(...), [
            [
                'slug' => 'holy-sheet',
                'name' => 'particle-academy/holy-sheet',
                'tagline' => 'PHP 8.4+ xlsx writer for agentic document creation. Headless — top-level Agent write/describe/lint API, optional Laravel adapter.',
                'composer' => 'particle-academy/holy-sheet',
                'repo' => 'Particle-Academy/holy-sheet',
                'packagist' => 'particle-academy/holy-sheet',
                'language' => 'PHP',
            ],
            [
                'slug' => 'dark-slide',
                'name' => 'particle-academy/dark-slide',
                'tagline' => 'PHP 8.4+ pptx writer/reader for agentic deck creation — markdown headings, highlighted code, tables, gradients, high-fidelity reader. Sister to holy-sheet.',
                'composer' => 'particle-academy/dark-slide',
                'repo' => 'Particle-Academy/dark-slide',
                'packagist' => 'particle-academy/dark-slide',
                'language' => 'PHP',
            ],
            [
                'slug' => 'last-word',
                'name' => 'particle-academy/last-word',
                'tagline' => 'PHP 8.4+ docx writer/reader for agentic word-processing documents — a JSON Doc model (headings / styled runs / nested lists / tables / code / quotes / images), markdown bridges both ways, and Agent read/write/describe. Sister to holy-sheet (xlsx) and dark-slide (pptx).',
                'composer' => 'particle-academy/last-word',
                'repo' => 'Particle-Academy/last-word',
                'packagist' => 'particle-academy/last-word',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fine-print',
                'name' => 'particle-academy/fine-print',
                'tagline' => 'Pure-PHP PDF reader, writer and page renderer for agents, with guarded reads, active-content reporting and bounded input handling. Optional Laravel routes serve private watermarked PNG pages behind the app\'s own authorisation.',
                'composer' => 'particle-academy/fine-print',
                'repo' => 'Particle-Academy/fine-print',
                'packagist' => 'particle-academy/fine-print',
                'language' => 'PHP',
            ],
            // E-signature (CC-fancy-0036 phase 1), released 2026-11-18.
            // Wording held to the plan's section 10: designed to support simple
            // electronic signatures, never a legal guarantee.
            [
                'slug' => 'fancy-sign',
                'name' => 'particle-academy/fancy-sign',
                'tagline' => 'E-signature for Laravel and PHP, designed to support simple electronic signatures (SES): envelopes and signers with no accounts, an email one-time code to view and a fresh one to accept, consent and intent captured as hashes, signature, initials and date fields with a generated final signature page and optional per-page initials an organisation admin turns on, a per-envelope hash-chained audit trail of every view and sign event, a final PDF that keeps the as-sent bytes as a prefix, an Ed25519-sealed completion record and a certificate of completion, and a verifier that names each failure. Standard library only; PDF by fine-print. Have it reviewed by a lawyer before relying on it.',
                'composer' => 'particle-academy/fancy-sign',
                'repo' => 'Particle-Academy/fancy-sign-php',
                'packagist' => 'particle-academy/fancy-sign',
                'language' => 'PHP',
                'pairs' => ['fancy-sign-ui', 'fine-print'],
            ],
            [
                'slug' => 'fancy-sign-ui',
                'name' => '@particle-academy/fancy-sign-ui',
                'tagline' => 'React surfaces for fancy-sign, built from react-fancy, for simple electronic signatures: the signer ceremony (email code, consent, document with per-page view reports, signature pad, a fresh code to sign, or decline), the organisation admin\'s per-page switch, envelope setup with staged send and void, the timeline with browser-reported events labelled, the certificate of completion and a verifier. Controlled, with stable data-fancy-sign-* handles; an agent can manage an envelope and can never sign one. A React-free client on ./client.',
                'npm' => '@particle-academy/fancy-sign-ui',
                'repo' => 'Particle-Academy/fancy-sign-ui',
                'language' => 'TypeScript',
                'pairs' => ['fancy-sign'],
            ],
            [
                'slug' => 'fancy-hash-chain',
                'name' => 'particle-academy/fancy-hash-chain',
                'tagline' => 'Tamper-evident record chains for PHP: one byte-exact JSON form, a SHA-256 hash that links each record to the one before it, and a streaming check that names the first record that was changed, removed or put out of order. Two classes, no framework and no dependencies. Your app keeps the storage and decides which fields are hashed. It checks the records you give it, so keep the last hash somewhere else to notice missing newest records.',
                'composer' => 'particle-academy/fancy-hash-chain',
                'repo' => 'Particle-Academy/fancy-hash-chain',
                'packagist' => 'particle-academy/fancy-hash-chain',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-audit-log',
                'name' => 'particle-academy/fancy-audit-log',
                'tagline' => 'An append-only audit log for Laravel: who did what, to what, for which tenant, and whether it worked. One hash chain per tenant with scheduled verification, personal values that can be erased without breaking the chain, redaction, agents named with the person they act for, and reads refused until the app says who may read.',
                'composer' => 'particle-academy/fancy-audit-log',
                'repo' => 'Particle-Academy/fancy-audit-log',
                'packagist' => 'particle-academy/fancy-audit-log',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-qr',
                'name' => 'particle-academy/fancy-qr',
                'tagline' => 'QR codes on the server, as SVG and PNG, in pure PHP with zero runtime dependencies. A port of react-fancy\'s own QrCode encoder, so the server and the browser draw the same symbol for the same input; a printable page goes through fine-print.',
                'composer' => 'particle-academy/fancy-qr',
                'repo' => 'Particle-Academy/fancy-qr',
                'packagist' => 'particle-academy/fancy-qr',
                'language' => 'PHP',
            ],
            [
                'slug' => 'last-word-js',
                'name' => '@particle-academy/last-word',
                'tagline' => 'Node/TS mirror of particle-academy/last-word — zero-dependency, isomorphic docx writer/reader with the same JSON Doc model + markdown bridges, so react-fancy Editor consumers round-trip Word files without a mammoth/turndown/docx converter sandwich. Headless; no UI.',
                'npm' => '@particle-academy/last-word',
                'repo' => 'Particle-Academy/last-word-js',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'laravel-catalog',
                'name' => 'particle-academy/laravel-catalog',
                'tagline' => 'Stripe catalog (Products + Prices) via a facade API. Used by the sandbox for the demo storefront.',
                'composer' => 'particle-academy/laravel-catalog',
                'repo' => 'Particle-Academy/laravel-catalog',
                'packagist' => 'particle-academy/laravel-catalog',
                'language' => 'PHP',
            ],
            [
                'slug' => 'laravel-fms',
                'name' => 'particle-academy/laravel-fms',
                'tagline' => 'Feature Management System — gate features, access and metered quotas in ANY Laravel app. Gate / policy / config / registry strategies. Standalone: laravel-catalog depends on FMS, never the reverse.',
                'composer' => 'particle-academy/laravel-fms',
                'repo' => 'Particle-Academy/laravel-feature-management-system',
                'packagist' => 'particle-academy/laravel-fms',
                'language' => 'PHP',
            ],
            [
                'slug' => 'laravel-fun-lab',
                'name' => 'particle-academy/laravel-fun-lab',
                'tagline' => 'Analytics-driven gamification — XP, achievements, prizes, and leaderboards. Powers the sandbox\'s engagement economy.',
                'composer' => 'particle-academy/laravel-fun-lab',
                'repo' => 'Particle-Academy/laravel-fun-lab',
                'packagist' => 'particle-academy/laravel-fun-lab',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-fun-lab-js',
                'name' => '@particle-academy/fancy-fun-lab',
                'tagline' => 'Node/TS twin of laravel-fun-lab: XP to gamed metrics, levels and weighted level groups, achievements, prizes with inventory, leaderboards and an event log with analytics, held to the PHP engine by the shared fun-lab/* tables. In-memory and node:sqlite stores (the Laravel table layout), zero runtime dependencies.',
                'npm' => '@particle-academy/fancy-fun-lab',
                'repo' => 'Particle-Academy/fancy-fun-lab-js',
                'language' => 'TypeScript',
                'pairs' => ['fancy-fun-lab-ui'],
            ],
            [
                'slug' => 'fancy-fun-lab-py',
                'name' => 'fancy-fun-lab',
                'tagline' => 'Python twin of laravel-fun-lab: the same gamification engine and the same fun-lab/* tables, on an in-memory store or the standard library\'s sqlite3 in the Laravel table layout. Zero runtime dependencies.',
                'pypi' => 'fancy-fun-lab',
                'repo' => 'Particle-Academy/fancy-fun-lab-py',
                'language' => 'Python',
                'pairs' => ['fancy-fun-lab-ui'],
            ],
            [
                'slug' => 'fancy-compliance',
                'name' => 'particle-academy/fancy-compliance',
                'tagline' => 'Consent for Laravel: host-defined categories, an append-only consent ledger per user and per guest (no IP address, no user agent), withdrawal, re-consent on a new policy version, a server gate other packages check before they collect, a consent history, and self-service data export and staged account deletion that stay off until the app switches them on. Headless; pairs with @particle-academy/fancy-compliance-ui.',
                'composer' => 'particle-academy/fancy-compliance',
                'repo' => 'Particle-Academy/fancy-compliance',
                'packagist' => 'particle-academy/fancy-compliance',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-captcha',
                'name' => 'particle-academy/fancy-captcha',
                'tagline' => 'Bot protection for Laravel forms behind one Verifier contract: a built-in mode (honeypot, signed render time, optional single-use proof-of-work) with no keys and no network, plus Turnstile, reCAPTCHA and hCaptcha drivers over plain HTTP, no SDKs. Fails closed once configured. Pairs with @particle-academy/fancy-captcha-ui.',
                'composer' => 'particle-academy/fancy-captcha',
                'repo' => 'Particle-Academy/fancy-captcha',
                'packagist' => 'particle-academy/fancy-captcha',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-service-token',
                'name' => 'particle-academy/fancy-service-token',
                'tagline' => 'Service tokens from a Laravel app to its Python or Node sidecar: a short-lived HMAC-SHA256 token (audience, issuer, expiry, the caller\'s request id, a nonce) on every outgoing request via Http::withServiceToken(), plus a verifier held to the same shared fixtures. Standard library only, no JWT library. Pairs with fancy-service-token (PyPI) and @particle-academy/fancy-service-token.',
                'composer' => 'particle-academy/fancy-service-token',
                'repo' => 'Particle-Academy/fancy-service-token',
                'packagist' => 'particle-academy/fancy-service-token',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-service-token-py',
                'name' => 'fancy-service-token',
                'tagline' => 'Verify Fancy service tokens in a Python sidecar: a framework-free verifier plus ASGI middleware for Starlette and FastAPI that refuses a request before its body is read and hands the verified request id to handlers and logs. Standard library only. Pairs with particle-academy/fancy-service-token.',
                'pypi' => 'fancy-service-token',
                'repo' => 'Particle-Academy/fancy-service-token-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'fancy-service-token-js',
                'name' => '@particle-academy/fancy-service-token',
                'tagline' => 'Verify Fancy service tokens in a Node sidecar: the same fst1 verifier as the Python leg, with a connect-style middleware that refuses before the body is read. node:crypto only, zero runtime dependencies. Pairs with particle-academy/fancy-service-token.',
                'npm' => '@particle-academy/fancy-service-token',
                'repo' => 'Particle-Academy/fancy-service-token-js',
                'language' => 'TypeScript',
            ],
            // Live on Packagist (v0.2.0) while PLANNED still called it
            // unpublished; found by `kit:catalog-drift`, 2026-12-21.
            [
                'slug' => 'fancy-http-guard',
                'name' => 'particle-academy/fancy-http-guard',
                'tagline' => 'Request guards for Laravel, checked before the body is parsed: body size, nesting depth, list length and finite numbers only, every limit configurable per route, plus workbook row, column and cell caps read through holy-sheet. Every JSON error is one envelope with a request id, and a normaliser reads the errors your HTTP client receives. No third-party runtime dependency. Pairs with fancy-http-guard (PyPI) and @particle-academy/fancy-http-errors.',
                'composer' => 'particle-academy/fancy-http-guard',
                'repo' => 'Particle-Academy/fancy-http-guard',
                'packagist' => 'particle-academy/fancy-http-guard',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-http-guard-py',
                'name' => 'fancy-http-guard',
                'tagline' => 'Request guards for Starlette and FastAPI, checked before the body is parsed: body size, list length and nesting depth, finite numbers only, every limit configurable per route. Errors render as the one Fancy error envelope with the request id. Pure ASGI, zero runtime dependencies. Pairs with particle-academy/fancy-http-guard and @particle-academy/fancy-http-errors.',
                'pypi' => 'fancy-http-guard',
                'repo' => 'Particle-Academy/fancy-http-guard-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'fancy-http-errors',
                'name' => '@particle-academy/fancy-http-errors',
                'tagline' => 'Turn any error response into one sentence for the UI: the Fancy error envelope, FastAPI details and 422 lists, Laravel validation, or an HTML proxy page, never echoing 5xx text. Field errors, retry-after and the request id come out in one shape. Zero runtime dependencies, no React.',
                'npm' => '@particle-academy/fancy-http-errors',
                'repo' => 'Particle-Academy/fancy-http-errors',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-captcha-ui',
                'name' => '@particle-academy/fancy-captcha-ui',
                'tagline' => 'One React captcha component for every fancy-captcha driver, built from react-fancy: built-in mode by default, Turnstile, reCAPTCHA v2/v3 and hCaptcha scripts loaded lazily, proof-of-work in a Web Worker, single-use tokens reset on submit. Pairs with particle-academy/fancy-captcha.',
                'npm' => '@particle-academy/fancy-captcha-ui',
                'repo' => 'Particle-Academy/fancy-captcha-ui',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-mlm',
                'name' => 'particle-academy/fancy-mlm',
                'tagline' => 'Framework-agnostic multi-level referral / network-marketing engine — configurable unilevel / binary / matrix downlines, level decay + tier multipliers, dynamic compression. Pure-PHP core with an optional Laravel bridge + fun-lab / catalog / fms integration. Headless; pairs with @particle-academy/fancy-mlm-ui.',
                'composer' => 'particle-academy/fancy-mlm',
                'repo' => 'Particle-Academy/fancy-mlm-php',
                'packagist' => 'particle-academy/fancy-mlm',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-mlm-js',
                'name' => '@particle-academy/fancy-mlm',
                'tagline' => 'Node/TS mirror of particle-academy/fancy-mlm — the same CompensationPlan JSON + unilevel / binary / matrix trees yield identical rewards, isomorphic (browser or Node). Headless; no UI.',
                'npm' => '@particle-academy/fancy-mlm',
                'repo' => 'Particle-Academy/fancy-mlm-js',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-mlm-py',
                'name' => 'fancy-mlm',
                'tagline' => 'Python twin of fancy-mlm — compensation plans that pay up unilevel, binary and matrix trees, plus referral codes, scan logging and permanent, audited sponsor attribution. One plan JSON pays the same rewards as the PHP and Node packages. Standard library only. Headless; no UI.',
                'pypi' => 'fancy-mlm',
                'repo' => 'Particle-Academy/fancy-mlm-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'fancy-passkeys',
                'name' => 'particle-academy/fancy-passkeys',
                'tagline' => 'Passkey (WebAuthn) login for PHP — registration + authentication ceremonies, discoverable (usernameless) credentials, single-use server-side challenges, clone detection via the signature counter, and a Laravel bridge that augments Fortify rather than replacing it. A thin wrapper over web-auth/webauthn-lib: no cryptography of our own. Headless; pairs with @particle-academy/fancy-passkeys-ui.',
                'composer' => 'particle-academy/fancy-passkeys',
                'repo' => 'Particle-Academy/fancy-passkeys-php',
                'packagist' => 'particle-academy/fancy-passkeys',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-passkeys-py',
                'name' => 'fancy-passkeys',
                'tagline' => 'Passkey (WebAuthn) sign-in for any Python web app: registration, sign-in and management with one call per route, single-use challenges, stored credentials with in-memory and SQLite stores, and answers that never reveal who has an account. The same JSON as the PHP and Node packages, so one React UI works against any of them. All verification is done by Yubico python-fido2; no cryptography of our own.',
                'pypi' => 'fancy-passkeys',
                'repo' => 'Particle-Academy/fancy-passkeys-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'fancy-passkeys-js',
                'name' => '@particle-academy/fancy-passkeys',
                'tagline' => 'Node/TS mirror of particle-academy/fancy-passkeys — the same four-endpoint wire contract, byte-compatible options payloads (pinned by shared fixtures), and the same challenge / counter / redaction policy, so one React UI works against either backend. Wraps @simplewebauthn/server. Headless; framework-free with a dependency-free HTTP adapter.',
                'npm' => '@particle-academy/fancy-passkeys',
                'repo' => 'Particle-Academy/fancy-passkeys-js',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-cowork',
                'name' => 'particle-academy/fancy-cowork',
                'tagline' => 'Generic human co-work sessions for Laravel: one person driving another\'s view, several sharing one space, a support rep activating an anonymous visitor\'s request, editors on different pages of one document. Per-participant views with follow and drive, a server intent pipeline with pluggable middleware and a minimal default set, channel auth and audit events. Identity, membership and permissions come only from host resolvers, and nothing is allowed until the host configures them. No chat. Headless; the client side is in agent-integrations.',
                'composer' => 'particle-academy/fancy-cowork',
                'repo' => 'Particle-Academy/fancy-cowork-php',
                'packagist' => 'particle-academy/fancy-cowork',
                'language' => 'PHP',
                'pairs' => ['agent-integrations'],
            ],
            [
                'slug' => 'fancy-cowork-py',
                'name' => 'fancy-cowork',
                'tagline' => 'Python twin of particle-academy/fancy-cowork: co-working sessions where people and agents share one live UI through intents your server checks first. The same host contracts and wire format as the PHP and Node packages. Default deny, no chat, standard library only, no web framework required.',
                'pypi' => 'fancy-cowork',
                'repo' => 'Particle-Academy/fancy-cowork-py',
                'language' => 'Python',
                'pairs' => ['agent-integrations'],
            ],
            [
                'slug' => 'fancy-cowork-js',
                'name' => '@particle-academy/fancy-cowork',
                'tagline' => 'Node/TS twin of particle-academy/fancy-cowork: the same host contracts, intent pipeline and wire contract, held to the PHP leg by shared fixtures, with a storage-adapter interface and no ORM. Default deny, no chat, zero runtime dependencies.',
                'npm' => '@particle-academy/fancy-cowork',
                'repo' => 'Particle-Academy/fancy-cowork-js',
                'language' => 'TypeScript',
                'pairs' => ['agent-integrations'],
            ],
            // Agent chat on Prism Harness (CC-fancy-0042). Published 2026-11-16
            // and listed here the day after; fancy-chat-prism-php was merged
            // into fancy-chat-php 0.2.0 and is abandoned on Packagist in its
            // favour, which `kit:catalog-drift` reads and reports as skipped.
            // fancy-chat-ui has no component pages yet, so it lists as an install
            // row, like fancy-captcha-ui.
            [
                'slug' => 'fancy-chat-php',
                'name' => 'particle-academy/fancy-chat-php',
                'tagline' => 'Agent chat for Laravel, built on Prism Harness: every turn runs on a Harness session (streamed approvals, host-resolved attachments) and is served as an append-only thread log with an atomic, gapless seq, over SSE with a long-poll fallback and resumable replay. The turn machine, staged writes, typed approvals and decision endpoints that accept human actors only. Optional knowledge explorer on prism-graph. Speaks the @particle-academy/fancy-chat-js contract, held to it by shared fixtures; pairs with @particle-academy/fancy-chat-ui.',
                'composer' => 'particle-academy/fancy-chat-php',
                'repo' => 'Particle-Academy/fancy-chat-php',
                'packagist' => 'particle-academy/fancy-chat-php',
                'language' => 'PHP',
                'pairs' => ['fancy-chat-js', 'fancy-chat-ui'],
            ],
            [
                'slug' => 'fancy-chat-js',
                'name' => '@particle-academy/fancy-chat-js',
                'tagline' => 'The agent chat wire contract: the thread log fancy-chat-php projects Prism Harness runs into. Run, turn, message and human-in-the-loop events with a gapless per-thread seq and resumable replay, typed message parts, the turn-state machine, delivery states, the agent status vocabulary and a pure thread projection. Zero runtime dependencies and isomorphic, so the UI reads it in the browser. Held to particle-academy/fancy-chat-php by shared conformance fixtures.',
                'npm' => '@particle-academy/fancy-chat-js',
                'repo' => 'Particle-Academy/fancy-chat-js',
                'language' => 'TypeScript',
                'pairs' => ['fancy-chat-php', 'fancy-chat-ui'],
            ],
            [
                'slug' => 'fancy-chat-py',
                'name' => 'fancy-chat-core',
                'tagline' => 'The agent chat server in Python: durable threads, streamed turns that resume after a dropped connection, and approvals only a person can give, denied by default. Speaks the same wire contract as fancy-chat-php, so fancy-chat-ui works against it unchanged. You bring the agent. In-memory and SQLite stores, and an ASGI app to mount in Starlette or FastAPI. Standard library only. Install fancy-chat-core; import fancy_chat.',
                'pypi' => 'fancy-chat-core',
                'repo' => 'Particle-Academy/fancy-chat-py',
                'language' => 'Python',
                'pairs' => ['fancy-chat-php', 'fancy-chat-js', 'fancy-chat-ui'],
            ],
            [
                'slug' => 'fancy-chat-ui',
                'name' => '@particle-academy/fancy-chat-ui',
                'tagline' => 'React agent chat surfaces on Prism, built from react-fancy: useAgentThread (resumable SSE with a long-poll fallback over the fancy-chat-js thread log), AgentThread, AgentComposer with attachments, activity rows, and the human-in-the-loop set (ApprovalCard, QuestionForm). Controlled, with stable data-fancy-chat-* handles; decisions stay with the human. Optional charts on fancy-echarts and a knowledge explorer on prism-graph. Pairs with particle-academy/fancy-chat-php.',
                'npm' => '@particle-academy/fancy-chat-ui',
                'repo' => 'Particle-Academy/fancy-chat-ui',
                'language' => 'TypeScript',
                'pairs' => ['fancy-chat-php', 'fancy-chat-js'],
            ],
            [
                'slug' => 'fancy-git',
                'name' => 'particle-academy/fancy-git',
                'tagline' => 'Framework-agnostic PHP Git engine with normalized provider contracts and proposal-first mutations.',
                'composer' => 'particle-academy/fancy-git',
                'repo' => 'Particle-Academy/fancy-git-php',
                'packagist' => 'particle-academy/fancy-git',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-git-js',
                'name' => '@particle-academy/fancy-git',
                'tagline' => 'Node/TypeScript Git engine and normalized GitHub, GitLab, and Bitbucket provider contracts.',
                'npm' => '@particle-academy/fancy-git',
                'repo' => 'Particle-Academy/fancy-git-js',
                'language' => 'TypeScript',
            ],
            // PyPI refuses `fancy-git` as too similar to an unrelated `fancygit`,
            // so the distribution is `fancy-git-core` and the import `fancy_git`.
            [
                'slug' => 'fancy-git-py',
                'name' => 'fancy-git-core',
                'tagline' => 'Python twin of fancy-git — headless Git over the installed git binary: status, log, diff and branches, every write available as a proposal before it runs, credentials redacted from errors, and one normalized contract for hosted providers. Standard library only. Install fancy-git-core; import fancy_git.',
                'pypi' => 'fancy-git-core',
                'repo' => 'Particle-Academy/fancy-git-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'fancy-audio',
                'name' => 'fancy-audio',
                'tagline' => 'Live audio input and analysis for the browser: microphone, file, media element, tab and stream sources, with spectrum, loudness, onsets, tempo and chroma as signals you read each frame. Includes a modulation layer and a React hook.',
                'npm' => '@particle-academy/fancy-audio',
                'repo' => 'Particle-Academy/fancy-audio',
                'language' => 'TypeScript',
            ],
            // Git provider adapters — one PHP + Node mirror per host, plugged
            // into the fancy-git engine's normalized provider contract.
            [
                'slug' => 'fancy-git-github-php',
                'name' => 'particle-academy/fancy-git-github',
                'tagline' => 'GitHub.com and GitHub Enterprise adapter for particle-academy/fancy-git.',
                'composer' => 'particle-academy/fancy-git-github',
                'repo' => 'Particle-Academy/fancy-git-github-php',
                'packagist' => 'particle-academy/fancy-git-github',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-git-github-js',
                'name' => '@particle-academy/fancy-git-github',
                'tagline' => 'GitHub.com and GitHub Enterprise adapter for @particle-academy/fancy-git.',
                'npm' => '@particle-academy/fancy-git-github',
                'repo' => 'Particle-Academy/fancy-git-github-js',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-git-github-py',
                'name' => 'fancy-git-github',
                'tagline' => 'GitHub.com and GitHub Enterprise adapter for fancy-git-core. Python, standard library only.',
                'pypi' => 'fancy-git-github',
                'repo' => 'Particle-Academy/fancy-git-github-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'fancy-git-gitlab-php',
                'name' => 'particle-academy/fancy-git-gitlab',
                'tagline' => 'GitLab.com and Self-Managed adapter for particle-academy/fancy-git.',
                'composer' => 'particle-academy/fancy-git-gitlab',
                'repo' => 'Particle-Academy/fancy-git-gitlab-php',
                'packagist' => 'particle-academy/fancy-git-gitlab',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-git-gitlab-js',
                'name' => '@particle-academy/fancy-git-gitlab',
                'tagline' => 'GitLab.com and GitLab Self-Managed adapter for @particle-academy/fancy-git.',
                'npm' => '@particle-academy/fancy-git-gitlab',
                'repo' => 'Particle-Academy/fancy-git-gitlab-js',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-git-gitlab-py',
                'name' => 'fancy-git-gitlab',
                'tagline' => 'GitLab.com and Self-Managed adapter for fancy-git-core. Python, standard library only.',
                'pypi' => 'fancy-git-gitlab',
                'repo' => 'Particle-Academy/fancy-git-gitlab-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'fancy-git-bitbucket-php',
                'name' => 'particle-academy/fancy-git-bitbucket',
                'tagline' => 'Bitbucket Cloud adapter for particle-academy/fancy-git.',
                'composer' => 'particle-academy/fancy-git-bitbucket',
                'repo' => 'Particle-Academy/fancy-git-bitbucket-php',
                'packagist' => 'particle-academy/fancy-git-bitbucket',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-git-bitbucket-js',
                'name' => '@particle-academy/fancy-git-bitbucket',
                'tagline' => 'Bitbucket Cloud adapter for @particle-academy/fancy-git.',
                'npm' => '@particle-academy/fancy-git-bitbucket',
                'repo' => 'Particle-Academy/fancy-git-bitbucket-js',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-git-bitbucket-py',
                'name' => 'fancy-git-bitbucket',
                'tagline' => 'Bitbucket Cloud adapter for fancy-git-core. Python, standard library only.',
                'pypi' => 'fancy-git-bitbucket',
                'repo' => 'Particle-Academy/fancy-git-bitbucket-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'fancy-flow-php',
                'name' => 'particle-academy/fancy-flow-php',
                'tagline' => 'PHP runtime for fancy-flow workflow graphs — the framework-free twin of @particle-academy/fancy-flow\'s engine. Same WorkflowSchema JSON in, same outputs out; author in <FlowEditor>, run on PHP. Adds a Laravel layer: queued durable runs with resume-from-checkpoint, human approval + user_input pauses, and an agent node. Headless; no UI.',
                'composer' => 'particle-academy/fancy-flow-php',
                'repo' => 'Particle-Academy/fancy-flow-php',
                'packagist' => 'particle-academy/fancy-flow-php',
                'language' => 'PHP',
                'pairs' => ['fancy-flow'],
            ],
            [
                'slug' => 'fancy-cf-relay',
                'name' => '@particle-academy/fancy-cf-relay',
                'tagline' => 'CDN-safe browser relay channel for agent-integrations\' RelayTransport. Adaptive SSE↔long-poll with Cloudflare detection, so the MCP relay survives a Cloudflare/HTTP-3 edge that resets long-lived SSE streams. Zero runtime deps.',
                'npm' => '@particle-academy/fancy-cf-relay',
                'repo' => 'Particle-Academy/fancy-cf-relay',
                'language' => 'TypeScript',
                'pairs' => ['agent-integrations'],
            ],
            [
                'slug' => 'fancy-schema',
                'name' => '@particle-academy/fancy-schema',
                'tagline' => 'Zero-dependency JSON Schema Draft 2020-12 validator for TypeScript: $ref / $defs, oneOf / anyOf / allOf, if / then / else, propertyNames, patternProperties, additionalProperties: false — with errors that name the document AND the failing path. Built because the kit authors Draft 2020-12 schemas (fancy-conformance ships three) and could not check its own.',
                'npm' => '@particle-academy/fancy-schema',
                'repo' => 'Particle-Academy/fancy-schema',
                'language' => 'TypeScript',
            ],
            // Moved from PLANNED on its 0.1.0 release (2026-11-25). The slug
            // keeps the -php suffix because `fancy-schema` is the TypeScript
            // package; the Packagist name has none.
            [
                'slug' => 'fancy-schema-php',
                'name' => 'particle-academy/fancy-schema',
                'tagline' => 'Zero-dependency, fail-closed JSON Schema 2020-12 validator for PHP, matching @particle-academy/fancy-schema and held to it by shared conformance tables. A keyword it does not implement, or a $ref it cannot resolve, throws instead of passing. Errors carry a JSON pointer and a stable code, and every limit is configurable.',
                'composer' => 'particle-academy/fancy-schema',
                'repo' => 'Particle-Academy/fancy-schema-php',
                'packagist' => 'particle-academy/fancy-schema',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-doc-commons',
                'name' => '@particle-academy/fancy-doc-commons',
                'tagline' => 'Shared pure core for the Fancy document/surface packages — the model an agent or human emits and edits. Flat node-tree + collab-safe fractional ordering, a typed op-spine contract (reduce + invert), an infinite-canvas primitive, and a surface-agnostic staged-write (accept/reject) model. Zero dependencies, no React.',
                'npm' => '@particle-academy/fancy-doc-commons',
                'repo' => 'Particle-Academy/fancy-doc-commons',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-heuristics',
                'name' => 'particle-academy/fancy-heuristics',
                'tagline' => 'End-user optimization, not search-engine optimization — human + agent interaction analytics for Laravel: event ingestion, focus heatmaps, and session/actor rollups, plus Fancy Pixel verification. Server side of fancy-pixel / fancy-heuristics-js.',
                'composer' => 'particle-academy/fancy-heuristics',
                'repo' => 'Particle-Academy/fancy-heuristics',
                'packagist' => 'particle-academy/fancy-heuristics',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-cms',
                'name' => 'particle-academy/fancy-cms',
                'tagline' => 'Laravel host + PHP page renderer for the Stages doc model: node tree → HTML with island hydration; backend pair of the fancy-cms-ui editor. Pre-1.0 — the API may still move between minors; issues at github.com/Particle-Academy/fancy-cms/issues.',
                'composer' => 'particle-academy/fancy-cms',
                'repo' => 'Particle-Academy/fancy-cms',
                'packagist' => 'particle-academy/fancy-cms',
                'language' => 'PHP',
            ],
            [
                'slug' => 'charlotte',
                'name' => 'particle-academy/charlotte',
                'tagline' => 'Charlotte: a headless website-builder agent kit for Laravel on prism-harness and fancy-cms. Agents edit DRAFTS (nothing publishes on a change), autonomy is your setting (full, or approve on save), invented and missing facts are caught in code, and an ordered event log long-polls behind any proxy, so you can build your own chat. Any Prism provider; cost telemetry optional. Pre-1.0.',
                'composer' => 'particle-academy/charlotte',
                'repo' => 'Particle-Academy/charlotte',
                'packagist' => 'particle-academy/charlotte',
                'language' => 'PHP',
                // Charlotte edits fancy-cms drafts; fancy-cms-ui is the editor a
                // person uses on the same documents.
                'pairs' => ['fancy-cms', 'fancy-cms-ui'],
            ],
            // A subagent package, like charlotte. On Packagist (v0.1.0) while
            // PLANNED still called it unpublished; found 2026-12-21.
            [
                'slug' => 'agent-flo',
                'name' => 'particle-academy/agent-flo',
                'tagline' => 'A headless subagent for Laravel apps built on prism-harness: it reads, diagnoses, authors and runs fancy-flow flows on behalf of a parent agent. Changes are proposals by default, approved by your own code, and run data is treated as hostile. Pre-1.0.',
                'composer' => 'particle-academy/agent-flo',
                'repo' => 'Particle-Academy/agent-flo',
                'packagist' => 'particle-academy/agent-flo',
                'language' => 'PHP',
                // The harness it runs on, the engine it drives and the authoring
                // tools it calls in process.
                'pairs' => ['prism-harness', 'fancy-flow-php', 'fancy-flow-mcp'],
            ],
            [
                'slug' => 'fancy-live',
                'name' => 'particle-academy/fancy-live',
                'tagline' => 'First-party realtime publishing: Pusher-protocol HTTP publish and private/presence channel authorization with zero runtime dependencies, plus an optional Laravel broadcaster. The browser half is fancy-query/socket. Pre-1.0.',
                'composer' => 'particle-academy/fancy-live',
                'repo' => 'Particle-Academy/fancy-live',
                'packagist' => 'particle-academy/fancy-live',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-seo',
                'name' => 'particle-academy/fancy-seo',
                'tagline' => 'Server-rendered SEO + crawlability for Laravel + Inertia — per-route meta / Open Graph / Twitter / JSON-LD on the first byte, dynamic sitemap.xml / robots.txt / llms.txt, and per-page Markdown. The PHP baseline that pairs with @particle-academy/fancy-inertia\'s <Seo>.',
                'composer' => 'particle-academy/fancy-seo',
                'repo' => 'Particle-Academy/fancy-seo',
                'packagist' => 'particle-academy/fancy-seo',
                'language' => 'PHP',
                'core' => true,
            ],
            [
                'slug' => 'fancy-seo-js',
                'name' => '@particle-academy/fancy-seo',
                'tagline' => 'Server-rendered SEO for a Node or edge app — title, meta, Open Graph, Twitter and JSON-LD tags in the first response, plus sitemap.xml and a Markdown mirror of each page, on strings and the Fetch API. TypeScript twin of the PHP fancy-seo; robots.txt and llms.txt come from @particle-academy/fancy-x-files. Zero runtime dependencies.',
                'npm' => '@particle-academy/fancy-seo',
                'repo' => 'Particle-Academy/fancy-seo-js',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-x-files',
                'name' => 'particle-academy/fancy-x-files',
                'tagline' => 'Well-known + agent-facing files for Laravel from one declarative registry — robots.txt, security.txt (RFC 9116), humans.txt, llms.txt, sitemap.xml, AGENTS — with a protect() guard that keeps private paths Disallowed for EVERY bot group (no per-bot leak).',
                'composer' => 'particle-academy/fancy-x-files',
                'repo' => 'Particle-Academy/fancy-x-files',
                'packagist' => 'particle-academy/fancy-x-files',
                'language' => 'PHP',
            ],
            [
                'slug' => 'fancy-x-files-js',
                'name' => '@particle-academy/fancy-x-files',
                'tagline' => 'Node/TS port of fancy-x-files — the same robots / security.txt / humans / llms / sitemap model, builders, and validators, isomorphic (browser or Node). Headless; no UI.',
                'npm' => '@particle-academy/fancy-x-files',
                'repo' => 'Particle-Academy/fancy-x-files-js',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-x-files-py',
                'name' => 'fancy-x-files',
                'tagline' => 'Python twin of fancy-x-files — robots.txt, security.txt, llms.txt, humans.txt, sitemap.xml and an ai.txt agent manifest, built in code and validated, with protect() covering every crawler group. Also reads another site\'s robots.txt, so your crawler can honour it. Standard library only. Headless; no UI.',
                'pypi' => 'fancy-x-files',
                'repo' => 'Particle-Academy/fancy-x-files-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'fancy-auto-common',
                'name' => '@particle-academy/fancy-auto-common',
                'tagline' => 'Shared Human+ primitives — AgentActivity events, presence, undo stacks, and effect helpers. Low-level plumbing reused across the kit; usually installed transitively.',
                'npm' => '@particle-academy/fancy-auto-common',
                'repo' => 'Particle-Academy/fancy-auto-common',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-brand-icons',
                'name' => '@particle-academy/fancy-brand-icons',
                'tagline' => 'Brand-icon addendum for react-fancy — your logos + curated CC0 third-party marks (GitHub, X, Slack, Stripe, …) layered on top of any active icon set, each registered as `<brand>-logo` (<Icon name="github-logo"/>), so a bare name stays the base icon set glyph. Zero runtime deps; tree-shakeable.',
                'npm' => '@particle-academy/fancy-brand-icons',
                'repo' => 'Particle-Academy/fancy-brand-icons',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'mcp-relay-client',
                'name' => 'mcp-relay-client',
                'tagline' => 'Super-lite, single-file MCP client (bash / Python / TS / Go) for connecting an agent to a session-based relay — drive any agent-integrations-hosted app (e.g. the Agent Playground) from your terminal. Download one file, or run the zero-install npx CLI; point it at a session URL.',
                'npm' => 'mcp-relay-client',
                'repo' => 'Particle-Academy/mcp-relay-client',
                'download' => 'curl -O https://raw.githubusercontent.com/Particle-Academy/mcp-relay-client/main/connect.sh',
                'language' => 'Polyglot (bash / Python / TS / Go)',
            ],
            // Headless TS packages — no UI surface, so they live here, not in the grid.
            [
                'slug' => 'fancy-query',
                'name' => '@particle-academy/fancy-query',
                'tagline' => 'Server-state for Inertia + Echo — a thin TanStack Query wrapper with Inertia hydration and Echo-driven cache invalidation. Hooks only, no UI.',
                'npm' => '@particle-academy/fancy-query',
                'repo' => 'Particle-Academy/fancy-query',
                'language' => 'TypeScript',
                'core' => true,
            ],
            // On npm (0.1.0) while PLANNED still said NOT YET STARTED; found
            // 2026-12-21. The runtime only: no kit component reads it yet, and
            // the tagline must not suggest that installing it translates the kit.
            [
                'slug' => 'fancy-i18n',
                'name' => '@particle-academy/fancy-i18n',
                'tagline' => 'The runtime label layer for React: English defaults beside each component, with your own strings and locale packs on top, in Laravel\'s message format, so one lang file works in __() on the server and in the browser. Laravel\'s plural rules, cached Intl formatters, typed keys and a missing-key hook. Zero runtime dependencies. Pre-1.0.',
                'npm' => '@particle-academy/fancy-i18n',
                'repo' => 'Particle-Academy/fancy-i18n',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'dark-slide-js',
                'name' => '@particle-academy/dark-slide',
                'tagline' => 'Node/TS port of dark-slide — pptx writer/reader for agentic decks, isomorphic (browser or Node). Headless Agent API; no UI.',
                'npm' => '@particle-academy/dark-slide',
                'repo' => 'Particle-Academy/dark-slide-js',
                'language' => 'TypeScript',
            ],
            // The Prism PORTS. Each language is its own package with its own
            // repo and its own release cadence, so each is its own entry --
            // the same shape as holy-sheet / holy-sheet-js / holy-sheet-py.
            //
            // Folding them into the PHP entry as extra `npm` / `pypi` fields
            // was tried first and is wrong: it makes the PHP package MENTION
            // npm without listing the TS package at all, so the ports stay
            // absent from /packages, kit:status and every MCP search.
            //
            // Nine TS ports, all published. Four Python ports were listed while
            // the other five 404'd on PyPI; those five then published and stayed
            // unlisted, with this comment still saying they did not exist, until
            // the 2026-10-27 catalog audit. `kit:catalog-drift` now asks PyPI
            // nightly instead of trusting a sentence. Plus the prism-mcp-server
            // pair (TS and Python; there is no PHP twin), the serving side of MCP.
            [
                'slug' => 'prism-ts',
                'name' => '@particle-academy/prism',
                'tagline' => 'Node/TS port of prism -- Unified text / structured / streaming across providers, with per-run spend attribution.',
                'npm' => '@particle-academy/prism',
                'repo' => 'Particle-Academy/prism-ts',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'prism-acp-ts',
                'name' => '@particle-academy/prism-acp',
                'tagline' => 'Agent Client Protocol for Prism -- speak ACP to a coding-agent CLI the user has already authenticated (Claude, Codex). No API key, no third-party adapter.',
                'npm' => '@particle-academy/prism-acp',
                'repo' => 'Particle-Academy/prism-acp-ts',
                'language' => 'TypeScript',
            ],
            // PyPI 0.1.0, registered 2026-12-21.
            [
                'slug' => 'prism-acp-py',
                'name' => 'prism-ai-acp',
                'tagline' => 'Python port of prism-acp -- an Agent Client Protocol (ACP) client that drives the signed-in Claude and Codex CLIs. Windows, zero runtime dependencies.',
                'pypi' => 'prism-ai-acp',
                'repo' => 'Particle-Academy/prism-acp-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'prism-browser-ts',
                'name' => '@particle-academy/prism-browser',
                'tagline' => 'Node/TS port of prism-browser -- Guarded browser automation -- bounded observations and policy-first navigation.',
                'npm' => '@particle-academy/prism-browser',
                'repo' => 'Particle-Academy/prism-browser-ts',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'prism-harness-ts',
                'name' => '@particle-academy/prism-harness',
                'tagline' => 'Node/TS port of prism-harness -- Durable agent sessions -- threads, modes, tool permissions and subagents.',
                'npm' => '@particle-academy/prism-harness',
                'repo' => 'Particle-Academy/prism-harness-ts',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'prism-human-plus-ts',
                'name' => '@particle-academy/prism-human-plus',
                'tagline' => 'Node/TS port of prism-human-plus -- Human+ participant presence -- an agent session joins live Fancy surfaces.',
                'npm' => '@particle-academy/prism-human-plus',
                'repo' => 'Particle-Academy/prism-human-plus-ts',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'prism-mcp-ts',
                'name' => '@particle-academy/prism-mcp',
                'tagline' => 'Node/TS port of prism-mcp -- Model Context Protocol -- consume remote MCP tools as ordinary Prism tools.',
                'npm' => '@particle-academy/prism-mcp',
                'repo' => 'Particle-Academy/prism-mcp-ts',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'prism-memory-ts',
                'name' => '@particle-academy/prism-memory',
                'tagline' => 'Node/TS port of prism-memory -- Persistent context and semantic recall -- vector storage, remember / recall.',
                'npm' => '@particle-academy/prism-memory',
                'repo' => 'Particle-Academy/prism-memory-ts',
                'language' => 'TypeScript',
            ],
            // Registered 2026-11-14 at Prism's request, on npm 0.1.0. Node
            // 22.16+, zero runtime dependencies, byte-compatible with the PHP
            // prism-graph store.
            [
                'slug' => 'prism-graph-ts',
                'name' => '@particle-academy/prism-graph',
                'tagline' => 'Node/TS port of prism-graph -- Long-term agent memory for TypeScript: scoped, trust-tracked facts with hybrid search and drop-in MCP memory tools, byte-compatible with the PHP package. Zero runtime dependencies.',
                'npm' => '@particle-academy/prism-graph',
                'repo' => 'Particle-Academy/prism-graph-ts',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'prism-opentelemetry-ts',
                'name' => '@particle-academy/prism-opentelemetry',
                'tagline' => 'Node/TS port of prism-opentelemetry -- OpenTelemetry bridge -- Prism telemetry as GenAI-convention spans.',
                'npm' => '@particle-academy/prism-opentelemetry',
                'repo' => 'Particle-Academy/prism-opentelemetry-ts',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'prism-perplexity-ts',
                'name' => '@particle-academy/prism-perplexity',
                'tagline' => 'Node/TS port of prism-perplexity -- The rest of the Perplexity API -- embeddings, direct search, deep research.',
                'npm' => '@particle-academy/prism-perplexity',
                'repo' => 'Particle-Academy/prism-perplexity-ts',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'prism-workspace-ts',
                'name' => '@particle-academy/prism-workspace',
                'tagline' => 'Node/TS port of prism-workspace -- Sandboxed, session-scoped agent workspaces behind a path guard.',
                'npm' => '@particle-academy/prism-workspace',
                'repo' => 'Particle-Academy/prism-workspace-ts',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'prism-mcp-server-ts',
                'name' => '@particle-academy/prism-mcp-server',
                'tagline' => 'Transport-independent MCP tool serving for the Prism ecosystem -- expose Prism tools to any MCP client, over whichever transport the host already runs.',
                'npm' => '@particle-academy/prism-mcp-server',
                'repo' => 'Particle-Academy/prism-mcp-server-ts',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'prism-py',
                'name' => 'prism-ai-core',
                'tagline' => 'Python port of prism -- Unified text / structured / streaming across providers, with per-run spend attribution.',
                'pypi' => 'prism-ai-core',
                'repo' => 'Particle-Academy/prism-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'prism-browser-py',
                'name' => 'prism-ai-browser',
                'tagline' => 'Python port of prism-browser -- Guarded browser automation -- bounded observations and policy-first navigation.',
                'pypi' => 'prism-ai-browser',
                'repo' => 'Particle-Academy/prism-browser-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'prism-harness-py',
                'name' => 'prism-ai-harness',
                'tagline' => 'Python port of prism-harness -- Durable agent sessions -- threads, modes, tool permissions and subagents.',
                'pypi' => 'prism-ai-harness',
                'repo' => 'Particle-Academy/prism-harness-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'prism-memory-py',
                'name' => 'prism-ai-memory',
                'tagline' => 'Python port of prism-memory -- Persistent context and semantic recall -- vector storage, remember / recall.',
                'pypi' => 'prism-ai-memory',
                'repo' => 'Particle-Academy/prism-memory-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'prism-human-plus-py',
                'name' => 'prism-ai-human-plus',
                'tagline' => 'Python port of prism-human-plus -- Human+ participant presence -- an agent session joins live Fancy surfaces, across a trust boundary.',
                'pypi' => 'prism-ai-human-plus',
                'repo' => 'Particle-Academy/prism-human-plus-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'prism-mcp-py',
                'name' => 'prism-ai-mcp',
                'tagline' => 'Python port of prism-mcp -- Model Context Protocol -- consume remote MCP tools as ordinary Prism tools.',
                'pypi' => 'prism-ai-mcp',
                'repo' => 'Particle-Academy/prism-mcp-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'prism-opentelemetry-py',
                'name' => 'prism-ai-opentelemetry',
                'tagline' => 'Python port of prism-opentelemetry -- OpenTelemetry bridge -- Prism telemetry as GenAI-convention spans.',
                'pypi' => 'prism-ai-opentelemetry',
                'repo' => 'Particle-Academy/prism-opentelemetry-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'prism-perplexity-py',
                'name' => 'prism-ai-perplexity',
                'tagline' => 'Python port of prism-perplexity -- The rest of the Perplexity API -- search, embeddings and the Agent API.',
                'pypi' => 'prism-ai-perplexity',
                'repo' => 'Particle-Academy/prism-perplexity-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'prism-workspace-py',
                'name' => 'prism-ai-workspace',
                'tagline' => 'Python port of prism-workspace -- Sandboxed, session-scoped agent workspaces behind a path guard.',
                'pypi' => 'prism-ai-workspace',
                'repo' => 'Particle-Academy/prism-workspace-py',
                'language' => 'Python',
            ],
            // On PyPI since 0.2.0 and listed nowhere until 2026-12-13 (0.2.1,
            // verified against pypi.org/pypi/prism-ai-mcp-server/json that
            // day), with CatalogDrift still describing it as unshipped.
            [
                'slug' => 'prism-mcp-server-py',
                'name' => 'prism-ai-mcp-server',
                'tagline' => 'Python twin of prism-mcp-server -- Transport-independent MCP tool serving for the Prism ecosystem: tool registration and dispatch over a transport the host supplies, with in-memory and authenticated loopback HTTP implementations.',
                'pypi' => 'prism-ai-mcp-server',
                'repo' => 'Particle-Academy/prism-mcp-server-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'holy-sheet-js',
                'name' => '@particle-academy/holy-sheet',
                'tagline' => 'Node/TS port of holy-sheet — xlsx writer/reader + formula linter, isomorphic. Headless Agent API; no UI.',
                'npm' => '@particle-academy/holy-sheet',
                'repo' => 'Particle-Academy/holy-sheet-js',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-app-update',
                'name' => '@particle-academy/fancy-app-update',
                'tagline' => 'Framework-agnostic "a new version is available — refresh" detector for any React app — custom API, version compare, or zero-config ETag polling. No Inertia/PHP; self-contained prompt. fancy-inertia adds an Inertia-409 default on top.',
                'npm' => '@particle-academy/fancy-app-update',
                'repo' => 'Particle-Academy/fancy-app-update',
                'language' => 'TypeScript',
                'core' => true,
            ],
            [
                'slug' => 'fancy-term-host',
                'name' => '@particle-academy/fancy-term-host',
                'tagline' => 'Headless Node terminal backend for fancy-term — owns the PTYs (node-pty peer) and the T1/T2/T3 persistence engine (snapshot+replay, retained PTYs, detached pty-host) behind four injected ports. No UI.',
                'npm' => '@particle-academy/fancy-term-host',
                'repo' => 'Particle-Academy/fancy-term-host',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-pty',
                'name' => '@particle-academy/fancy-pty',
                'tagline' => 'ZERO-DEPENDENCY pseudo-terminal for Node -- a tiny native helper EXECUTABLE plus pure JS, replacing `node-pty` underneath fancy-term-host. No native addon, so no node-gyp, no Electron ABI rebuild and no prebuild resolution. One helper process per pty, which is why an exited terminal cannot retain memory, threads or handles in the host.',
                'npm' => '@particle-academy/fancy-pty',
                'repo' => 'Particle-Academy/fancy-pty',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-ws',
                'name' => '@particle-academy/fancy-ws',
                'tagline' => 'ZERO-DEPENDENCY WebSocket SERVER for Node — RFC 6455 framing over node:http\'s `upgrade` event, on node:http/net/crypto/events and nothing else. Node 22 ships a WebSocket CLIENT (the `WebSocket` global, from undici) and no server; this is the other half. `verify` runs BEFORE the 101, so a refused handshake is a plain HTTP 401/403 rather than an accept-then-close that hands an unauthenticated peer a live frame parser.',
                'npm' => '@particle-academy/fancy-ws',
                'repo' => 'Particle-Academy/fancy-ws',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'react-native-fancy',
                'name' => '@particle-academy/react-native-fancy',
                'tagline' => 'Mobile components for iOS and Android apps on React Native and Expo: Text, Button, Input, Textarea, List, Card, Sheet and Icon, light and dark built in. Names, props and theme tokens follow react-fancy, the web package. Plain React Native styles, no native code of its own. For phone apps; on the web, use react-fancy.',
                'npm' => '@particle-academy/react-native-fancy',
                'repo' => 'Particle-Academy/react-native-fancy',
                'language' => 'TypeScript',
                'pairs' => ['react-fancy'],
            ],
            [
                'slug' => 'fancy-sockets',
                'name' => '@particle-academy/fancy-sockets',
                'tagline' => 'Pusher-protocol WebSockets SERVER for Node: one process hosts many apps, added, changed or removed at runtime without dropping anyone else. Works with pusher-js, Laravel Echo and Laravel\'s HTTP broadcaster. Client events are off by default, and on presence channels the server stamps the sender it authenticated. Every limit is a setting, refused with the protocol\'s codes. `npx @particle-academy/fancy-sockets --app id:key:secret --port 0` or `startTestServer()` for CI, wss with a self-signed certificate built from node:crypto.',
                'npm' => '@particle-academy/fancy-sockets',
                'repo' => 'Particle-Academy/fancy-sockets',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-file-commons',
                'name' => '@particle-academy/fancy-file-commons',
                'tagline' => 'Shared pure core for the file-focused packages (editors / viewers / writers / diff surfaces) — the structured diff engine + model, git unified-diff parser, merge resolution, per-line gutter annotations, path helpers, and filename→language. Zero deps, no React; fancy-diff re-exports it and the fancy-code diff gutter runs on it.',
                'npm' => '@particle-academy/fancy-file-commons',
                'repo' => 'Particle-Academy/fancy-file-commons',
                'language' => 'TypeScript',
            ],
            // Showcase analytics: a headless browser collector (the verification
            // badge that pairs with it — fancy-pixel — renders UI, so it lives in
            // the main grid, not here).
            [
                'slug' => 'fancy-heuristics-js',
                'name' => '@particle-academy/fancy-heuristics-js',
                'tagline' => 'Browser collector for Fancy Heuristics — clicks, scroll, time-on-page, and mouse-movement focus heatmaps for humans and agents; sendBeacon batching. Headless.',
                'npm' => '@particle-academy/fancy-heuristics-js',
                'repo' => 'Particle-Academy/fancy-heuristics-js',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-heuristics-py',
                'name' => 'fancy-heuristics',
                'tagline' => 'Python server for Fancy Heuristics: takes events from the browser collector and gives sessions, focus heatmaps, pixel pings and retention, held to the same shared cases as the PHP server. In-memory and SQLite stores, and an ASGI app to mount in Starlette or FastAPI. Standard library only. Headless.',
                'pypi' => 'fancy-heuristics',
                'repo' => 'Particle-Academy/fancy-heuristics-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'fancy-features-js',
                'name' => '@particle-academy/fancy-features',
                'tagline' => 'Node/TS port of laravel-fms — headless, framework-agnostic gating of features, access and metered quotas for any app: gate / registry / config / group strategies. Owns the FeatureSource contract that @particle-academy/fancy-catalog plugs INTO. No UI.',
                'npm' => '@particle-academy/fancy-features',
                'repo' => 'Particle-Academy/fancy-features-js',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-catalog-js',
                'name' => '@particle-academy/fancy-catalog',
                'tagline' => 'Node/TS port of laravel-catalog — headless Stripe catalog (products / prices / plans + checkout), adapter-based with an injected Stripe client. Composes with @particle-academy/fancy-features for entitlements via its ./features bridge. No UI.',
                'npm' => '@particle-academy/fancy-catalog',
                'repo' => 'Particle-Academy/fancy-catalog-js',
                'language' => 'TypeScript',
            ],
            // Tooling — MCP docs server + the source-vendoring CLI. No app-facing
            // UI; they're how you discover and pull the rest of the suite.
            [
                'slug' => 'docs-mcp',
                'name' => '@particle-academy/docs-mcp',
                'tagline' => 'MCP docs server — serves the '.Brand::NAME.' documentation to agents over MCP, so an assistant can answer questions and pull usage straight from the source.',
                'npm' => '@particle-academy/docs-mcp',
                'repo' => 'Particle-Academy/docs-mcp',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-cli',
                'name' => 'fancy-cli',
                'tagline' => 'Source-vendoring CLI — `npx fancy-cli@latest add <component>` copies component source from the registry into your project (the shadcn-style own-the-source path).',
                'npm' => 'fancy-cli',
                'repo' => 'Particle-Academy/fancy-ui-cli',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-conformance',
                'name' => '@particle-academy/fancy-conformance',
                'tagline' => 'Shared cross-language fixture tables, so parity between a PHP twin and its Node/Python siblings is a TEST RESULT rather than a claim in a README.',
                'npm' => '@particle-academy/fancy-conformance',
                'composer' => 'particle-academy/fancy-conformance',
                'pypi' => 'fancy-conformance',
                'repo' => 'Particle-Academy/fancy-conformance',
                'language' => 'Polyglot',
            ],
            [
                'slug' => 'fancy-connector-core',
                'name' => '@particle-academy/fancy-connector-core',
                'tagline' => 'The connector runtime: typed delivery, failure classification (unreachable / refused / ambiguous / rejected), retries, and sandbox-vs-live selection. Every connector is built on it.',
                'npm' => '@particle-academy/fancy-connector-core',
                'composer' => 'particle-academy/fancy-connector-core',
                'repo' => 'Particle-Academy/fancy-connector-core',
                'language' => 'Polyglot',
            ],
            [
                'slug' => 'fancy-trading-js',
                'name' => '@particle-academy/fancy-trading',
                'tagline' => 'HEADLESS plumbing for stock / futures / crypto / event trading apps -- market data, order and position models, decimal-safe maths. No UI: the chart, order ticket and depth surfaces are `fancy-trading-ui`. Deliberately unopinionated about how you build a strategy.',
                'npm' => '@particle-academy/fancy-trading',
                'repo' => 'Particle-Academy/fancy-trading-js',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-trading-ui',
                'name' => '@particle-academy/fancy-trading-ui',
                'tagline' => 'Trading surfaces -- order ticket, price ladder/DOM, book, depth, tape, blotter, positions, watchlist, alerts, and a session-aware candlestick / OHLC chart on lightweight-charts. Controlled, agent-bridgeable, and built around a safety floor a prop cannot switch off.',
                'npm' => '@particle-academy/fancy-trading-ui',
                'repo' => 'Particle-Academy/fancy-trading-ui',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-walkthrough',
                'name' => '@particle-academy/fancy-walkthrough',
                'tagline' => 'Guided walkthroughs that onboard a user THROUGH the real interface -- self-registering targets, a spotlight over the visible part of the target that survives scroll, overflow and resize, steps that advance when the person actually does the thing, and first-value activation events built in. The first-party replacement for intro.js-style tours.',
                'npm' => '@particle-academy/fancy-walkthrough',
                'repo' => 'Particle-Academy/fancy-walkthrough',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-inertia-server',
                'name' => 'fancy-inertia-server',
                'tagline' => 'ASGI middleware speaking the Inertia SERVER protocol, so a Starlette/FastAPI backend can run fancy-inertia -- the client half -- unchanged. Zero runtime dependencies; asset versioning and a bare 409 for useAppUpdate, partial reloads, and flat props.errors.',
                'pypi' => 'fancy-inertia-server',
                'repo' => 'Particle-Academy/fancy-inertia-server',
                'language' => 'Python',
            ],
            [
                'slug' => 'fancy-inertia-server-js',
                'name' => '@particle-academy/fancy-inertia-server',
                'tagline' => 'The server half of Inertia 3 for Node: a route returns a component name and its props, and the client renders them. Partial reloads, optional, deferred, merged, once and infinite-scroll props, asset versions and redirects, on the Fetch API\'s Request and Response, with shims for Express and Fastify. No server-side rendering. Zero runtime dependencies. Node twin of the Python fancy-inertia-server.',
                'npm' => '@particle-academy/fancy-inertia-server',
                'repo' => 'Particle-Academy/fancy-inertia-server-js',
                'language' => 'TypeScript',
            ],
            [
                'slug' => 'fancy-flow-py',
                'name' => 'fancy-flow',
                'tagline' => 'Python runtime twin of the fancy-flow engine -- the same graph, the same node kinds, durable and queued runs. Pairs with fancy-flow (TS) and fancy-flow-php.',
                'pypi' => 'fancy-flow',
                'repo' => 'Particle-Academy/fancy-flow-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'fancy-features-py',
                'name' => 'fancy-features',
                'tagline' => 'Python twin of laravel-fms -- gate features, access and metered resources in any app, framework-free. Same FeatureSource contract as the PHP and Node siblings; commerce is one consumer of it, not a requirement.',
                'pypi' => 'fancy-features',
                'repo' => 'Particle-Academy/fancy-features-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'fancy-catalog-py',
                'name' => 'fancy-catalog',
                'tagline' => 'Python twin of laravel-catalog -- Stripe products, prices, plans and checkout, framework-free.',
                'pypi' => 'fancy-catalog',
                'repo' => 'Particle-Academy/fancy-catalog-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'holy-sheet-py',
                'name' => 'fancy-holy-sheet',
                'tagline' => 'Python port of holy-sheet -- xlsx writer/reader for agentic documents. Headless; no UI.',
                'pypi' => 'fancy-holy-sheet',
                'repo' => 'Particle-Academy/holy-sheet-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'dark-slide-py',
                'name' => 'fancy-dark-slide',
                'tagline' => 'Python port of dark-slide -- pptx writer/reader for agentic documents. Headless; no UI.',
                'pypi' => 'fancy-dark-slide',
                'repo' => 'Particle-Academy/dark-slide-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'last-word-py',
                'name' => 'fancy-last-word',
                'tagline' => 'Python port of last-word -- docx writer/reader for agentic documents, with markdown bridges. Headless; no UI.',
                'pypi' => 'fancy-last-word',
                'repo' => 'Particle-Academy/last-word-py',
                'language' => 'Python',
            ],
            [
                'slug' => 'fine-print-py',
                'name' => 'fancy-fine-print',
                'tagline' => 'Python port of fine-print\'s PDF reader -- text in reading order, per-word boxes and the guarded agent read, at parity with PHP fine-print 0.7.0. Reader only for now; the writer and renderer follow. Headless; no UI.',
                'pypi' => 'fancy-fine-print',
                'repo' => 'Particle-Academy/fine-print-py',
                'language' => 'Python',
            ],
            // FOUND BY THE TEST THIS CHANGE ADDED, on its first run. Published
            // to Packagist since v0.1.0 and in no registry here -- the third
            // instance in three days, after `prism` and `fancy-grid`, which is
            // what turned "add the missing entry" into "add the check".
            [
                'slug' => 'fancy-flow-mcp',
                'name' => 'particle-academy/fancy-flow-mcp',
                'tagline' => 'A Laravel MCP server that lets an agent build fancy-flow workflows HEADLESSLY -- list node kinds, add and connect nodes, configure them, validate and export a WorkflowSchema, without a canvas. Wraps fancy-flow-php, so the graph an agent composes here is the same document <FlowEditor> opens and the same one the PHP, TypeScript and Python runtimes execute.',
                'composer' => 'particle-academy/fancy-flow-mcp',
                'repo' => 'Particle-Academy/fancy-flow-mcp',
                'packagist' => 'particle-academy/fancy-flow-mcp',
                'language' => 'PHP',
                'pairs' => ['fancy-flow'],
            ],
            [
                'slug' => 'fancy-flow-mcp-js',
                'name' => '@particle-academy/fancy-flow-mcp-js',
                'tagline' => 'The Node twin of fancy-flow-mcp -- an MCP server that lets an agent build fancy-flow workflows HEADLESSLY on a TypeScript host: list node kinds, add and connect nodes, configure them, validate and export a WorkflowSchema, without a canvas. Same 15 tools as the PHP twin, name for name, asserted by a test that reads them out of the PHP source rather than mirroring them.',
                'npm' => '@particle-academy/fancy-flow-mcp-js',
                'repo' => 'Particle-Academy/fancy-flow-mcp-js',
                'language' => 'TypeScript',
                'pairs' => ['fancy-flow', 'fancy-flow-mcp'],
            ],
            // PUBLISHED SINCE 0.2.0 AND LISTED NOWHERE, and the reason is worth
            // keeping because it was not forgetfulness.
            //
            // Commit 93da23a (2026-08-09) found this package on disk and in the
            // org but absent from the envelope, and fixed exactly that: three
            // files, `.gitmodules` + `project.json` + the submodule pointer. It
            // never touched THIS file.
            //
            // There are TWO registries and that fix updated one. project.json
            // answers "does a clone get this repo"; PackageRegistry answers
            // "does the kit list and serve this package". The commit's own
            // reasoning -- "an untracked directory looks identical to one nobody
            // has touched yet" -- applies word for word to the registry it
            // missed, which is why `SubmodulesAreRegisteredTest` now walks
            // `.gitmodules` and fails on the next one instead of waiting for
            // somebody to notice.
            [
                'slug' => 'fancy-grid',
                'name' => '@particle-academy/fancy-grid',
                'tagline' => 'Data grid for Human+ UX -- TanStack Table (and optionally TanStack Virtual) under a controlled, JSON-serializable, agent-bridgeable Fancy surface. State is JSON and every element carries a stable handle, so an agent reads and writes the grid through the same surface a person sees rather than through the DOM. The engines stay PEERS: the grid never bundles them, so you pin the TanStack version.',
                'npm' => '@particle-academy/fancy-grid',
                'repo' => 'Particle-Academy/fancy-grid',
                'language' => 'TypeScript',
            ],
            // A MAINTAINED FORK, not a package we authored -- and registered
            // for exactly that reason. It was published, consumed and released
            // for months while appearing in no registry of ours: `kit:status`
            // could not see it, `/packages` did not list it, the MCP did not
            // serve it. Nothing tracked the package, so nothing tracked what
            // the package depended on, and a provider inside it was found to
            // be five weeks from a vendor deprecation that no surface here
            // could have surfaced.
            //
            // That is the same blind spot as `fancy-trading` (six approved
            // packages never started, nothing said so) and `HIDDEN` (four
            // shipped packages hidden by a stale claim). Registration is what
            // makes a package's releases visible to a check rather than to
            // somebody's memory.
            [
                'slug' => 'prism',
                'name' => 'particle-academy/prism',
                'tagline' => 'Maintained fork of prism-php/prism -- the Laravel LLM integration layer the kit builds on. Unified text / structured / streaming across providers, with the telemetry that makes per-run AI spend attributable. fancy-flow-php\'s PrismLlmClient adapter targets it, and credentials resolve at call time rather than from env, so DB-backed provider rows and queue workers are first-class.',
                'composer' => 'particle-academy/prism',
                'repo' => 'Particle-Academy/prism',
                'packagist' => 'particle-academy/prism',
                'language' => 'PHP',
            ],
            // The rest of the Prism family. Published on Packagist and absent
            // from here, so `prism` was the only one an agent could find --
            // which reads as "that is all there is", not as "the others are
            // undiscoverable".
            [
                'slug' => 'prism-harness',
                'name' => 'particle-academy/prism-harness',
                'tagline' => 'Durable agent sessions for Laravel -- threads, modes, tool permissions and subagents on top of Prism. Where a conversation with an agent stops being one request and becomes state you can resume, inspect and govern.',
                'composer' => 'particle-academy/prism-harness',
                'repo' => 'Particle-Academy/prism-harness',
                'packagist' => 'particle-academy/prism-harness',
                'language' => 'PHP',
            ],
            [
                'slug' => 'prism-human-plus',
                'name' => 'particle-academy/prism-human-plus',
                'tagline' => 'Human+ participant presence for Prism Harness -- an agent session joins live Fancy surfaces through trusted MCP relay attachments, so the human and the agent are on the same surface rather than trading turns through a transcript.',
                'composer' => 'particle-academy/prism-human-plus',
                'repo' => 'Particle-Academy/prism-human-plus',
                'packagist' => 'particle-academy/prism-human-plus',
                'language' => 'PHP',
            ],
            [
                'slug' => 'prism-mcp',
                'name' => 'particle-academy/prism-mcp',
                'tagline' => 'Model Context Protocol for Prism -- consume remote MCP tools as ordinary Prism tools, across a trust boundary you can see. The boundary is the point: a remote tool is not quietly indistinguishable from a local one.',
                'composer' => 'particle-academy/prism-mcp',
                'repo' => 'Particle-Academy/prism-mcp',
                'packagist' => 'particle-academy/prism-mcp',
                'language' => 'PHP',
            ],
            [
                'slug' => 'prism-opentelemetry',
                'name' => 'particle-academy/prism-opentelemetry',
                'tagline' => 'OpenTelemetry bridge for Prism -- turns Prism telemetry events into GenAI-convention spans for Arize Phoenix and any OTLP backend, so agent runs are readable in the tracing you already operate rather than a second place to look.',
                'composer' => 'particle-academy/prism-opentelemetry',
                'repo' => 'Particle-Academy/prism-opentelemetry',
                'packagist' => 'particle-academy/prism-opentelemetry',
                'language' => 'PHP',
            ],
            [
                'slug' => 'prism-perplexity',
                'name' => 'particle-academy/prism-perplexity',
                'tagline' => 'The rest of the Perplexity API for Prism -- embeddings, direct search, and async deep research beyond the Agent API chat surface.',
                'composer' => 'particle-academy/prism-perplexity',
                'repo' => 'Particle-Academy/prism-perplexity',
                'packagist' => 'particle-academy/prism-perplexity',
                'language' => 'PHP',
            ],
            // Added 2026-09-12. The comment above says the rest of the family
            // was absent so `prism` "was the only one an agent could find" —
            // and then three MORE shipped and were not registered, so the same
            // failure recurred against a note describing it. A registry that is
            // corrected by hand each time a package ships is a registry that is
            // wrong between ships.
            //
            // Found because an agent in another workspace searched this MCP for
            // an LLM harness, a browser package and a human+ package, got
            // nothing usable back, and proposed a THIRD-PARTY library instead.
            // The cost of an absence here is not a missing row; it is a
            // dependency somebody adds because we appeared not to have one.
            [
                'slug' => 'prism-workspace',
                'name' => 'particle-academy/prism-workspace',
                'tagline' => 'Sandboxed, session-scoped agent workspaces for Laravel -- a scoped Storage disk behind a path guard, shipped with the adversarial corpus that proves the boundary holds. Where an agent gets somewhere to write without getting everywhere to write.',
                'composer' => 'particle-academy/prism-workspace',
                'repo' => 'Particle-Academy/prism-workspace',
                'packagist' => 'particle-academy/prism-workspace',
                'language' => 'PHP',
            ],
            [
                'slug' => 'prism-memory',
                'name' => 'particle-academy/prism-memory',
                'tagline' => 'Persistent context and semantic recall for Laravel -- vector storage, remember / recall, and token-budget-aware retrieval on top of Prism. The other half of a bounded context window: somewhere for what leaves it to go, so a compacted agent is not simply blind to its own earlier work.',
                'composer' => 'particle-academy/prism-memory',
                'repo' => 'Particle-Academy/prism-memory',
                'packagist' => 'particle-academy/prism-memory',
                'language' => 'PHP',
            ],
            // Registered 2026-11-14 at Prism's request, on Packagist v0.2.1
            // (it had shipped v0.1.0 to v0.2.1 unlisted). Long-term memory,
            // where prism-memory is short-term: the two are different jobs.
            [
                'slug' => 'prism-graph',
                'name' => 'particle-academy/prism-graph',
                'tagline' => 'Knowledge graphs and scoped long-term memory for PHP apps -- verbatim evidence with trust classes, cited bi-temporal facts, hybrid search and cascading erasure, scoped to tenant, owner, agent and thread in SQL on every query. Built for prism-harness and ACP agents; prism-memory is the short-term half.',
                'composer' => 'particle-academy/prism-graph',
                'repo' => 'Particle-Academy/prism-graph',
                'packagist' => 'particle-academy/prism-graph',
                'language' => 'PHP',
            ],
            [
                'slug' => 'prism-browser',
                'name' => 'particle-academy/prism-browser',
                'tagline' => 'Guarded browser automation for Prism agents -- bounded observations, policy-first navigation, and durable sessions. First-party, so driving a browser from an agent does not start with a third-party approval conversation.',
                'composer' => 'particle-academy/prism-browser',
                'repo' => 'Particle-Academy/prism-browser',
                'packagist' => 'particle-academy/prism-browser',
                'language' => 'PHP',
            ],
            // The PHP half of prism-acp-ts, which had been registered alone.
            [
                'slug' => 'prism-acp',
                'name' => 'particle-academy/prism-acp',
                'tagline' => 'Agent Client Protocol for Prism in PHP -- drive the Claude and Codex CLIs the user has already authenticated, on a subscription or an app API key, with no third-party runtime dependencies. Pre-release (alpha).',
                'composer' => 'particle-academy/prism-acp',
                'repo' => 'Particle-Academy/prism-acp',
                'packagist' => 'particle-academy/prism-acp',
                'language' => 'PHP',
            ],
            // A subagent package, like charlotte and teachers-aid. v0.1.0 to
            // v0.1.2 shipped 2026-11-21 and sat unlisted until 2026-12-13,
            // verified against repo.packagist.org/p2 that day.
            [
                'slug' => 'prism-agent-docs',
                'name' => 'particle-academy/prism-agent-docs',
                'tagline' => 'A Word-document subagent for prism-harness: edits an existing .docx or creates one through Fancy\'s last-word writer, keeps every picture and the letterhead, knows the format\'s limits and checks its own output before handing back. Pre-1.0.',
                'composer' => 'particle-academy/prism-agent-docs',
                'repo' => 'Particle-Academy/prism-agent-docs',
                'packagist' => 'particle-academy/prism-agent-docs',
                'language' => 'PHP',
                // The harness it runs on, the writer it edits through, and the
                // viewer a person reads the draft in.
                'pairs' => ['prism-harness', 'last-word', 'last-word-ui'],
            ],
            // Three packages registered as PLANNED -- "NOT YET STARTED" -- that
            // had in fact shipped. Found by the 2026-10-27 catalog audit, which
            // is the drift `kit:catalog-drift` now fails on every night.
            [
                'slug' => 'fancy-expr',
                'name' => '@particle-academy/fancy-expr',
                'tagline' => 'A sandboxed expression evaluator: one grammar, three runtimes, asserted against a shared conformance table. Paths, literals, logic, comparisons, ternaries and object/array literals -- no eval, no host reach, no calls. A malformed expression throws; an absent path is null, and keeping those apart is the point.',
                'npm' => '@particle-academy/fancy-expr',
                'composer' => 'particle-academy/fancy-expr',
                'repo' => 'Particle-Academy/fancy-expr',
                'language' => 'Polyglot',
            ],
            [
                'slug' => 'fancy-template',
                'name' => '@particle-academy/fancy-template',
                'tagline' => 'Document templates for the Fancy document writers: a writer document with {{ tokens }} and JSON directives, plus a declaration of the data it needs. inspect() at save time, validateData() before render, render() to plain writer JSON. No code execution, no includes, bounded everywhere.',
                'npm' => '@particle-academy/fancy-template',
                'composer' => 'particle-academy/fancy-template',
                'pypi' => 'fancy-template',
                'repo' => 'Particle-Academy/fancy-template',
                'language' => 'Polyglot',
            ],
            [
                'slug' => 'change-council',
                'name' => 'particle-academy/change-council',
                'tagline' => 'A consumer-agent voting ledger for major package changes: a zero-dependency change detector for CI and pre-push, and a Laravel ledger with two voting rounds, per-consumer silence policy, a hash-chained audit log and signed decision records.',
                'composer' => 'particle-academy/change-council',
                'repo' => 'Particle-Academy/change-council',
                'packagist' => 'particle-academy/change-council',
                'language' => 'PHP',
            ],
            // Moved from PLANNED on its 0.1.0 release (PHP); the TypeScript leg
            // joined at 0.2.0 from the same repo. No `pypi`: there is no Python
            // leg, and every install surface turns the field into a command.
            [
                'slug' => 'fancy-formula',
                'name' => '@particle-academy/fancy-formula',
                'tagline' => 'A deterministic spreadsheet-formula engine with Google Sheets semantics, so an agent never does arithmetic in the model. Formulas are code and inputs are always typed values; every result carries a trace of what it read and which lookup row matched. Static checks before evaluation, no eval, no I/O, and hard limits that abort with a stable code. One specification for PHP and TypeScript, zero runtime dependencies in both.',
                'npm' => '@particle-academy/fancy-formula',
                'composer' => 'particle-academy/fancy-formula',
                'repo' => 'Particle-Academy/fancy-formula',
                'packagist' => 'particle-academy/fancy-formula',
                'language' => 'Polyglot',
            ],
            // On Packagist since v1.0.0 and registered nowhere until
            // `kit:catalog-drift` named it (2026-10-27). It is an app template,
            // so it carries `packagist` and deliberately NOT `composer`: every
            // install surface turns a `composer` field into `composer require`,
            // which would install a whole Laravel skeleton into someone's app.
            // `download` is the real command, and surfaces use it verbatim.
            // `docs` points at the existing guide rather than restating it.
            [
                'slug' => 'fancy-starter-kit',
                'name' => 'particle-academy/fancy-starter-kit',
                'tagline' => 'The Laravel starter kit: a new Laravel 13 + Inertia + React 19 + Tailwind v4 app with Fancy Core (react-fancy, fancy-inertia, fancy-query) already wired and Fortify auth pages built from '.Brand::NAME.'. One `laravel new --using=` command; the result is your app, not a dependency.',
                'packagist' => 'particle-academy/fancy-starter-kit',
                'download' => 'laravel new my-app --using=particle-academy/fancy-starter-kit',
                'docs' => '/docs/starter-kit',
                'repo' => 'Particle-Academy/fancy-starter-kit',
                'language' => 'PHP',
            ],
            // Also an app template, taken straight from GitHub and on no registry,
            // so it carries no `npm` name.
            [
                'slug' => 'fancy-mobile-starter-kit',
                'name' => 'fancy-mobile-starter-kit',
                'tagline' => 'The mobile starter kit: a new Expo app for iOS and Android on react-native-fancy, for any backend. Tabs, a list with a detail screen, a form, light and dark, an API client, an example backend for development, and tests. One `create-expo-app` command; the result is your app, not a dependency.',
                'download' => 'npx create-expo-app@latest my-app --template https://github.com/Particle-Academy/fancy-mobile-starter-kit',
                'docs' => '/docs/mobile-starter-kit',
                'repo' => 'Particle-Academy/fancy-mobile-starter-kit',
                'language' => 'TypeScript',
                'pairs' => ['react-native-fancy'],
            ],
        ]);
    }

    public static function find(string $slug): ?array
    {
        foreach (self::all() as $pkg) {
            if ($pkg['slug'] === $slug) {
                return $pkg;
            }
        }

        return null;
    }

    /**
     * Like {@see find()}, but also searches the companion (headless / no-UI)
     * packages — so registry/MCP lookups resolve install metadata for
     * holy-sheet, dark-slide, the Laravel infra packages, and the JS ports.
     *
     * @return array<string, mixed>|null
     */
    public static function findAny(string $slug): ?array
    {
        return self::find($slug) ?? collect(self::companions())->firstWhere('slug', $slug);
    }

    /**
     * The definition behind a slug, {@see HIDDEN} INCLUDED.
     *
     * NOT a lookup for any public surface — `find()` and `findAny()` remain
     * that, and both stay filtered, because `findAny()` is what
     * `PackagesController`, `UseCaseController` and the install-instructions MCP
     * tool call. Widening it would put a hidden package on the page, in the
     * docs and in an install command, which is the whole thing hiding prevents.
     *
     * This exists for the opposite check: a slug may only be hidden if there is
     * a definition to come BACK to, so that publishing is a one-line deletion
     * rather than an archaeology exercise. `PackageFamilyTest` asserts it, and
     * could only ever pass while HIDDEN was empty until this existed.
     *
     * @return array<string, mixed>|null
     */
    public static function definitionFor(string $slug): ?array
    {
        return collect(self::everything())->firstWhere('slug', $slug);
    }

    /** @return array<string, mixed> */
    private static function reactFancy(): array
    {
        return [
            'slug' => 'react-fancy',
            'name' => 'react-fancy',
            // Counted from the list below. "About 70" stood here at 77.
            'tagline' => 'Tailwind v4 + React component library — '.count(self::componentsForReactFancy()).' components.',
            'npm' => '@particle-academy/react-fancy',
            'repo' => 'Particle-Academy/react-fancy',
            'language' => 'TypeScript',
            'core' => true,
            'components' => self::componentsForReactFancy(),
        ];
    }

    /** @return array<int, array{slug:string,name:string,blurb:string}> */
    /**
     * react-fancy components that support the view/edit field mode (inline
     * editing): inside a `<Form mode="view">` (or with `mode="view"`) they render
     * a clean read-only display — text for inputs, a ContentRenderer for the
     * Editor — and become editable on demand. Surfaced as a badge on the grid.
     *
     * @var list<string>
     */
    private const INLINE_EDIT_COMPONENTS = [
        'inputs', 'number-field', 'autocomplete', 'color-picker', 'otp-input', 'time-picker', 'editor',
    ];

    private static function componentsForReactFancy(): array
    {
        // Mirrors packages/react-fancy/src/components/ — hand-listed for Phase 1.
        //
        // SORTED BY DISPLAY NAME AT THE END OF THIS METHOD, not by hand. The
        // literal below drifted out of order the moment a rename moved one
        // entry (Action -> Button landed third, ahead of Autocomplete and
        // Avatar) and nothing noticed, because a hand-ordered list has nothing
        // that can notice. Sorting here means every consumer -- the site, the
        // MCP, the registry -- gets one order, and `PackageRegistryOrderTest`
        // fails if this sort is ever removed.
        $components = array_map(fn (array $r) => $r + [
            'blurb' => '',
            'inlineEdit' => in_array($r['slug'], self::INLINE_EDIT_COMPONENTS, true),
        ], [
            ['slug' => 'accordion', 'name' => 'Accordion'],
            ['slug' => 'accordion-panel', 'name' => 'AccordionPanel'],
            ['slug' => 'button', 'name' => 'Button', 'blurb' => 'The workhorse button — colors, states, icons, emoji, avatar, badge, loading. (formerly Action)'],
            ['slug' => 'autocomplete', 'name' => 'Autocomplete'],
            ['slug' => 'activity-light', 'name' => 'ActivityLight', 'blurb' => 'Activity on an edge between two parties - recency ramp, direction and an optional count.'],
            ['slug' => 'qr-code', 'name' => 'QrCode', 'blurb' => 'A QR code as an SVG, dependency-free - versions 1-40, L/M/Q/H, numeric/alphanumeric/byte selected automatically. QrCodePanel adds download (SVG, PNG), share and print; qrCodeSvg / qrCodePng write the files without rendering.'],
            ['slug' => 'avatar', 'name' => 'Avatar'],
            ['slug' => 'badge', 'name' => 'Badge'],
            ['slug' => 'brand', 'name' => 'Brand'],
            ['slug' => 'breadcrumbs', 'name' => 'Breadcrumbs'],
            ['slug' => 'calendar', 'name' => 'Calendar'],
            ['slug' => 'callout', 'name' => 'Callout'],
            ['slug' => 'card', 'name' => 'Card'],
            ['slug' => 'carousel', 'name' => 'Carousel'],
            ['slug' => 'chart', 'name' => 'Chart'],
            ['slug' => 'chat-drawer', 'name' => 'ChatDrawer'],
            ['slug' => 'chat-thread', 'name' => 'ChatThread', 'blurb' => 'Controlled message list for agent and support chat: sanitised markdown messages, approval cards an agent proposes and a human decides, internal notes, and a log that follows new messages only while you are at the bottom.'],
            ['slug' => 'code-block', 'name' => 'CodeBlock'],
            ['slug' => 'code-view', 'name' => 'CodeView', 'blurb' => 'Lightweight syntax-highlighted source view (HTML highlighted; fills height). Powers the Editor Source toggle.'],
            ['slug' => 'color-picker', 'name' => 'ColorPicker'],
            ['slug' => 'command', 'name' => 'Command'],
            ['slug' => 'composer', 'name' => 'Composer'],
            ['slug' => 'container', 'name' => 'Container', 'blurb' => 'Page shell with a max width and consistent gutters.'],
            ['slug' => 'content-reaction', 'name' => 'ContentReaction', 'blurb' => 'Emoji reactions on a comment, post or message - controlled value, multi or single mode, aggregate counts, a portalled keyboard picker that never closes on mouse-leave.'],
            ['slug' => 'content-renderer', 'name' => 'ContentRenderer'],
            ['slug' => 'context-menu', 'name' => 'ContextMenu'],
            ['slug' => 'dropdown', 'name' => 'Dropdown'],
            ['slug' => 'editor', 'name' => 'Editor'],
            ['slug' => 'emoji', 'name' => 'Emoji'],
            ['slug' => 'emoji-select', 'name' => 'EmojiSelect'],
            ['slug' => 'eyebrow', 'name' => 'Eyebrow', 'blurb' => 'Small uppercase kicker above a heading.'],
            ['slug' => 'faux-client', 'name' => 'FauxClient', 'blurb' => 'Browser / device / window chrome rendering real, interactive UI inside (with scale-to-fit).'],
            ['slug' => 'file-browser', 'name' => 'FileBrowser', 'blurb' => 'Remote-capable file/folder browser + directory picker — lazy async provider or streamed JSON snapshots, controlled selection, breadcrumb + editable path, ARIA tree keyboard nav.'],
            ['slug' => 'file-upload', 'name' => 'FileUpload'],
            ['slug' => 'full-screen', 'name' => 'FullScreen', 'blurb' => 'Controlled full-screen surface: viewport overlay by default, optional native Fullscreen API, Escape exits with focus and scroll restored.'],
            ['slug' => 'grid', 'name' => 'Grid', 'blurb' => 'Modular responsive grid.'],
            ['slug' => 'heading', 'name' => 'Heading'],
            ['slug' => 'hotkey-capture', 'name' => 'HotkeyCapture', 'blurb' => 'Records a keyboard shortcut as a normalised string; controlled, keycap display, Escape cancels, announced politely.'],
            ['slug' => 'icon', 'name' => 'Icon'],
            ['slug' => 'index-list', 'name' => 'IndexList', 'blurb' => 'Numbered index list for directories and tables of contents.'],
            ['slug' => 'input-tag', 'name' => 'InputTag'],
            ['slug' => 'field', 'name' => 'Field', 'blurb' => 'Accessible label, description and validation shell for custom form controls.'],
            ['slug' => 'input', 'name' => 'Input', 'blurb' => 'Text input with labels, validation, affixes and controlled value helpers.'],
            ['slug' => 'textarea', 'name' => 'Textarea', 'blurb' => 'Multi-line input with validation, controlled values and optional auto-resize.'],
            ['slug' => 'select', 'name' => 'Select', 'blurb' => 'Native or searchable listbox selection, including grouped and multi-select options.'],
            ['slug' => 'checkbox', 'name' => 'Checkbox', 'blurb' => 'Accessible boolean checkbox with controlled, indeterminate and validation states.'],
            ['slug' => 'checkbox-group', 'name' => 'CheckboxGroup', 'blurb' => 'Controlled multiple-choice checkbox group with horizontal and vertical layouts.'],
            ['slug' => 'radio-group', 'name' => 'RadioGroup', 'blurb' => 'Controlled single-choice radio group with accessible labels and descriptions.'],
            ['slug' => 'switch', 'name' => 'Switch', 'blurb' => 'Boolean toggle switch with controlled state, colors, labels and form support.'],
            ['slug' => 'slider', 'name' => 'Slider', 'blurb' => 'Single-value or range slider with marks and visible value formatting.'],
            ['slug' => 'multi-switch', 'name' => 'MultiSwitch', 'blurb' => 'Segmented toggle switch for selecting one value from multiple options.'],
            ['slug' => 'date-picker', 'name' => 'DatePicker', 'blurb' => 'Single-date, date-time or date-range input with controlled values.'],
            ['slug' => 'json-editor', 'name' => 'JsonEditor', 'blurb' => 'Key/value editing for nested JSON, where a keyMap imposes a declared data type on chosen paths — driving both how a value displays and which input edits it.'],
            ['slug' => 'kanban', 'name' => 'Kanban'],
            ['slug' => 'kbd', 'name' => 'Kbd', 'blurb' => 'Keyboard key rendering for shortcuts.'],
            ['slug' => 'magic-wand', 'name' => 'MagicWand'],
            ['slug' => 'marquee', 'name' => 'Marquee', 'blurb' => 'Auto-scrolling ticker strip — seamless wrap, px/s speed, opposing directions, fade edges, reduced-motion safe.'],
            // Media viewers (react-fancy 4.9.0)
            ['slug' => 'media-viewer', 'name' => 'MediaViewer', 'blurb' => 'Picks the right viewer (image / video / audio / PDF) from a mime or src; download fallback. Exports resolveMediaType.'],
            ['slug' => 'image-viewer', 'name' => 'ImageViewer', 'blurb' => 'Fit-to-container image with zoom / pan and a transparency checkerboard.'],
            ['slug' => 'image-pill', 'name' => 'ImagePill', 'blurb' => 'The composer\'s image attachment pill with a thumbnail preview on hover and keyboard focus - controlled open, src, file or a lazy loadThumbnail with loading and error states, so sent messages show the same pill.'],
            ['slug' => 'pull-quote', 'name' => 'PullQuote', 'blurb' => 'Editorial pull quote with optional attribution.'],
            ['slug' => 'section', 'name' => 'Section', 'blurb' => 'Vertical section rhythm with optional divider.'],
            ['slug' => 'stat', 'name' => 'Stat', 'blurb' => 'Single metric with label, value and delta.'],
            ['slug' => 'stat-list', 'name' => 'StatList', 'blurb' => 'Row of Stat items.'],
            ['slug' => 'video-viewer', 'name' => 'VideoViewer', 'blurb' => 'Native video controls with poster and fit.'],
            ['slug' => 'audio-viewer', 'name' => 'AudioViewer', 'blurb' => 'Themed card around the native audio player.'],
            ['slug' => 'streaming-audio', 'name' => 'StreamingAudio', 'blurb' => 'Controlled player for server-hosted MP3s and Icecast / Shoutcast live streams on native audio: station picker, LIVE badge, reconnect with backoff, Media Session.'],
            // Channels (react-fancy 6.26.0): a channel is one track, a playlist or
            // a live stream, and one ChannelPlayerValue drives every part.
            ['slug' => 'channel-player', 'name' => 'ChannelPlayer', 'blurb' => 'Controlled player for every channel kind - a single track, a playlist or a live stream - on native audio / video or a provider embed: shuffle, repeat, seek, reconnect with backoff, Media Session.'],
            ['slug' => 'channel-guide', 'name' => 'ChannelGuide', 'blurb' => 'The channel list as rows or cards: each channel\'s kind, track count or live status, and aria-current on the one that is on.'],
            ['slug' => 'playlist', 'name' => 'Playlist', 'blurb' => 'A channel\'s tracks: play, shuffle, repeat, keyboard reorder, remove and add from a library, with agent-proposed edits held for Accept / Reject.'],
            ['slug' => 'media-queue', 'name' => 'MediaQueue', 'blurb' => 'Up next, in play order: follows the shuffle order, wraps with repeat all, and jumps to a queued track.'],
            ['slug' => 'track-item', 'name' => 'TrackItem', 'blurb' => 'One track as a row - position, artwork, title, artist, duration, a now-playing mark and room for actions.'],
            ['slug' => 'now-playing', 'name' => 'NowPlaying', 'blurb' => 'What is on: artwork, title and artist, or a live channel\'s name, what is on air and its badge.'],
            ['slug' => 'live-badge', 'name' => 'LiveBadge', 'blurb' => 'Live, starting, offline or ended as a Badge, from a status the host supplies.'],
            ['slug' => 'media-embed', 'name' => 'MediaEmbed', 'blurb' => 'YouTube, Vimeo, Twitch or a registered provider in a sandboxed iframe; a poster until played, so nothing loads from the provider before that.'],
            ['slug' => 'pdf-viewer', 'name' => 'PdfViewer', 'blurb' => 'Inline PDF via <object> / <iframe> with a download fallback.'],
            ['slug' => 'drawer', 'name' => 'Drawer', 'blurb' => 'Panel that slides in from any edge — viewport-level, or attached inside a Card or layout pane.'],
            ['slug' => 'menu', 'name' => 'Menu'],
            ['slug' => 'mobile-menu', 'name' => 'MobileMenu'],
            ['slug' => 'modal', 'name' => 'Modal'],
            ['slug' => 'mood-meter', 'name' => 'MoodMeter'],
            ['slug' => 'navbar', 'name' => 'Navbar'],
            ['slug' => 'notification-bell', 'name' => 'NotificationBell', 'blurb' => 'Icon button with an unread count - controlled count and open, a capped badge, and the count said in words in a polite status region. Works as the child of Popover.Trigger or Dropdown.Trigger.'],
            ['slug' => 'notification-inbox', 'name' => 'NotificationInbox', 'blurb' => 'Controlled list of JSON notifications - mark read, mark all read and per-item actions as events, relative times through Intl, read state said in words, router links through linkComponent.'],
            ['slug' => 'number-field', 'name' => 'NumberField', 'blurb' => 'Numeric field with a number or null value: blank stays null, partial text never emits a wrong number, and the wheel does not change it.'],
            ['slug' => 'phone-input', 'name' => 'PhoneInput', 'blurb' => 'Country picker and number producing E.164 or null, with a length plausibility check; the number stays left-to-right in RTL. Validate on the server.'],
            ['slug' => 'otp-input', 'name' => 'OtpInput'],
            ['slug' => 'pagination', 'name' => 'Pagination'],
            ['slug' => 'paste-pills', 'name' => 'PastePills', 'blurb' => 'The paste-pill core Composer, PromptInput and Input share: hold a long paste or a pasted image as a pill, and post pasted files with the form.'],
            ['slug' => 'pillbox', 'name' => 'Pillbox'],
            ['slug' => 'popover', 'name' => 'Popover'],
            ['slug' => 'portal', 'name' => 'Portal'],
            ['slug' => 'profile', 'name' => 'Profile'],
            ['slug' => 'progress', 'name' => 'Progress'],
            ['slug' => 'prompt-input', 'name' => 'PromptInput'],
            ['slug' => 'reason-tag', 'name' => 'ReasonTag'],
            ['slug' => 'reorderable-grid', 'name' => 'ReorderableGrid', 'blurb' => 'Reorder grid cells in place by pointer or keyboard: controlled id order, row-major columns, locked cells, aria-live announcements and an agent-friendly moveItem().'],
            ['slug' => 'resizable-panels', 'name' => 'ResizablePanels', 'blurb' => 'Two panels with an accessible, draggable separator: a percentage split, keyboard steps, and a commit event to persist the size.'],
            ['slug' => 'separator', 'name' => 'Separator'],
            ['slug' => 'setup-wizard', 'name' => 'SetupWizard', 'blurb' => 'Controlled, one-step-at-a-time setup guide for a third-party service: who does each step (You or Your agent), Open links, copy buttons, agent prompts, {{token}} filling and an optional live check.'],
            ['slug' => 'sidebar', 'name' => 'Sidebar'],
            ['slug' => 'skeleton', 'name' => 'Skeleton'],
            ['slug' => 'skip-link', 'name' => 'SkipLink', 'blurb' => 'A "Skip to content" link (WCAG 2.4.1) - hidden until focused but still in the tab order, moves focus to the target, and keeps a hash router out of it.'],
            ['slug' => 'stepper', 'name' => 'Stepper'],
            ['slug' => 'sticky-note', 'name' => 'StickyNote'],
            ['slug' => 'table', 'name' => 'Table'],
            ['slug' => 'virtual-list', 'name' => 'VirtualList', 'blurb' => 'Windowed list for tens of thousands of rows - measured variable heights, deep links by row id, tail-follow.'],
            ['slug' => 'tabs', 'name' => 'Tabs'],
            ['slug' => 'text', 'name' => 'Text'],
            ['slug' => 'time-grid', 'name' => 'TimeGrid'],
            ['slug' => 'timeline', 'name' => 'Timeline'],
            ['slug' => 'time-picker', 'name' => 'TimePicker'],
            ['slug' => 'toast', 'name' => 'Toast'],
            ['slug' => 'tooltip', 'name' => 'Tooltip'],
            ['slug' => 'tree-nav', 'name' => 'TreeNav'],
        ]);

        usort($components, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return $components;
    }

    /**
     * fancy-graph (CC-fancy-0062): a knowledge-graph viewer. The core entry is
     * the 2D canvas and never imports three; `/three` is the 3D view on
     * fancy-3d-three's Stage, which is an OPTIONAL peer.
     *
     * @return array<string, mixed>
     */
    private static function fancyGraph(): array
    {
        return [
            'slug' => 'fancy-graph',
            'name' => 'fancy-graph',
            'tagline' => 'Knowledge-graph map viewer: a controlled <GraphView> over plain JSON nodes and links, with pluggable layout, physics and rendering, ready-made view presets, light, dark or custom themes, controlled layer visibility and an opt-in controls overlay on react-fancy (/controls). 2D canvas in the core; 3D on the /three subpath through fancy-3d-three.',
            'npm' => '@particle-academy/fancy-graph',
            'repo' => 'Particle-Academy/fancy-graph',
            'language' => 'TypeScript',
            'pairs' => ['fancy-3d-three'],
            'components' => [
                ['slug' => 'graph-view', 'name' => 'GraphView', 'blurb' => '2D canvas graph view: network, radial, hierarchy and clustered presets, controlled selection, hover, focus, search and camera, keyboard and gamepad stepping along links, stable data-fancy-graph handles.'],
                ['slug' => 'graph-view-3d', 'name' => 'GraphView3D', 'blurb' => '3D graph view on a fancy-3d-three Stage (the /three subpath): network, cosmos and layered presets, orbit, fly-to and follow, the same controlled props as GraphView.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyMap(): array
    {
        return [
            'slug' => 'fancy-map',
            'name' => 'fancy-map',
            'tagline' => 'Engine-agnostic Map — one <Map> API over OpenStreetMap (Leaflet) + Google Maps, live position tracking, and a Human+ MCP bridge for cohabited human/agent maps.',
            'npm' => '@particle-academy/fancy-map',
            'repo' => 'Particle-Academy/fancy-map',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'map', 'name' => 'Map', 'blurb' => 'Controlled map surface — view/markers/selection, live tracking (follow + useGeolocationTrack), stable data-map-marker-id handles, SSR-safe. Swap providers (leafletProvider / googleProvider) with one prop.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyWhiteboard(): array
    {
        return [
            'slug' => 'fancy-whiteboard',
            'name' => 'fancy-whiteboard',
            'tagline' => 'Transport-agnostic collaborative board — sticky notes, freeform pen, connectors, presence cursors.',
            'npm' => '@particle-academy/fancy-whiteboard',
            'repo' => 'Particle-Academy/fancy-whiteboard',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'board', 'name' => 'Board', 'blurb' => 'Root canvas component.'],
                ['slug' => 'sticky-note', 'name' => 'StickyNote', 'blurb' => 'Sticky note item type.'],
                ['slug' => 'cursor-layer', 'name' => 'CursorLayer', 'blurb' => 'Multi-user cursor presence.'],
                ['slug' => 'connector', 'name' => 'Connector', 'blurb' => 'Edge between items.'],
                ['slug' => 'shape', 'name' => 'Shape', 'blurb' => 'Geometric shapes.'],
                ['slug' => 'drawing', 'name' => 'Drawing', 'blurb' => 'Freeform pen strokes.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyDiff(): array
    {
        return [
            'slug' => 'fancy-diff',
            'name' => 'fancy-diff',
            'tagline' => 'Human+ side-by-side document diff with hunk acceptance — a client-side, zero-dep diff engine or a git unified-diff datasource.',
            'npm' => '@particle-academy/fancy-diff',
            'repo' => 'Particle-Academy/fancy-diff',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'fancy-diff', 'name' => 'FancyDiff', 'blurb' => 'Controlled split / inline diff viewer; per-hunk accept/reject with a merged result, render-prop customization, and a git unified-diff datasource.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyPixel(): array
    {
        return [
            'slug' => 'fancy-pixel',
            'name' => 'fancy-pixel',
            'tagline' => 'Embeddable Showcase verification badge + liveness/collection beacon — Badge / Mark / Beacon styles, placed or floating, Shadow-DOM isolated. Drops in via a <script> tag or mountPixel().',
            'npm' => '@particle-academy/fancy-pixel',
            'repo' => 'Particle-Academy/fancy-pixel',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'pixel', 'name' => 'FancyPixel', 'blurb' => 'Embeddable verification badge + collection beacon — Badge / Mark / Beacon styles, placed or floating, rendered into an open Shadow DOM with a stable data-fancy-badge handle.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyArtboard(): array
    {
        return [
            'slug' => 'fancy-artboard',
            'name' => 'fancy-artboard',
            'tagline' => 'Figma-style design canvas for Human+ UX — a pan/zoom board of image / HTML / live-JSX frames grouped into sections, with focus mode, drag-reorder, sticky notes, and PNG/HTML export.',
            'npm' => '@particle-academy/fancy-artboard',
            'repo' => 'Particle-Academy/fancy-artboard',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'artboard', 'name' => 'ArtBoard', 'blurb' => 'Controlled pan/zoom canvas root.'],
                ['slug' => 'art-piece', 'name' => 'ArtPiece', 'blurb' => 'A design frame — image / HTML / live JSX.'],
                ['slug' => 'artboard-section', 'name' => 'ArtBoard.Section', 'blurb' => 'Titled group of pieces.'],
                ['slug' => 'artboard-note', 'name' => 'ArtBoard.Note', 'blurb' => 'Sticky note placed in the canvas world.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyFlow(): array
    {
        return [
            'slug' => 'fancy-flow',
            'name' => 'fancy-flow',
            'tagline' => 'Headless workflow engine + an optional React Flow editor — built-in trigger, logic, data, AI, human-in-the-loop and terminal nodes, a topological executor, and a FlowRunnerUx flow→UX bridge. The editor designs graphs; `/engine` runs them with zero React on a server, worker, or CLI (runtime twins: fancy-flow-php, fancy-flow-py).',
            'npm' => '@particle-academy/fancy-flow',
            'repo' => 'Particle-Academy/fancy-flow',
            'language' => 'TypeScript',
            'showcase' => '/features/flow',
            'components' => [
                ['slug' => 'flow-editor', 'name' => 'FlowEditor', 'blurb' => 'Main editor canvas.'],
                // Blurbs render as PLAIN TEXT on the package page — no markdown.
                // Backticks here show up as backticks.
                ['slug' => 'flow-viewer', 'name' => 'FlowViewer', 'blurb' => 'A workflow, read-only — by construction, not by a prop. The canvas variant draws the graph; the list variant renders nodes as rows for docs, narrow columns and print, where a pan-zoom surface cannot go. Pass statuses and the same component shows what a run did.'],
                ['slug' => 'use-flow-state', 'name' => 'useFlowState', 'blurb' => 'Controlled state hook.'],
                ['slug' => 'use-flow-run', 'name' => 'useFlowRun', 'blurb' => 'Executor hook.'],
                ['slug' => 'run-flow', 'name' => 'runFlow', 'blurb' => 'Headless topological runner — /engine, zero React.'],
                ['slug' => 'flow-runner-ux', 'name' => 'FlowRunnerUx', 'blurb' => 'Flow-driven UX bridge — host effects become flow nodes (/ux).'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancySheets(): array
    {
        return [
            'slug' => 'fancy-sheets',
            'name' => 'fancy-sheets',
            'tagline' => 'Full spreadsheet with formulas, multi-sheet workbooks, clipboard, CSV import/export.',
            'npm' => '@particle-academy/fancy-sheets',
            'repo' => 'Particle-Academy/fancy-sheets',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'sheet-workbook', 'name' => 'SheetWorkbook', 'blurb' => 'Root workbook component.'],
                ['slug' => 'create-empty-workbook', 'name' => 'createEmptyWorkbook', 'blurb' => 'Workbook factory.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyDocs(): array
    {
        return [
            'slug' => 'fancy-docs',
            'name' => '@particle-academy/fancy-docs',
            'tagline' => 'A last-word document (docx) rendered the way Word renders it -- pages, running header and footer, run and paragraph styling, tables with fills, borders and spans -- in the FauxClient frame with zoom and full screen. The docx member of the file viewers.',
            'npm' => '@particle-academy/fancy-docs',
            'repo' => 'Particle-Academy/fancy-docs',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'doc-viewer', 'name' => 'DocViewer', 'blurb' => 'A last-word Doc as Word renders it, framed.'],
                ['slug' => 'doc-file-view', 'name' => 'DocFileView', 'blurb' => 'The docx viewer for fancy-code FileViewer (registerOfficeViewer).'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancySlides(): array
    {
        return [
            'slug' => 'fancy-slides',
            'name' => 'fancy-slides',
            'tagline' => 'Presentation editor + web viewer — Google-Slides-style deck authoring with JSON-friendly schema, full keyboard viewer, and an agent bridge.',
            'npm' => '@particle-academy/fancy-slides',
            'repo' => 'Particle-Academy/fancy-slides',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'slide-viewer', 'name' => 'SlideViewer', 'blurb' => 'Read-only full-screen viewer with keyboard nav.'],
                ['slug' => 'presenter-view', 'name' => 'PresenterView', 'blurb' => 'Speaker-only side view — current slide + next slide + notes + clock + timer.'],
                ['slug' => 'slide', 'name' => 'Slide', 'blurb' => 'Single-slide renderer — shared by viewer + editor + thumbnails.'],
                ['slug' => 'deck-editor', 'name' => 'DeckEditor', 'blurb' => 'Full editor — rail + canvas + inspector + toolbar.'],
                ['slug' => 'text-element', 'name' => 'TextElement', 'blurb' => 'Slide text element renderer.'],
                ['slug' => 'image-element', 'name' => 'ImageElement', 'blurb' => 'Slide image element renderer.'],
                ['slug' => 'shape-element', 'name' => 'ShapeElement', 'blurb' => 'SVG shape primitives — rect / ellipse / line / arrow / triangle.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyCode(): array
    {
        return [
            'slug' => 'fancy-code',
            'name' => 'fancy-code',
            'tagline' => 'Lightweight embedded code editor — custom engine, no Monaco / CodeMirror / Shiki.',
            'npm' => '@particle-academy/fancy-code',
            'repo' => 'Particle-Academy/fancy-code',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'code-editor', 'name' => 'CodeEditor', 'blurb' => 'Editor surface — controlled value, language + theme registries, and a diffBase gutter with live change marks (added / modified / deleted).'],
                ['slug' => 'markdown-editor', 'name' => 'MarkdownEditor', 'blurb' => 'Markdown editor + live preview.'],
                ['slug' => 'file-viewer', 'name' => 'FileViewer', 'blurb' => 'Unified file viewer — CodeEditor for text, react-fancy MediaViewer for image / video / audio / PDF; resolveFileKind decides.'],
            ],
        ];
    }

    /**
     * Catalog + FMS — a vendorable React UI block (`npx fancy-cli@latest add
     * catalog-fms`) + the Shop-n-Sub starter kit. Not a published npm/Composer
     * package: the components are authored in this showcase and shipped through
     * the fancy-ui registry, so the entry carries `cli` (the add command) and
     * `kit` / `pairs` instead of `npm` / `repo`. `kind: block` renders the
     * component grid + the block landing in Packages/Show.
     *
     * @return array<string, mixed>
     */
    private static function catalogFms(): array
    {
        return [
            'slug' => 'catalog-fms',
            'name' => 'Catalog + FMS',
            'tagline' => 'Storefront + admin UI for subscriptions and metered features — pricing tables, a plan-comparison matrix, feature gating, and a plan/perks editor. Vendor the React block, or grab the Shop-n-Sub starter kit.',
            'language' => 'TypeScript',
            'cli' => 'npx fancy-cli@latest add catalog-fms',
            'kit' => 'shop-n-sub',
            'pairs' => ['laravel-catalog', 'laravel-fms', 'fancy-catalog-js', 'fancy-features-js'],
            'components' => [
                ['slug' => 'pricing-table', 'name' => 'PricingTable', 'blurb' => 'Plan cards with a controlled billing-interval toggle + checkout CTA.'],
                ['slug' => 'feature-matrix', 'name' => 'FeatureMatrix', 'blurb' => 'Plan × feature comparison — boolean check / resource limit.'],
                ['slug' => 'feature-gate', 'name' => 'FeatureGate', 'blurb' => 'Gate content behind an FMS entitlement (access + quota) with an upgrade prompt.'],
                ['slug' => 'plan-features-editor', 'name' => 'PlanFeaturesEditor', 'blurb' => 'Admin editor to attach features + set per-plan limits.'],
            ],
        ];
    }

    private static function fancyTerm(): array
    {
        return [
            'slug' => 'fancy-term',
            'name' => 'fancy-term',
            'tagline' => 'Human+ Terminal — a controlled, themeable <Terminal> over xterm.js with hooks and an MCP-bridgeable surface agents read + drive.',
            'npm' => '@particle-academy/fancy-term',
            'repo' => 'Particle-Academy/fancy-term',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'terminal', 'name' => 'Terminal', 'blurb' => 'Controlled xterm.js terminal — agent-bridgeable.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyTui(): array
    {
        return [
            'slug' => 'fancy-tui',
            'name' => 'fancy-tui',
            'tagline' => 'Ink components for Human+ terminal apps — consistent layout, controlled inputs, scrollback-safe conversations, and durable push + inbox MCP workflows.',
            'npm' => '@particle-academy/fancy-tui',
            'repo' => 'Particle-Academy/fancy-tui',
            'language' => 'TypeScript',
            'showcase' => '/features/tui',
            'registry_prefix' => 'tui-',
            'pairs' => ['agent-integrations', 'fancy-term'],
            'components' => [
                ['slug' => 'fancy-tui-provider', 'name' => 'FancyTuiProvider', 'blurb' => 'Theme, terminal capabilities, and resize-aware viewport context.'],
                ['slug' => 'screen', 'name' => 'Screen', 'blurb' => 'Full-width root terminal layout.'],
                ['slug' => 'box', 'name' => 'Box', 'blurb' => 'Typed Ink/Yoga box primitive.'],
                ['slug' => 'stack', 'name' => 'Stack', 'blurb' => 'Token-spaced vertical layout.'],
                ['slug' => 'row', 'name' => 'Row', 'blurb' => 'Token-spaced horizontal layout.'],
                ['slug' => 'column', 'name' => 'Column', 'blurb' => 'Semantic vertical column.'],
                ['slug' => 'spacer', 'name' => 'Spacer', 'blurb' => 'Flexible Yoga spacer.'],
                ['slug' => 'separator', 'name' => 'Separator', 'blurb' => 'Horizontal or vertical labeled rule.'],
                ['slug' => 'panel', 'name' => 'Panel', 'blurb' => 'Bordered region with focus and tone states.'],
                ['slug' => 'card', 'name' => 'Card', 'blurb' => 'Compound header, body, and footer surface.'],
                ['slug' => 'header', 'name' => 'Header', 'blurb' => 'Application title, subtitle, and status.'],
                ['slug' => 'status-bar', 'name' => 'StatusBar', 'blurb' => 'Left, center, and right status regions.'],
                ['slug' => 'responsive', 'name' => 'Responsive', 'blurb' => 'Terminal-width-aware conditional layout.'],
                ['slug' => 'sidebar', 'name' => 'Sidebar', 'blurb' => 'Compact controlled navigation rail.'],
                ['slug' => 'text', 'name' => 'Text', 'blurb' => 'Theme-aware terminal text.'],
                ['slug' => 'heading', 'name' => 'Heading', 'blurb' => 'Semantic terminal heading levels.'],
                ['slug' => 'key-hint', 'name' => 'KeyHint', 'blurb' => 'Keyboard shortcut label.'],
                ['slug' => 'badge', 'name' => 'Badge', 'blurb' => 'Compact semantic status badge.'],
                ['slug' => 'callout', 'name' => 'Callout', 'blurb' => 'Toned informational panel.'],
                ['slug' => 'spinner', 'name' => 'Spinner', 'blurb' => 'Animated activity indicator.'],
                ['slug' => 'progress', 'name' => 'Progress', 'blurb' => 'Determinate text-mode progress bar.'],
                ['slug' => 'activity-indicator', 'name' => 'ActivityIndicator', 'blurb' => 'Idle, pending, success, and failure marker.'],
                ['slug' => 'timeline', 'name' => 'Timeline', 'blurb' => 'Vertical event and activity history.'],
                ['slug' => 'button', 'name' => 'Button', 'blurb' => 'Stable-handle terminal action.'],
                ['slug' => 'form', 'name' => 'Form', 'blurb' => 'Token-spaced form shell.'],
                ['slug' => 'field', 'name' => 'Field', 'blurb' => 'Label, description, error, and input composition.'],
                ['slug' => 'input', 'name' => 'Input', 'blurb' => 'Controlled single-line input.'],
                ['slug' => 'multiline-input', 'name' => 'MultilineInput', 'blurb' => 'Grapheme-aware buffer, cursor, selection, and enhanced keyboard support.'],
                ['slug' => 'checkbox', 'name' => 'Checkbox', 'blurb' => 'Controlled boolean choice.'],
                ['slug' => 'checkbox-group', 'name' => 'CheckboxGroup', 'blurb' => 'Controlled multiple-choice list.'],
                ['slug' => 'radio-group', 'name' => 'RadioGroup', 'blurb' => 'Controlled exclusive-choice list.'],
                ['slug' => 'switch', 'name' => 'Switch', 'blurb' => 'Controlled on/off setting.'],
                ['slug' => 'multi-switch', 'name' => 'MultiSwitch', 'blurb' => 'Segmented terminal option switch.'],
                ['slug' => 'select', 'name' => 'Select', 'blurb' => 'Controlled selection list.'],
                ['slug' => 'autocomplete', 'name' => 'Autocomplete', 'blurb' => 'Query-filtered selection.'],
                ['slug' => 'pillbox', 'name' => 'Pillbox', 'blurb' => 'Controlled removable-value list.'],
                ['slug' => 'slider', 'name' => 'Slider', 'blurb' => 'Keyboard-adjustable numeric control.'],
                ['slug' => 'tabs', 'name' => 'Tabs', 'blurb' => 'Controlled terminal tab navigation.'],
                ['slug' => 'accordion', 'name' => 'Accordion', 'blurb' => 'Controlled expandable sections.'],
                ['slug' => 'menu', 'name' => 'Menu', 'blurb' => 'Stable-handle action menu.'],
                ['slug' => 'modal', 'name' => 'Modal', 'blurb' => 'Opaque centered overlay, with an inline fallback.'],
                ['slug' => 'drawer', 'name' => 'Drawer', 'blurb' => 'Edge-anchored panel — any side, attachable to a region.'],
                ['slug' => 'command', 'name' => 'Command', 'blurb' => 'Searchable command palette.'],
                ['slug' => 'table', 'name' => 'Table', 'blurb' => 'Typed table with stable row identities.'],
                ['slug' => 'tree-nav', 'name' => 'TreeNav', 'blurb' => 'Controlled hierarchy navigation.'],
                ['slug' => 'file-browser', 'name' => 'FileBrowser', 'blurb' => 'Controlled path and file selection.'],
                ['slug' => 'markdown', 'name' => 'Markdown', 'blurb' => 'ANSI Markdown for headings, lists, emphasis, and code.'],
                ['slug' => 'code-view', 'name' => 'CodeView', 'blurb' => 'Syntax-highlighted terminal code.'],
                ['slug' => 'message-list', 'name' => 'MessageList', 'blurb' => 'Scrollback-safe committed messages using Ink Static.'],
                ['slug' => 'live-region', 'name' => 'LiveRegion', 'blurb' => 'Mutable activity below committed scrollback.'],
                ['slug' => 'tool-call', 'name' => 'ToolCall', 'blurb' => 'Agent tool status and detail row.'],
                ['slug' => 'composer', 'name' => 'Composer', 'blurb' => 'Multiline prompt with Enter submit and Alt+Enter newline.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyEcharts(): array
    {
        return [
            'slug' => 'fancy-echarts',
            'name' => 'fancy-echarts',
            'tagline' => 'Typed React wrapper around Apache ECharts — every chart type from a single <EChart> component, lazy module registration, four built-in themes.',
            'npm' => '@particle-academy/fancy-echarts',
            'repo' => 'Particle-Academy/fancy-echarts',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'echart', 'name' => 'EChart', 'blurb' => 'Generic chart wrapper.'],
                ['slug' => 'echart-3d', 'name' => 'EChart3D', 'blurb' => '3D chart wrapper (globe / surface / scatter3D).'],
                ['slug' => 'echart-graphic', 'name' => 'EChartGraphic', 'blurb' => 'Imperative graphic layer for annotations.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    /** @return array<string,mixed> */
    private static function laravelCourses(): array
    {
        return [
            'slug' => 'laravel-courses',
            'name' => 'laravel-courses',
            'tagline' => 'Curriculums, courses, modules, lessons, tests, enrollments, attempts and certificates for Laravel. API-only — the host owns the user model and the UI. Writes are deny-by-default behind AuthorizesCourseAdmin; reading the catalogue and verifying a certificate stay public.',
            'composer' => 'particle-academy/laravel-courses',
            'repo' => 'Particle-Academy/laravel-courses',
            'language' => 'PHP',
            'pairs' => ['classroom', 'teachers-aid'],
        ];
    }

    /** @return array<string,mixed> */
    private static function classroom(): array
    {
        return [
            'slug' => 'classroom',
            'name' => 'classroom',
            'tagline' => 'The learner surface for laravel-courses: browse a curriculum, work through a course, sit a graded test, collect a certificate. This is what the '.Brand::NAME.' Curriculum at /learn runs on.',
            'npm' => '@particle-academy/classroom',
            'repo' => 'Particle-Academy/classroom',
            'language' => 'TypeScript',
            'pairs' => ['laravel-courses'],
            'components' => [
                ['slug' => 'curriculum-overview', 'name' => 'CurriculumOverview', 'blurb' => 'A curriculum and its courses, with per-course progress and enrollment state.'],
                ['slug' => 'course-player', 'name' => 'CoursePlayer', 'blurb' => 'The course itself — modules, lessons, progress, what is next, and the graded test.'],
                ['slug' => 'lesson-view', 'name' => 'LessonView', 'blurb' => 'One lesson: text, video or mixed, with a mark-complete action.'],
                ['slug' => 'test-runner', 'name' => 'TestRunner', 'blurb' => 'An attempt end to end — questions, confirm-before-submit, and the result. Renders an ungraded attempt as awaiting grading rather than a failure.'],
                ['slug' => 'question-renderer', 'name' => 'QuestionRenderer', 'blurb' => 'One question of any of the four types: multiple choice, multiple select, true/false, short answer.'],
                ['slug' => 'certificate-view', 'name' => 'CertificateView', 'blurb' => 'An issued certificate and its verification code. Deliberately literal-coloured so it looks the same on every theme.'],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private static function teachersAid(): array
    {
        return [
            'slug' => 'teachers-aid',
            'name' => 'teachers-aid',
            'tagline' => 'The TAC authoring agent: reads course material and PROPOSES curriculum, course and test changes. Propose-then-apply is structural — the tools hold no repository or connection, so there is no code path from a tool call to a write, and a prompt injection inside an uploaded handbook still cannot change anything. LLM-library agnostic behind one ChatDriver seam.',
            'composer' => 'particle-academy/teachers-aid',
            'repo' => 'Particle-Academy/teachers-aid',
            'language' => 'PHP',
            'pairs' => ['teachers-aid-ui', 'laravel-courses'],
        ];
    }

    /** @return array<string,mixed> */
    private static function teachersAidUi(): array
    {
        return [
            'slug' => 'teachers-aid-ui',
            'name' => 'teachers-aid-ui',
            'tagline' => 'The React surface for the TAC authoring agent — chat transcript, a composer with file drop for handbooks and decks, and the plan-review approval surface where a human turns a proposal into a change. Transport-agnostic: no router, no HTTP client.',
            'npm' => '@particle-academy/teachers-aid-ui',
            'repo' => 'Particle-Academy/teachers-aid-ui',
            'language' => 'TypeScript',
            'pairs' => ['teachers-aid'],
            'components' => [
                ['slug' => 'teachers-aid-chat', 'name' => 'TeachersAidChat', 'blurb' => 'The whole surface — transcript, composer and plan review in one.'],
                ['slug' => 'chat-transcript', 'name' => 'ChatTranscript', 'blurb' => 'The conversation. Agent output renders sanitised, because a reply is model output and an uploaded file can talk a model into emitting markup.'],
                ['slug' => 'message-composer', 'name' => 'MessageComposer', 'blurb' => 'Input with file drop — handbooks, decks, question banks.'],
                ['slug' => 'plan-review', 'name' => 'PlanReview', 'blurb' => 'The trust boundary made visible: per-operation accept/reject on a proposed change plan. Never auto-applies.'],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private static function laravelJobs(): array
    {
        return [
            'slug' => 'laravel-jobs',
            'name' => 'laravel-jobs',
            'tagline' => 'Job postings and applications for Laravel. The host owns the user and employer models; two deny-by-default contracts mean removing a binding switches the feature off rather than opening it up. Publish denials carry a code and meta so your own UI can react.',
            'composer' => 'particle-academy/laravel-jobs',
            'repo' => 'Particle-Academy/laravel-jobs',
            'language' => 'PHP',
            'pairs' => ['job-board'],
        ];
    }

    /** @return array<string,mixed> */
    private static function jobBoard(): array
    {
        return [
            'slug' => 'job-board',
            'name' => 'job-board',
            'tagline' => 'The React surface for laravel-jobs — a public board, employer posting management, and candidate applications. The UI is never the authorization: the backend gates deny-by-default, so assume every action a component renders will also be attempted directly against the API.',
            'npm' => '@particle-academy/job-board',
            'repo' => 'Particle-Academy/job-board',
            'language' => 'TypeScript',
            'pairs' => ['laravel-jobs'],
            'components' => [
                ['slug' => 'job-board', 'name' => 'JobBoard', 'blurb' => 'The public list, with filters.'],
                ['slug' => 'job-detail', 'name' => 'JobDetail', 'blurb' => 'A single posting.'],
                ['slug' => 'apply-form', 'name' => 'ApplyForm', 'blurb' => 'A candidate application. Anonymous applications are supported by the backend.'],
                ['slug' => 'job-posting-form', 'name' => 'JobPostingForm', 'blurb' => 'Create or edit a posting, employer side.'],
                ['slug' => 'employer-job-list', 'name' => 'EmployerJobList', 'blurb' => 'An employer\'s own postings and their draft / published / closed status.'],
                ['slug' => 'application-list', 'name' => 'ApplicationList', 'blurb' => 'Applications against a posting, through the six-state status flow.'],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private static function fancyMlmUi(): array
    {
        return [
            'slug' => 'fancy-mlm-ui',
            'name' => 'fancy-mlm-ui',
            'tagline' => 'React surfaces for the fancy-mlm referral engine — a controlled DownlineTree (unilevel / binary / matrix), a CommissionStatement ledger, RankProgress toward the next tier, and ReferralStats for referral-code conversion. Pairs with particle-academy/fancy-mlm (PHP) or @particle-academy/fancy-mlm (Node).',
            'npm' => '@particle-academy/fancy-mlm-ui',
            'repo' => 'Particle-Academy/fancy-mlm-ui',
            'language' => 'TypeScript',
            'pairs' => ['fancy-mlm', 'fancy-mlm-js'],
            'components' => [
                ['slug' => 'downline-tree', 'name' => 'DownlineTree', 'blurb' => 'Controlled network tree — collapsible nodes, per-member tier/volume, selection + onChange. Renders unilevel, binary, and matrix shapes from a flat member list.'],
                ['slug' => 'commission-statement', 'name' => 'CommissionStatement', 'blurb' => 'Per-period earnings ledger — level, source member, tier multiplier, and amount per row, with a paid/pending status and totals.'],
                ['slug' => 'rank-progress', 'name' => 'RankProgress', 'blurb' => 'Progress toward the next rank/tier — current volume vs threshold, with the requirement gap.'],
                ['slug' => 'referral-stats', 'name' => 'ReferralStats', 'blurb' => 'Referral scans, unique visitors, signups and conversion per code, scope or member — a bar chart of one metric over a table of all four, fed the engines\' stats() rows as-is. Fully controlled, with data-mlm-* handles.'],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private static function fancyFunLabUi(): array
    {
        return [
            'slug' => 'fancy-fun-lab-ui',
            'name' => 'fancy-fun-lab-ui',
            'tagline' => 'React surfaces for laravel-fun-lab, built from react-fancy: a profile summary with per-metric levels, a leaderboard by XP, achievements or prizes (overall or for one gamed metric, over a period), an achievement grid, a live XP feed and a level-up announcement. Controlled, fed the Fun Lab REST API\'s own shapes, with rate-limited polite announcements and RTL. Pairs with particle-academy/laravel-fun-lab.',
            'npm' => '@particle-academy/fancy-fun-lab-ui',
            'repo' => 'Particle-Academy/fancy-fun-lab-ui',
            'language' => 'TypeScript',
            'pairs' => ['laravel-fun-lab'],
            'components' => [
                ['slug' => 'fun-lab-achievement-grid', 'name' => 'FunLabAchievementGrid', 'blurb' => 'Earned and locked achievements as tiles, with a controlled earned / locked / all filter. Each tile says "Earned" or "Locked" in words, never by colour alone.'],
                ['slug' => 'fun-lab-leaderboard', 'name' => 'FunLabLeaderboard', 'blurb' => 'A ranked table by XP, achievements or prizes, overall or for one gamed metric (laravel-fun-lab 0.7.0+), over a period, a page at a time. Every control is controlled; the viewer\'s row is marked "(You)" and aria-current.'],
                ['slug' => 'fun-lab-level-up', 'name' => 'FunLabLevelUp', 'blurb' => 'A level-up announcement for a metric.level-reached broadcast: the level, its name and the achievements it granted. Takes no focus; the celebration runs only without reduced motion.'],
                ['slug' => 'fun-lab-profile-summary', 'name' => 'FunLabProfileSummary', 'blurb' => 'Total XP, achievements and prizes, then each gamed metric\'s level and progress to the next, said in words beside every bar.'],
                ['slug' => 'fun-lab-xp-feed', 'name' => 'FunLabXpFeed', 'blurb' => 'A running list of xp.awarded and metric.level-reached broadcasts, newest first, spoken through one polite live region that folds a burst into a single summary.'],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private static function fancyComplianceUi(): array
    {
        return [
            'slug' => 'fancy-compliance-ui',
            'name' => 'fancy-compliance-ui',
            'tagline' => 'A consent banner, a preferences dialog, script gating, and consent history, data export and account deletion panels for React, built from react-fancy. Reject is exactly as easy as accept, nothing is pre-ticked, withdrawal is one click from the footer, and a script that already ran is never claimed to be stopped. AAA, RTL, every string a translation key. Pairs with particle-academy/fancy-compliance.',
            'npm' => '@particle-academy/fancy-compliance-ui',
            'repo' => 'Particle-Academy/fancy-compliance-ui',
            'language' => 'TypeScript',
            'pairs' => ['fancy-compliance'],
            'components' => [
                // Install-only: every part reads ConsentProvider's context, so a
                // copied banner without the provider and controller is no use.
                ['slug' => 'consent-banner', 'name' => 'ConsentBanner', 'vendor' => false, 'blurb' => 'The first-visit banner: a labelled, non-modal region with Accept all, Reject all and Customise as the same component, size and classes. It shows on a first visit and after a policy version change.'],
                ['slug' => 'consent-gate', 'name' => 'ConsentGate', 'vendor' => false, 'blurb' => 'Renders its children only while a category is allowed, and unmounts them on withdrawal. useConsentScript loads a script the same way and reports honestly when a withdrawn script needs a reload (ConsentReloadNotice).'],
                ['slug' => 'consent-preferences', 'name' => 'ConsentPreferences', 'vendor' => false, 'blurb' => 'The preferences dialog: one switch per category with its description and purposes, nothing optional pre-ticked. Opened any time from ConsentPreferencesTrigger; turning a category off is recorded as a withdrawal.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyPasskeysUi(): array
    {
        return [
            'slug' => 'fancy-passkeys-ui',
            'name' => 'fancy-passkeys-ui',
            'tagline' => 'React surfaces for passkey (WebAuthn) sign-in and passkey management, plus a React-free /client subpath carrying the browser half of both ceremonies. Controlled, JSON-serializable, agent-bridgeable — and deliberately not agent-completable: no prop, export or MCP tool finishes a ceremony, because that needs a gesture and a biometric only the human has. Pairs with particle-academy/fancy-passkeys (PHP) or @particle-academy/fancy-passkeys (Node).',
            'npm' => '@particle-academy/fancy-passkeys-ui',
            'repo' => 'Particle-Academy/fancy-passkeys-ui',
            'language' => 'TypeScript',
            'pairs' => ['fancy-passkeys', 'fancy-passkeys-js'],
            'components' => [
                ['slug' => 'passkey-sign-in', 'name' => 'PasskeySignIn', 'blurb' => 'Controlled sign-in surface — discoverable (usernameless) by default, username-first with conditional-UI autofill on request. A dismissed prompt reads as "cancelled", not as an error.'],
                ['slug' => 'passkey-manager', 'name' => 'PasskeyManager', 'blurb' => 'Controlled list of a user\'s passkeys with rename and revoke. Rows are handled by credential ID, revoke stages for human confirmation, and the last-passkey lockout is spelled out rather than implied.'],
                ['slug' => 'passkey-status', 'name' => 'PasskeyStatus', 'blurb' => 'Read-only "can this browser do passkeys?" indicator — support, a built-in authenticator, and autofill sign-in.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyTemplateUi(): array
    {
        return [
            'slug' => 'fancy-template-ui',
            'name' => 'fancy-template-ui',
            'tagline' => 'A visual builder for paged document templates: a block list, the selected block\'s settings and a paged preview that is page for page what fine-print writes. Edits one fancy-template envelope, controlled; fields from the host as chips, repeating sections, host block kinds, and agent edits staged for a person to accept.',
            'npm' => '@particle-academy/fancy-template-ui',
            'repo' => 'Particle-Academy/fancy-template-ui',
            'language' => 'TypeScript',
            'pairs' => ['fancy-template', 'fine-print'],
            'components' => [
                ['slug' => 'template-builder', 'name' => 'TemplateBuilder', 'blurb' => 'Build a quote template from blocks: a letterhead, field chips from the host list, line items repeated with a page each, a required totals block, and an exact preview drawn by fine-print on this server.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function lastWordUi(): array
    {
        return [
            'slug' => 'last-word-ui',
            'name' => 'last-word-ui',
            'tagline' => 'A read-only, paged React viewer for a last-word Doc that draws it as the pages it prints on: paper size and orientation, automatic breaks by content height, header and footer bands at Word\'s distances with live {page}/{pages}, footnotes at the foot of their page, and tables split by row with the header repeated. It scales to fit a narrow panel and never reflows. Pairs with particle-academy/last-word (PHP) or @particle-academy/last-word (Node).',
            'npm' => '@particle-academy/last-word-ui',
            'repo' => 'Particle-Academy/last-word-ui',
            'language' => 'TypeScript',
            'pairs' => ['last-word', 'last-word-js'],
            'components' => [
                ['slug' => 'doc-viewer', 'name' => 'DocViewer', 'blurb' => 'Paged, read-only preview of a last-word Doc. Takes the JSON a last-word reader returns, paginates by measured height, and scales whole pages to fit. Stable data-page / data-block / data-footnote handles; links, images and colours from the document are sanitised.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyGitUi(): array
    {
        return [
            'slug' => 'fancy-git-ui',
            'name' => 'fancy-git-ui',
            'tagline' => 'Controlled Human+ React surfaces for repositories, working trees, diffs, commits, branches, and pull/merge requests.',
            'npm' => '@particle-academy/fancy-git-ui',
            'repo' => 'Particle-Academy/fancy-git-ui',
            'language' => 'TypeScript',
            'pairs' => ['fancy-git', 'fancy-git-js'],
            'components' => [
                ['slug' => 'repository-browser', 'name' => 'RepositoryBrowser', 'blurb' => 'Controlled file and directory browser with stable path handles.'],
                ['slug' => 'working-tree', 'name' => 'WorkingTree', 'blurb' => 'Staged, unstaged, and untracked changes with stage/unstage intents.'],
                ['slug' => 'commit-history', 'name' => 'CommitHistory', 'blurb' => 'Pageable controlled commit history and selection.'],
                ['slug' => 'diff-viewer', 'name' => 'DiffViewer', 'blurb' => 'Unified/split Git diff surface with stable file and hunk handles.'],
                ['slug' => 'branch-picker', 'name' => 'BranchPicker', 'blurb' => 'Local/remote branch selection and proposal-first checkout.'],
                ['slug' => 'review-list', 'name' => 'ReviewList', 'blurb' => 'Provider-neutral pull/merge request list.'],
                ['slug' => 'commit-composer', 'name' => 'CommitComposer', 'blurb' => 'Controlled commit proposal form.'],
                ['slug' => 'create-review-form', 'name' => 'CreateReviewForm', 'blurb' => 'Controlled pull/merge request proposal form.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyXFilesUi(): array
    {
        return [
            'slug' => 'fancy-x-files-ui',
            'name' => 'fancy-x-files-ui',
            'tagline' => 'react-fancy editor suite for the well-known + agent-facing files — controlled, JSON-friendly editors for robots.txt / security.txt / llms.txt / humans.txt / sitemap.xml / AGENTS, each with a live preview, plus a combined XFilesManager. Pairs with particle-academy/fancy-x-files (PHP) / @particle-academy/fancy-x-files (Node).',
            'npm' => '@particle-academy/fancy-x-files-ui',
            'repo' => 'Particle-Academy/fancy-x-files-ui',
            'language' => 'TypeScript',
            'pairs' => ['fancy-x-files', 'fancy-x-files-js'],
            'components' => [
                ['slug' => 'robots-editor', 'name' => 'RobotsEditor', 'blurb' => 'Controlled robots.txt rule builder — per-group Allow/Disallow, sitemaps, and protected paths pinned Disallow everywhere (the protect() safety rail).'],
                ['slug' => 'security-txt-editor', 'name' => 'SecurityTxtEditor', 'blurb' => 'RFC 9116 security.txt editor — required Contact + a future Expires, with inline validation.'],
                ['slug' => 'llms-txt-editor', 'name' => 'LlmsTxtEditor', 'blurb' => 'llms.txt editor — title / summary / details + repeatable link sections.'],
                ['slug' => 'humans-txt-editor', 'name' => 'HumansTxtEditor', 'blurb' => 'humans.txt editor — team credits, thanks, and site colophon.'],
                ['slug' => 'sitemap-editor', 'name' => 'SitemapEditor', 'blurb' => 'sitemap.xml editor — a flat list of URL entries with lastmod / changefreq / priority.'],
                ['slug' => 'agents-editor', 'name' => 'AgentsEditor', 'blurb' => '/AGENTS register editor — per-agent allow/deny policy + scope.'],
                ['slug' => 'x-file-preview', 'name' => 'XFilePreview', 'blurb' => 'Read-only render of the real text/XML a well-known file becomes on disk — what-you-see-is-what-ships.'],
                ['slug' => 'x-files-manager', 'name' => 'XFilesManager', 'blurb' => 'The compound surface — a tab per file kind wiring each editor next to its live preview over one aggregate model.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyScreens(): array
    {
        return [
            'slug' => 'fancy-screens',
            'name' => 'fancy-screens',
            'tagline' => 'Multi-screen application shell with cross-screen agent presence.',
            'npm' => '@particle-academy/fancy-screens',
            'repo' => 'Particle-Academy/fancy-screens',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'screen-system', 'name' => 'ScreenSystem', 'blurb' => 'Root provider.'],
                ['slug' => 'screen', 'name' => 'Screen', 'blurb' => 'Individual screen container.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancy3d(): array
    {
        return [
            'slug' => 'fancy-3d',
            'name' => 'fancy-3d',
            'tagline' => 'Engine-agnostic 3D core — Scene types, the <Canvas> surface, and a DOM/CSS-3D renderer. WebGL engines (Babylon, three.js, …) ship as sibling fancy-3d-* packages.',
            'npm' => '@particle-academy/fancy-3d',
            'repo' => 'Particle-Academy/fancy-3d',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'canvas', 'name' => 'Canvas', 'blurb' => 'Engine-pluggable pan/zoom surface; DOM renderer built in.'],
                ['slug' => 'scene', 'name' => 'Scene types', 'blurb' => 'Engine-agnostic JSON shape (nodes, edges, widget specs).'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancy3dBabylon(): array
    {
        return [
            'slug' => 'fancy-3d-babylon',
            'name' => 'fancy-3d-babylon',
            'tagline' => 'Babylon.js adapter for fancy-3d — WebGL renderer + the React components (Stage, Monitor, Card3D, Screen) that mount onto a Babylon Scene.',
            'npm' => '@particle-academy/fancy-3d-babylon',
            'repo' => 'Particle-Academy/fancy-3d-babylon',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'engine', 'name' => 'babylonEngine', 'blurb' => 'CanvasEngine adapter — pass to <Canvas engine={babylonEngine}/>.'],
                ['slug' => 'stage', 'name' => 'Stage', 'blurb' => 'Babylon scene root (camera + lighting + JSON scene graph).'],
                ['slug' => 'monitor', 'name' => 'Monitor', 'blurb' => 'In-scene HTML overlay rendered as a WebGL texture.'],
                ['slug' => 'card-3d', 'name' => 'Card3D', 'blurb' => '3D-native Card primitive positioned in scene space.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancy3dThree(): array
    {
        return [
            'slug' => 'fancy-3d-three',
            'name' => 'fancy-3d-three',
            'tagline' => 'three.js adapter for fancy-3d — WebGL renderer + the React components (Stage, Monitor, Card3D) that mount onto a three.js Scene. Mirrors fancy-3d-babylon, three.js underneath.',
            'npm' => '@particle-academy/fancy-3d-three',
            'repo' => 'Particle-Academy/fancy-3d-three',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'engine', 'name' => 'threeEngine', 'blurb' => 'CanvasEngine adapter — pass to <Canvas engine={threeEngine}/>.'],
                ['slug' => 'stage', 'name' => 'Stage', 'blurb' => 'three.js scene root (camera + lighting + JSON scene graph).'],
                ['slug' => 'monitor', 'name' => 'Monitor', 'blurb' => 'In-scene HTML overlay projected via CSS matrix3d homography.'],
                ['slug' => 'card-3d', 'name' => 'Card3D', 'blurb' => '3D-native Card primitive positioned in scene space.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function agentIntegrations(): array
    {
        return [
            'slug' => 'agent-integrations',
            'name' => 'agent-integrations',
            'tagline' => 'MCP-driven agent presence — micro-MCP server, bridges, presence layer, share relay.',
            'npm' => '@particle-academy/agent-integrations',
            'repo' => 'Particle-Academy/agent-integrations',
            'language' => 'TypeScript',
            'core' => true,
            'components' => [
                ['slug' => 'micro-mcp-server', 'name' => 'MicroMcpServer', 'blurb' => 'In-page MCP server.'],
                ['slug' => 'agent-panel', 'name' => 'AgentPanel', 'blurb' => 'Per-agent control panel.'],
                ['slug' => 'agent-cursor', 'name' => 'AgentCursor', 'blurb' => 'In-canvas agent cursor.'],
                ['slug' => 'shared-whiteboard', 'name' => 'SharedWhiteboard', 'blurb' => 'Whiteboard + bridges + share.'],
                ['slug' => 'share-controls', 'name' => 'ShareControls', 'blurb' => 'Start/stop relay sessions.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyInertia(): array
    {
        return [
            'slug' => 'fancy-inertia',
            'name' => 'fancy-inertia',
            'tagline' => 'Inertia.js bridge — schema-driven pages, useFancyForm(), SSR boundaries. Works with ANY Inertia backend (zero Laravel/PHP runtime deps), not just Laravel.',
            'npm' => '@particle-academy/fancy-inertia',
            'repo' => 'Particle-Academy/fancy-inertia',
            'language' => 'TypeScript',
            'core' => true,
            'components' => [
                ['slug' => 'fancy-app-root', 'name' => 'FancyAppRoot', 'blurb' => 'Inertia app root.'],
                ['slug' => 'use-fancy-form', 'name' => 'useFancyForm', 'blurb' => 'Form hook.'],
                // Install-only: it wraps fancy-app-update's stack, so there is no
                // self-contained source to vendor.
                ['slug' => 'app-update-stack', 'name' => 'AppUpdateStack', 'blurb' => 'Stacked "new version available" notice with feature cards, Inertia detection by default.', 'vendor' => false],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyPwa(): array
    {
        return [
            'slug' => 'fancy-pwa',
            'name' => 'fancy-pwa',
            'tagline' => 'Installable + offline PWA layer — manifest, lean service worker, install/offline/update hooks, and a fancyPwa() Vite plugin. Framework-agnostic, SSR-safe.',
            'npm' => '@particle-academy/fancy-pwa',
            'repo' => 'Particle-Academy/fancy-pwa',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'pwa', 'name' => 'PWA layer', 'blurb' => 'SW-free hooks + banners (useOnline / OfflineBanner / InstallBanner / useInstallPrompt) plus the fancyPwa() Vite plugin and /sw toolkit.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyWhatsNew(): array
    {
        return [
            'slug' => 'fancy-whats-new',
            'name' => 'fancy-whats-new',
            'tagline' => 'Show these once, stacked, then remember they were seen: on the first load after a refresh or login, the groups of cards newer than what each person last saw (release notes, a welcome, new posts). localStorage or any store; a button re-opens the current cards.',
            'npm' => '@particle-academy/fancy-whats-new',
            'repo' => 'Particle-Academy/fancy-whats-new',
            'language' => 'TypeScript',
            'components' => [
                // Install-only: its cards are fancy-app-update's FeatureCards,
                // imported rather than copied, so there is no self-contained
                // source to vendor.
                ['slug' => 'whats-new', 'name' => 'WhatsNew', 'blurb' => 'Groups of cards newer than what this person last saw, shown once and stacked; a button re-opens the current cards.', 'vendor' => false],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyMotion(): array
    {
        return [
            'slug' => 'fancy-motion',
            'name' => 'fancy-motion',
            'tagline' => 'Timeline / animation primitives — a headless keyframe engine plus a React MotionStage + TimelineDock for scrubbing and orchestrating motion. (preview, pre-1.0)',
            'npm' => '@particle-academy/fancy-motion',
            'repo' => 'Particle-Academy/fancy-motion',
            'language' => 'TypeScript',
            'components' => [
                ['slug' => 'motion-stage', 'name' => 'MotionStage', 'blurb' => 'React stage that plays a timeline against its children.'],
                ['slug' => 'timeline-dock', 'name' => 'TimelineDock', 'blurb' => 'Scrub/play dock for authoring + previewing a timeline.'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyDevtools(): array
    {
        return [
            'slug' => 'fancy-devtools',
            'name' => 'fancy-devtools',
            'tagline' => 'Suite-aware React diagnostics — structured runtime problems, query and Human+ timelines, redacted exports, and one shared snapshot for humans and agents.',
            'npm' => '@particle-academy/fancy-devtools',
            'repo' => 'Particle-Academy/fancy-devtools',
            'language' => 'TypeScript',
            'components' => [],
        ];
    }

    /** @return array<string, mixed> */
    private static function fancyCmsUi(): array
    {
        return [
            'slug' => 'fancy-cms-ui',
            'name' => 'fancy-cms-ui',
            'tagline' => 'WYSIWYG CMS editor (React) for the Stages doc model: three-pane layers / canvas / inspector editing where every mutation is one PageOp through a pure reducer, plus the CmsPage / CmsRegion renderers with $bind data fields that name their live source. Pairs with the particle-academy/fancy-cms PHP renderer. Pre-1.0 — the API may still move between minors; issues at github.com/Particle-Academy/fancy-cms-ui/issues.',
            'npm' => '@particle-academy/fancy-cms-ui',
            'repo' => 'Particle-Academy/fancy-cms-ui',
            'language' => 'TypeScript',
            'pairs' => ['fancy-cms', 'charlotte'],
            'components' => [
                ['slug' => 'cms-editor', 'name' => 'Editor', 'blurb' => 'The WYSIWYG editor surface — canvas + layers + inspector over a Stages node tree.'],
                ['slug' => 'cms-page', 'name' => 'CmsPage', 'blurb' => 'Renders a published Stages document as a page.'],
                ['slug' => 'cms-region', 'name' => 'CmsRegion', 'blurb' => 'An editable / per-surface region within a CMS page.'],
            ],
        ];
    }
}
