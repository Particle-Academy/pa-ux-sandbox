<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Package families — related packages that ship as one product.
 *
 * A capability rarely ships as a single package: it has a PHP core and a Node
 * mirror, a React UI companion, per-host provider adapters, a headless backend.
 * Listing each as its own tile buries the product. So a family lists as ONE
 * card and gets ONE page at /packages/family/{slug} — its OWN path, because a
 * family slug is usually also a member's package slug (fancy-3d, fancy-flow, …)
 * and must never shadow that package's page.
 *
 * Members live in ordered, labelled `sections` (Engine / React UI / GitHub
 * provider / …). A section that represents the SAME capability offered in more
 * than one language also carries a `capability` string, which is what
 * {@see mcpPairs()} feeds to the MCP start_project mirror strategy — so the
 * listing and the MCP agent guidance stay derived from this one table.
 *
 * `group`/`kind` place the family card in the listing (`group` is a THEME —
 * core / surfaces / documents / commerce / platform / tooling — so a family
 * headlined by a UI surface lands in Surfaces with a preview tile). Member facts
 * — name, install id, repo — are NOT duplicated here; they come from
 * {@see PackageRegistry} by slug.
 */
final class PackageFamily
{
    /** Language labels that map onto the MCP mirror columns. */
    /**
     * Languages the MCP publishes as server-side mirrors, keyed by the label a
     * family member uses.
     *
     * Python joined on 2026-08-22. Six packages had been live on PyPI for days
     * while `start_project` still bucketed Python under "other" and advised
     * running the Node packages from a JS sidecar -- advice that was true when
     * written and false by the time anyone read it. A language ships here in the
     * same change that publishes its first package.
     */
    private const MCP_LANGUAGES = ['PHP' => 'php', 'Node / TypeScript' => 'node', 'Python' => 'python'];

    /**
     * @var array<int, array{slug:string, name:string, tagline:string, group:string, kind:string, sections:array<int, array{label:string, capability:?string, members:array<int, array{language:string, slug:string}>}>}>
     */
    private const FAMILIES = [
        [
            'slug' => 'fancy-core',
            'name' => 'Fancy Core',
            'tagline' => 'The stack every Fancy app starts from — the React primitives, the Inertia bridge (any Inertia backend, not just Laravel), server-state, a new-build detector, and the agent backbone that makes the whole UI agent-driveable.',
            'group' => 'core',
            'kind' => 'ui',
            'sections' => [
                [
                    'label' => 'Components',
                    'capability' => null,
                    'members' => [['language' => 'React', 'slug' => 'react-fancy']],
                ],
                [
                    'label' => 'Inertia bridge + server-state',
                    'capability' => null,
                    'members' => [
                        ['language' => 'React', 'slug' => 'fancy-inertia'],
                        ['language' => 'React', 'slug' => 'fancy-query'],
                    ],
                ],
                [
                    'label' => 'App lifecycle',
                    'capability' => null,
                    'members' => [['language' => 'React', 'slug' => 'fancy-app-update']],
                ],
                [
                    'label' => 'Agent backbone',
                    'capability' => null,
                    'members' => [['language' => 'React', 'slug' => 'agent-integrations']],
                ],
            ],
        ],
        [
            'slug' => 'fancy-git',
            'name' => 'Fancy Git',
            'tagline' => 'Git as a first-class, agent-driveable surface — a headless engine with proposal-first mutations, normalized provider adapters for GitHub / GitLab / Bitbucket, and a React UI. The engine ships for PHP, Node and Python; the adapters for PHP and Node.',
            'group' => 'tooling',
            'kind' => 'headless',
            'sections' => [
                [
                    'label' => 'Engine',
                    'capability' => 'Local Git + GitHub / GitLab / Bitbucket collaboration',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'fancy-git'],
                        ['language' => 'Python', 'slug' => 'fancy-git-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'fancy-git-js'],
                    ],
                ],
                [
                    'label' => 'React UI',
                    'capability' => null,
                    'members' => [['language' => 'React', 'slug' => 'fancy-git-ui']],
                ],
                [
                    'label' => 'GitHub provider',
                    'capability' => 'GitHub.com / GitHub Enterprise provider adapter',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'fancy-git-github-php'],
                        ['language' => 'Python', 'slug' => 'fancy-git-github-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'fancy-git-github-js'],
                    ],
                ],
                [
                    'label' => 'GitLab provider',
                    'capability' => 'GitLab.com / Self-Managed provider adapter',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'fancy-git-gitlab-php'],
                        ['language' => 'Python', 'slug' => 'fancy-git-gitlab-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'fancy-git-gitlab-js'],
                    ],
                ],
                [
                    'label' => 'Bitbucket provider',
                    'capability' => 'Bitbucket Cloud provider adapter',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'fancy-git-bitbucket-php'],
                        ['language' => 'Python', 'slug' => 'fancy-git-bitbucket-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'fancy-git-bitbucket-js'],
                    ],
                ],
            ],
        ],
        [
            'slug' => 'fancy-flow',
            'name' => 'Fancy Flow',
            'tagline' => 'Workflow graphs humans and agents author together — a headless topological engine plus an optional React Flow editor. The editor designs; the engine runs anywhere, including a PHP backend with queued durable runs.',
            'group' => 'surfaces',
            'kind' => 'ui',
            'sections' => [
                [
                    'label' => 'Engine + editor',
                    'capability' => 'Workflow graphs (topological engine + editor)',
                    'members' => [
                        ['language' => 'Node / TypeScript', 'slug' => 'fancy-flow'],
                        ['language' => 'PHP', 'slug' => 'fancy-flow-php'],
                        ['language' => 'Python', 'slug' => 'fancy-flow-py'],
                    ],
                ],
            ],
        ],
        [
            'slug' => 'fancy-mlm',
            'name' => 'Fancy MLM',
            'tagline' => 'Multi-level referral / network-marketing engine — configurable unilevel / binary / matrix downlines from one CompensationPlan JSON, with identical rewards across languages and a React surface for trees and statements.',
            'group' => 'commerce',
            'kind' => 'headless',
            'sections' => [
                [
                    'label' => 'Engine',
                    'capability' => 'Multi-level referral / network-marketing engine (unilevel / binary / matrix)',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'fancy-mlm'],
                        ['language' => 'Python', 'slug' => 'fancy-mlm-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'fancy-mlm-js'],
                    ],
                ],
                [
                    'label' => 'React UI',
                    'capability' => null,
                    'members' => [['language' => 'React', 'slug' => 'fancy-mlm-ui']],
                ],
            ],
        ],
        [
            'slug' => 'fancy-passkeys',
            'name' => 'Fancy Passkeys',
            'tagline' => 'Passkey (WebAuthn) sign-in as a drop-in capability — a mirrored PHP, Python and Node backend speaking one wire contract, and React surfaces for signing in and managing credentials. No cryptography of our own: web-auth/webauthn-lib, python-fido2 and @simplewebauthn/server do it.',
            'group' => 'platform',
            'kind' => 'headless',
            'sections' => [
                [
                    'label' => 'Backend',
                    'capability' => 'Passkey (WebAuthn) registration + login',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'fancy-passkeys'],
                        ['language' => 'Python', 'slug' => 'fancy-passkeys-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'fancy-passkeys-js'],
                    ],
                ],
                [
                    'label' => 'React UI',
                    'capability' => null,
                    'members' => [['language' => 'React', 'slug' => 'fancy-passkeys-ui']],
                ],
            ],
        ],
        [
            'slug' => 'fancy-cowork',
            'name' => 'Fancy Cowork',
            'tagline' => 'Co-working sessions as a drop-in capability: people and agents share live UI through intents, never the DOM, under the host\'s own identity, membership and policy. A mirrored PHP, Python and Node backend on one wire contract; the room hook, presence and cursors live in agent-integrations. No chat.',
            'group' => 'platform',
            'kind' => 'headless',
            'sections' => [[
                'label' => 'Backend',
                'capability' => 'Co-work sessions, intent pipeline and channel auth',
                'members' => [
                    ['language' => 'PHP', 'slug' => 'fancy-cowork'],
                    ['language' => 'Python', 'slug' => 'fancy-cowork-py'],
                    ['language' => 'Node / TypeScript', 'slug' => 'fancy-cowork-js'],
                ],
            ]],
        ],
        [
            'slug' => 'fancy-chat',
            'name' => 'Fancy Chat',
            'tagline' => 'The agent chat framework, built on Prism Harness: a Laravel server that runs each turn on a Harness session and serves it as a resumable, append-only thread log, the isomorphic wire contract that log speaks, and React surfaces for the thread, the composer and human-in-the-loop approvals and questions. Graph, memory and browser extras are optional.',
            'group' => 'platform',
            'kind' => 'headless',
            'sections' => [
                [
                    'label' => 'Server',
                    'capability' => 'Agent chat threads on Prism Harness (SSE + long-poll, resumable replay, HITL decisions)',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'fancy-chat-php'],
                        ['language' => 'Python', 'slug' => 'fancy-chat-py'],
                    ],
                ],
                [
                    'label' => 'Wire contract',
                    'capability' => null,
                    'members' => [['language' => 'Node / TypeScript', 'slug' => 'fancy-chat-js']],
                ],
                [
                    'label' => 'React UI',
                    'capability' => null,
                    'members' => [['language' => 'React', 'slug' => 'fancy-chat-ui']],
                ],
            ],
        ],
        [
            'slug' => 'fancy-compliance',
            'name' => 'Fancy Compliance',
            'tagline' => 'Consent as a drop-in capability: an append-only consent ledger and a server gate in Laravel, and a React banner, preferences dialog and script gating where refusing is exactly as easy as accepting.',
            'group' => 'platform',
            'kind' => 'headless',
            'sections' => [
                [
                    'label' => 'Backend',
                    'capability' => 'Consent ledger, withdrawal and a server-side consent gate',
                    'members' => [['language' => 'PHP', 'slug' => 'fancy-compliance']],
                ],
                [
                    'label' => 'React UI',
                    'capability' => null,
                    'members' => [['language' => 'React', 'slug' => 'fancy-compliance-ui']],
                ],
            ],
        ],
        [
            'slug' => 'fancy-captcha',
            'name' => 'Fancy Captcha',
            'tagline' => 'Bot protection for forms: a Laravel verifier with a keyless built-in mode and Turnstile, reCAPTCHA and hCaptcha drivers, and one React component for all of them.',
            'group' => 'platform',
            'kind' => 'headless',
            'sections' => [
                [
                    'label' => 'Backend',
                    'capability' => 'Captcha verification (built-in, Turnstile, reCAPTCHA, hCaptcha)',
                    'members' => [['language' => 'PHP', 'slug' => 'fancy-captcha']],
                ],
                [
                    'label' => 'React UI',
                    'capability' => null,
                    'members' => [['language' => 'React', 'slug' => 'fancy-captcha-ui']],
                ],
            ],
        ],
        [
            'slug' => 'fancy-http-guard',
            'name' => 'Fancy HTTP Guard',
            'tagline' => 'Requests checked before the body is parsed, and one error envelope with a request id on the way out, for Laravel, Starlette and FastAPI, with a TypeScript normaliser that turns any error response into one sentence for the UI.',
            'group' => 'platform',
            'kind' => 'headless',
            'sections' => [
                [
                    'label' => 'Request guard + error envelope',
                    'capability' => 'Request guards before the body is parsed (size, depth, list length, finite numbers) and one error envelope',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'fancy-http-guard'],
                        ['language' => 'Python', 'slug' => 'fancy-http-guard-py'],
                    ],
                ],
                [
                    'label' => 'Error normaliser',
                    'capability' => null,
                    'members' => [['language' => 'Node / TypeScript', 'slug' => 'fancy-http-errors']],
                ],
            ],
        ],
        [
            'slug' => 'laravel-fun-lab',
            'name' => 'Fancy Fun Lab',
            'tagline' => 'Gamification from your own analytics: XP per gamed metric, levels, achievements, prizes and leaderboards in Laravel, and React surfaces for profiles, per-metric boards and live level-ups.',
            'group' => 'commerce',
            'kind' => 'headless',
            'sections' => [
                [
                    'label' => 'Engine',
                    'capability' => 'Gamification: XP, levels, achievements, prizes and leaderboards',
                    'members' => [['language' => 'PHP', 'slug' => 'laravel-fun-lab']],
                ],
                [
                    'label' => 'React UI',
                    'capability' => null,
                    'members' => [['language' => 'React', 'slug' => 'fancy-fun-lab-ui']],
                ],
            ],
        ],
        [
            'slug' => 'fancy-seo',
            'name' => 'Fancy SEO',
            'tagline' => 'Server-rendered SEO for Laravel and Node: per-page meta, Open Graph, Twitter cards and JSON-LD on the first byte, a sitemap, and a Markdown version of each page.',
            'group' => 'platform',
            'kind' => 'headless',
            'sections' => [[
                'label' => 'Server-rendered head',
                'capability' => 'Server SEO (meta / OG / JSON-LD / sitemap)',
                'members' => [
                    ['language' => 'PHP', 'slug' => 'fancy-seo'],
                    ['language' => 'Node / TypeScript', 'slug' => 'fancy-seo-js'],
                ],
            ]],
        ],
        [
            'slug' => 'fancy-x-files',
            'name' => 'Fancy X-Files',
            'tagline' => 'Well-known + agent-facing files from one declarative registry — robots.txt, security.txt, humans, llms, sitemap, AGENTS — with a leak-safe protect() guard, plus an admin UI to edit them.',
            'group' => 'platform',
            'kind' => 'headless',
            'sections' => [
                [
                    'label' => 'Registry',
                    'capability' => 'Well-known files (robots / security / llms / sitemap / AGENTS)',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'fancy-x-files'],
                        ['language' => 'Python', 'slug' => 'fancy-x-files-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'fancy-x-files-js'],
                    ],
                ],
                [
                    'label' => 'React UI',
                    'capability' => null,
                    'members' => [['language' => 'React', 'slug' => 'fancy-x-files-ui']],
                ],
            ],
        ],
        [
            'slug' => 'fancy-inertia-server',
            'name' => 'Fancy Inertia Server',
            'tagline' => 'The server half of Inertia for Python and Node: a route returns a component name and its props, and the fancy-inertia client renders them. ASGI middleware for Starlette and FastAPI; the Fetch API, Express and Fastify on Node.',
            'group' => 'platform',
            'kind' => 'headless',
            'sections' => [[
                'label' => 'Server adapter',
                'capability' => 'Inertia server adapter (Starlette / FastAPI, or Fetch / Express / Fastify)',
                'members' => [
                    ['language' => 'Python', 'slug' => 'fancy-inertia-server'],
                    ['language' => 'Node / TypeScript', 'slug' => 'fancy-inertia-server-js'],
                ],
            ]],
        ],
        [
            'slug' => 'fancy-3d',
            'name' => 'Fancy 3D',
            'tagline' => 'Engine-agnostic 3D — JSON-friendly Scene types and a pluggable <Canvas> with a built-in DOM/CSS-3D renderer (no WebGL dependency), plus optional Babylon.js and three.js adapters.',
            'group' => 'surfaces',
            'kind' => 'ui',
            'sections' => [
                [
                    'label' => 'Core',
                    'capability' => null,
                    'members' => [['language' => 'React', 'slug' => 'fancy-3d']],
                ],
                [
                    'label' => 'Engine adapters',
                    'capability' => null,
                    'members' => [
                        ['language' => 'React', 'slug' => 'fancy-3d-babylon'],
                        ['language' => 'React', 'slug' => 'fancy-3d-three'],
                    ],
                ],
            ],
        ],
        [
            'slug' => 'fancy-term',
            'name' => 'Fancy Term',
            'tagline' => 'A controlled, themeable <Terminal> over xterm.js, plus the headless Node backend that owns the PTYs and the snapshot/replay persistence engine behind it.',
            'group' => 'surfaces',
            'kind' => 'ui',
            'sections' => [
                [
                    'label' => 'Terminal UI',
                    'capability' => null,
                    'members' => [['language' => 'React', 'slug' => 'fancy-term']],
                ],
                [
                    'label' => 'Headless backend',
                    'capability' => null,
                    'members' => [['language' => 'Node / TypeScript', 'slug' => 'fancy-term-host']],
                ],
            ],
        ],
        [
            'slug' => 'fancy-cms',
            'name' => 'Fancy CMS',
            'tagline' => 'The Stages document model — a PHP host + page renderer (node tree → HTML with island hydration) paired with a WYSIWYG React editor. Early-release beta.',
            'group' => 'surfaces',
            'kind' => 'ui',
            'sections' => [
                [
                    'label' => 'Backend',
                    'capability' => null,
                    'members' => [['language' => 'PHP', 'slug' => 'fancy-cms']],
                ],
                [
                    'label' => 'Editor UI',
                    'capability' => null,
                    'members' => [['language' => 'React', 'slug' => 'fancy-cms-ui']],
                ],
            ],
        ],
        [
            'slug' => 'holy-sheet',
            'name' => 'Holy Sheet',
            'tagline' => 'Headless xlsx spreadsheet writer/reader with a formula engine — one Agent write / describe / lint API, mirrored across languages.',
            'group' => 'documents',
            'kind' => 'headless',
            'sections' => [[
                'label' => 'Writer / reader',
                'capability' => 'xlsx writer/reader (+ formula engine)',
                'members' => [
                    ['language' => 'PHP', 'slug' => 'holy-sheet'],
                    ['language' => 'Python', 'slug' => 'holy-sheet-py'],
                    ['language' => 'Node / TypeScript', 'slug' => 'holy-sheet-js'],
                ],
            ]],
        ],
        [
            'slug' => 'dark-slide',
            'name' => 'Dark Slide',
            'tagline' => 'Headless pptx deck writer/reader — markdown headings, highlighted code, tables, gradients, and a high-fidelity reader.',
            'group' => 'documents',
            'kind' => 'headless',
            'sections' => [[
                'label' => 'Writer / reader',
                'capability' => 'pptx writer/reader',
                'members' => [
                    ['language' => 'PHP', 'slug' => 'dark-slide'],
                    ['language' => 'Python', 'slug' => 'dark-slide-py'],
                    ['language' => 'Node / TypeScript', 'slug' => 'dark-slide-js'],
                ],
            ]],
        ],
        [
            'slug' => 'last-word',
            'name' => 'Last Word',
            'tagline' => 'Headless docx writer/reader on one JSON Doc model — headings, styled runs, lists, tables, code — with markdown bridges both ways.',
            'group' => 'documents',
            'kind' => 'headless',
            'sections' => [[
                'label' => 'Writer / reader',
                'capability' => 'docx writer/reader (+ markdown bridges)',
                'members' => [
                    ['language' => 'PHP', 'slug' => 'last-word'],
                    ['language' => 'Python', 'slug' => 'last-word-py'],
                    ['language' => 'Node / TypeScript', 'slug' => 'last-word-js'],
                ],
            ]],
        ],
        [
            'slug' => 'fine-print',
            'name' => 'FinePrint',
            'tagline' => 'Pure-PHP PDF reader, writer and renderer with guarded agent reads and optional private, watermarked Laravel page images.',
            'group' => 'documents',
            'kind' => 'headless',
            'sections' => [[
                'label' => 'Reader / writer / renderer',
                'capability' => 'PDF reading, writing and page rendering with guarded reads',
                'members' => [
                    ['language' => 'PHP', 'slug' => 'fine-print'],
                    ['language' => 'Python', 'slug' => 'fine-print-py'],
                ],
            ]],
        ],
        [
            'slug' => 'fancy-sign',
            'name' => 'Fancy Sign',
            'tagline' => 'E-signature designed to support simple electronic signatures: email codes to view and to sign, a hash-chained audit trail, a sealed final PDF and a certificate of completion, with the signer\'s ceremony in React.',
            'group' => 'documents',
            'kind' => 'headless',
            'sections' => [
                [
                    'label' => 'Envelopes, codes, audit trail and seal',
                    'capability' => 'e-signature envelopes with email one-time codes, a hash-chained audit trail and a sealed completion record',
                    'members' => [['language' => 'PHP', 'slug' => 'fancy-sign']],
                ],
                [
                    'label' => 'React UI',
                    'capability' => null,
                    'members' => [['language' => 'React', 'slug' => 'fancy-sign-ui']],
                ],
            ],
        ],
        [
            'slug' => 'fancy-hash-chain',
            'name' => 'Fancy Hash Chain',
            'tagline' => 'Tamper-evident record chains: byte-exact JSON, linked SHA-256 hashes and a check that names the first broken record.',
            'group' => 'platform',
            'kind' => 'headless',
            'sections' => [[
                'label' => 'Canonical JSON and chain',
                'capability' => 'Tamper-evident hash chains over canonical JSON',
                'members' => [
                    ['language' => 'PHP', 'slug' => 'fancy-hash-chain'],
                ],
            ]],
        ],
        [
            'slug' => 'fancy-audit-log',
            'name' => 'Fancy Audit Log',
            'tagline' => 'Who did what, to what, for which tenant: append-only, verifiable, and personal values can still be erased.',
            'group' => 'platform',
            'kind' => 'headless',
            'sections' => [[
                'label' => 'Audit log',
                'capability' => 'Append-only audit log with a hash chain per tenant',
                'members' => [
                    ['language' => 'PHP', 'slug' => 'fancy-audit-log'],
                ],
            ]],
        ],
        [
            'slug' => 'fancy-qr',
            'name' => 'Fancy QR',
            'tagline' => 'QR codes on the server as SVG and PNG, zero dependencies, drawing the same symbol as react-fancy\'s QrCode for the same input.',
            'group' => 'documents',
            'kind' => 'headless',
            'sections' => [[
                'label' => 'Encoder',
                'capability' => 'QR code encoding to SVG, PNG and a module matrix',
                'members' => [
                    ['language' => 'PHP', 'slug' => 'fancy-qr'],
                ],
            ]],
        ],
        [
            'slug' => 'laravel-catalog',
            'name' => 'Fancy Catalog',
            'tagline' => 'Headless Stripe catalog — products / prices / plans + checkout — adapter-based with an injected Stripe client.',
            'group' => 'commerce',
            'kind' => 'headless',
            'sections' => [[
                'label' => 'Catalog',
                'capability' => 'Stripe catalog (products / prices / plans / checkout)',
                'members' => [
                    ['language' => 'PHP', 'slug' => 'laravel-catalog'],
                    ['language' => 'Python', 'slug' => 'fancy-catalog-py'],
                    ['language' => 'Node / TypeScript', 'slug' => 'fancy-catalog-js'],
                ],
            ]],
        ],
        [
            'slug' => 'laravel-fms',
            'name' => 'Fancy Features',
            'tagline' => 'Headless feature and access gating for ANY app — gate / registry / config / group strategies plus metered quotas. Owns the FeatureSource contract; catalog plugs into it, not the other way round.',
            'group' => 'platform',
            'kind' => 'headless',
            'sections' => [[
                'label' => 'Feature management',
                'capability' => 'Feature management (gates, quotas, metered features)',
                'members' => [
                    ['language' => 'PHP', 'slug' => 'laravel-fms'],
                    ['language' => 'Python', 'slug' => 'fancy-features-py'],
                    ['language' => 'Node / TypeScript', 'slug' => 'fancy-features-js'],
                ],
            ]],
        ],
        [
            'slug' => 'fancy-heuristics',
            'name' => 'Fancy Heuristics',
            'tagline' => 'End-user (not search-engine) optimization — human + agent interaction analytics: event ingestion, focus heatmaps, and session / actor rollups, with a browser collector.',
            'group' => 'platform',
            'kind' => 'headless',
            'sections' => [[
                'label' => 'Server + collector',
                'capability' => 'Interaction analytics (EUO)',
                'members' => [
                    ['language' => 'PHP', 'slug' => 'fancy-heuristics'],
                    ['language' => 'Python', 'slug' => 'fancy-heuristics-py'],
                    ['language' => 'Node / TypeScript', 'slug' => 'fancy-heuristics-js'],
                ],
            ]],
        ],
        // Added 2026-09-13 (owner-approved). The nine Prism packages were
        // registered with no family, so none had a capability label and search
        // matched only words that happened to be in a tagline: "llm harness"
        // missed prism-harness. Each section's `capability` is what an agent
        // types when it needs the package; PrismFamilyListingTest pins the
        // queries. Every published port sits in its capability's section beside the
        // PHP original (Python + TS ports added 2026-09-21 and 2026-10-27).
        [
            'slug' => 'prism',
            'name' => 'Prism',
            'tagline' => 'The Laravel LLM layer the kit builds on, and what makes it an agent platform: durable agent sessions, MCP tools, memory, a guarded browser, sandboxed workspaces, Human+ presence, tracing, and the rest of the Perplexity API.',
            'group' => 'platform',
            'kind' => 'headless',
            'sections' => [
                [
                    'label' => 'LLM layer',
                    'capability' => 'LLM providers for Laravel: text, structured output, streaming and tool calling',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'prism'],
                        ['language' => 'Python', 'slug' => 'prism-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'prism-ts'],
                    ],
                ],
                [
                    'label' => 'Agent sessions',
                    'capability' => 'LLM agent harness: durable sessions, modes, tool permissions and subagents',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'prism-harness'],
                        ['language' => 'Python', 'slug' => 'prism-harness-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'prism-harness-ts'],
                    ],
                ],
                [
                    'label' => 'Tools',
                    'capability' => 'MCP client: remote MCP tools as Prism tools, across a visible trust boundary',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'prism-mcp'],
                        ['language' => 'Python', 'slug' => 'prism-mcp-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'prism-mcp-ts'],
                    ],
                ],
                [
                    'label' => 'Coding-agent CLIs',
                    'capability' => 'Agent Client Protocol: drive an already-authenticated Claude or Codex CLI, no API key',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'prism-acp'],
                        ['language' => 'Python', 'slug' => 'prism-acp-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'prism-acp-ts'],
                    ],
                ],
                [
                    'label' => 'MCP server',
                    'capability' => 'MCP server: serve Prism tools to any MCP client, transport-independent',
                    'members' => [
                        ['language' => 'Python', 'slug' => 'prism-mcp-server-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'prism-mcp-server-ts'],
                    ],
                ],
                [
                    'label' => 'Memory',
                    'capability' => 'Agent memory: vector store, semantic recall and token-budget-aware retrieval',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'prism-memory'],
                        ['language' => 'Python', 'slug' => 'prism-memory-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'prism-memory-ts'],
                    ],
                ],
                [
                    'label' => 'Long-term memory',
                    'capability' => 'Knowledge graph: scoped long-term agent memory, trust-tracked cited facts and hybrid search across chats',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'prism-graph'],
                        ['language' => 'Node / TypeScript', 'slug' => 'prism-graph-ts'],
                    ],
                ],
                [
                    'label' => 'Browser',
                    'capability' => 'Web browsing for agents: guarded, policy-first browser automation',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'prism-browser'],
                        ['language' => 'Python', 'slug' => 'prism-browser-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'prism-browser-ts'],
                    ],
                ],
                [
                    'label' => 'Workspace',
                    'capability' => 'Agent sandbox: a session-scoped filesystem behind a path guard',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'prism-workspace'],
                        ['language' => 'Python', 'slug' => 'prism-workspace-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'prism-workspace-ts'],
                    ],
                ],
                [
                    'label' => 'Human+',
                    'capability' => 'Human+ presence: agent sessions joining live Fancy surfaces over MCP relay',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'prism-human-plus'],
                        ['language' => 'Python', 'slug' => 'prism-human-plus-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'prism-human-plus-ts'],
                    ],
                ],
                [
                    'label' => 'Tracing',
                    'capability' => 'LLM tracing: OpenTelemetry GenAI spans for agent runs',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'prism-opentelemetry'],
                        ['language' => 'Python', 'slug' => 'prism-opentelemetry-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'prism-opentelemetry-ts'],
                    ],
                ],
                [
                    'label' => 'Word documents',
                    'capability' => 'Document subagent: a prism-harness agent that edits or creates a Word .docx through last-word and checks its own output',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'prism-agent-docs'],
                    ],
                ],
                [
                    'label' => 'Perplexity',
                    'capability' => 'Perplexity search, embeddings and async deep research',
                    'members' => [
                        ['language' => 'PHP', 'slug' => 'prism-perplexity'],
                        ['language' => 'Python', 'slug' => 'prism-perplexity-py'],
                        ['language' => 'Node / TypeScript', 'slug' => 'prism-perplexity-ts'],
                    ],
                ],
            ],
        ],
    ];

    /**
     * The family table with every {@see PackageRegistry::HIDDEN} member removed,
     * and any family left with no members dropped entirely.
     *
     * This is what every public read goes through, because the alternative is a
     * card and a `/packages/family/{slug}` page for a product whose packages do
     * not exist on npm or Packagist yet — install commands that 404, which is
     * worse than no listing at all. HIDDEN already covered the flat listing, the
     * per-package pages and the compiled registry; families were the one surface
     * it did not reach, so a fully-unreleased family listed anyway.
     *
     * A PARTIALLY hidden family still lists — the released members are real, and
     * the unreleased one simply is not shown. Deleting a slug from HIDDEN puts it
     * back in its family automatically; nothing here needs a second edit.
     *
     * @return array<int, array<string,mixed>>
     */
    private static function visibleFamilies(): array
    {
        $families = [];

        foreach (self::FAMILIES as $family) {
            $sections = [];
            foreach ($family['sections'] as $section) {
                $members = array_values(array_filter(
                    $section['members'],
                    static fn (array $m): bool => ! PackageRegistry::isHidden($m['slug']),
                ));
                if ($members !== []) {
                    $sections[] = ['label' => $section['label'], 'capability' => $section['capability'], 'members' => $members];
                }
            }

            if ($sections !== []) {
                $families[] = ['slug' => $family['slug'], 'name' => $family['name'], 'tagline' => $family['tagline'], 'group' => $family['group'], 'kind' => $family['kind'], 'sections' => $sections];
            }
        }

        return $families;
    }

    /**
     * Every slug that belongs to a family — the set the flat listing drops
     * before injecting one card per family.
     *
     * @return list<string>
     */
    public static function memberSlugs(): array
    {
        $slugs = [];
        foreach (self::visibleFamilies() as $family) {
            foreach ($family['sections'] as $section) {
                foreach ($section['members'] as $member) {
                    $slugs[] = $member['slug'];
                }
            }
        }

        return $slugs;
    }

    /**
     * The member slugs of ONE family, in declaration order.
     *
     * {@see memberSlugs()} flattens EVERY family — asking it "how big is this
     * family" gives the size of the whole suite, which reads plausible and is
     * wrong. Two names because they answer two questions.
     *
     * @return list<string>
     */
    public static function memberSlugsOf(string $slug): array
    {
        $family = self::find($slug);
        if ($family === null) {
            return [];
        }

        $slugs = [];
        foreach ($family['sections'] as $section) {
            foreach ($section['members'] as $member) {
                $slugs[] = $member['slug'];
            }
        }

        return $slugs;
    }

    /**
     * The family whose slug OR any member slug is $slug, or null.
     *
     * @return array<string,mixed>|null
     */
    public static function find(string $slug): ?array
    {
        foreach (self::visibleFamilies() as $family) {
            if ($family['slug'] === $slug) {
                return $family;
            }
            foreach ($family['sections'] as $section) {
                foreach ($section['members'] as $member) {
                    if ($member['slug'] === $slug) {
                        return $family;
                    }
                }
            }
        }

        return null;
    }

    /** The canonical page slug for a member slug, or null when it is in no family. */
    public static function canonicalFor(string $slug): ?string
    {
        return self::find($slug)['slug'] ?? null;
    }

    /**
     * Family membership for a package slug, as flat fields.
     *
     * This is the ONE source that groups the registry — the /packages listing,
     * the MCP `list-components` tool, and the docs TUI all read a component's
     * family + theme from here rather than each re-deriving it. A package in no
     * family (a standalone repo not yet folded into a product) falls back to the
     * "tooling" theme under its own name, so nothing is silently ungrouped.
     *
     * @return array{family:string, familyName:string, group:string}
     */
    public static function groupFor(string $packageSlug): array
    {
        $family = self::find($packageSlug);

        if ($family === null) {
            return ['family' => $packageSlug, 'familyName' => $packageSlug, 'group' => 'tooling'];
        }

        return [
            'family' => (string) $family['slug'],
            'familyName' => (string) $family['name'],
            'group' => (string) $family['group'],
        ];
    }

    /**
     * Theme order for the listing, so every surface groups families the same
     * way the /packages page does. A theme not named here sorts last.
     *
     * @return list<string>
     */
    public static function themeOrder(): array
    {
        return ['core', 'surfaces', 'documents', 'commerce', 'platform', 'tooling'];
    }

    /**
     * Distinct language labels across a family, in first-seen order.
     *
     * @return list<string>
     */
    public static function languagesFor(string $slug): array
    {
        $family = self::find($slug);
        if ($family === null) {
            return [];
        }

        $languages = [];
        foreach ($family['sections'] as $section) {
            foreach ($section['members'] as $member) {
                if (! in_array($member['language'], $languages, true)) {
                    $languages[] = $member['language'];
                }
            }
        }

        return $languages;
    }

    /**
     * Every package this capability ships as, keyed by install ecosystem.
     *
     * The thing `install_instructions` needed and did not have. It read the
     * COMPONENT's own package for a `composer` key — but a capability's PHP
     * twin is a DIFFERENT package (`fancy-flow` on npm, `fancy-flow-php` on
     * Packagist, `fancy-flow` on PyPI), so the key was never there and the tool
     * reported `composer_path: null` for a capability with two server twins.
     *
     * Derived from the same family sections `mcpPairs()` reads, so a capability
     * cannot be described one way by the MCP's project planner and another way
     * by its installer.
     *
     * @return array{npm?:string, composer?:string, pypi?:string}
     */
    public static function twinsFor(string $slug): array
    {
        $family = self::find($slug);
        if ($family === null) {
            return [];
        }

        $twins = [];

        foreach ($family['sections'] as $section) {
            foreach ($section['members'] as $member) {
                // Visible only: the installer publishes these as "run this", so
                // an unreleased twin would be advice that cannot be followed.
                if (PackageRegistry::isHidden($member['slug'])) {
                    continue;
                }

                $record = PackageRegistry::findAny($member['slug']) ?? [];

                foreach (['npm', 'composer', 'pypi'] as $ecosystem) {
                    if (is_string($record[$ecosystem] ?? null) && ! isset($twins[$ecosystem])) {
                        $twins[$ecosystem] = $record[$ecosystem];
                    }
                }
            }
        }

        return $twins;
    }

    /** @return array<int, array<string,mixed>> */
    public static function all(): array
    {
        return self::visibleFamilies();
    }

    /**
     * Every language-mirrored capability across all families, as the
     * capability → php/node package-id pairs the MCP start_project mirror
     * strategy publishes. Ids come from {@see PackageRegistry} so they stay
     * defined in one place; a language with no mirror yet is null.
     *
     * @return array<int, array{capability: string, php: ?string, node: ?string}>
     */
    public static function mcpPairs(): array
    {
        $pairs = [];

        // Visible only: the MCP publishes these as "install this for that
        // capability", so an unreleased mirror would be advice that cannot be
        // followed.
        foreach (self::visibleFamilies() as $family) {
            foreach ($family['sections'] as $section) {
                if ($section['capability'] === null) {
                    continue;
                }

                $ids = ['php' => null, 'node' => null, 'python' => null];
                foreach ($section['members'] as $member) {
                    $column = self::MCP_LANGUAGES[$member['language']] ?? null;
                    if ($column === null) {
                        continue; // React UI companions are not a server mirror.
                    }
                    $record = PackageRegistry::findAny($member['slug']) ?? [];
                    $ids[$column] = $record['composer'] ?? $record['npm'] ?? $record['pypi'] ?? null;
                }

                if ($ids['php'] === null && $ids['node'] === null && $ids['python'] === null) {
                    continue;
                }

                $pairs[] = ['capability' => $section['capability'], 'php' => $ids['php'], 'node' => $ids['node'], 'python' => $ids['python']];
            }
        }

        return $pairs;
    }
}
