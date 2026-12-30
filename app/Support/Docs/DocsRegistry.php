<?php

namespace App\Support\Docs;

use App\Support\Brand;

/**
 * Sidebar layout + page metadata for the /docs hub. Each page references a
 * markdown file under resources/docs/{slug}.md and a sidebar group it belongs to.
 *
 * Add new pages by extending {@see SECTIONS} — the controller, sidebar nav,
 * and previous/next chrome update automatically.
 */
class DocsRegistry
{
    /**
     * @var array<int, array{
     *   label: string,
     *   pages: array<int, array{slug: string, title: string, description?: string}>
     * }>
     */
    private const SECTIONS = [
        [
            'label' => 'Getting started',
            'pages' => [
                ['slug' => 'introduction', 'title' => 'Introduction', 'description' => 'What '.Brand::NAME.' is and the problem it solves.'],
                ['slug' => 'installation', 'title' => 'Installation', 'description' => 'Add '.Brand::NAME.' to a React or Laravel app.'],
                ['slug' => 'starter-kit', 'title' => 'Laravel starter kit', 'description' => 'Scaffold a fresh Laravel + Inertia + React app with '.Brand::NAME.' and Fortify auth preinstalled — one `laravel new --using=` command.'],
                ['slug' => 'mobile-starter-kit', 'title' => 'Mobile starter kit', 'description' => 'Make an iOS and Android app with Expo and '.Brand::NAME.' — one `create-expo-app` command, for any backend.'],
                ['slug' => 'theming', 'title' => 'Theming', 'description' => 'Tailwind v4 design tokens, dark mode, custom palettes.'],
                ['slug' => 'typography', 'title' => 'Typography', 'description' => 'Fonts in a Fancy app: self-hosted and same-origin, custom and Google Fonts on Laravel + Vite + Tailwind v4, licensing, and fonts for deterministic layout.'],
            ],
        ],
        [
            'label' => 'Building with Fancy',
            'pages' => [
                ['slug' => 'building', 'title' => 'Building with Fancy', 'description' => 'The stack, the loop, and how the tutorials fit together.'],
                ['slug' => 'layouts', 'title' => 'Layouts & app shell', 'description' => 'Persistent layouts, navbars, sidebars, and multi-screen shells.'],
                ['slug' => 'page-transitions', 'title' => 'Page transitions', 'description' => 'Animate Inertia navigation with fancy-inertia crossfades.'],
                ['slug' => 'mobile', 'title' => 'Mobile & responsive', 'description' => 'Tailwind v4 breakpoints, touch, mobile nav, and SSR-safe rendering.'],
                ['slug' => 'seo', 'title' => 'SEO & SSR', 'description' => 'Real content on the first byte — server-side rendering, per-page meta + Open Graph + JSON-LD, sitemap / robots / llms.txt.'],
                ['slug' => 'end-user-optimization', 'title' => 'EUO — End-User Optimization', 'description' => 'The counterpart to SEO: optimize for what humans AND agents actually do in your UI, not just what bots crawl. Powered by fancy-heuristics + fancy-pixel.'],
                ['slug' => 'designing-human-plus', 'title' => 'Designing for Human+', 'description' => 'Design surfaces humans and agents share — presence, trust, affordances.'],
                ['slug' => 'developing-human-plus', 'title' => 'Developing for Human+', 'description' => 'The component contract in code — controlled state, handles, bridges.'],
            ],
        ],
        [
            'label' => 'Wrapper packages',
            'pages' => [
                ['slug' => 'wrapper-packages', 'title' => 'Wrapping other libraries', 'description' => 'The packages that wrap ECharts, React Flow, three.js, Babylon, xterm.js, TanStack Query & Inertia — with deep links.'],
            ],
        ],
        [
            'label' => 'TanStack',
            'pages' => [
                ['slug' => 'tanstack', 'title' => 'TanStack in '.Brand::NAME, 'description' => 'Where the suite adopts TanStack Query, Table and Virtual — always as optional peers, never as dependencies — plus the Live Contract that maps broadcast events to query keys, and what we deliberately did not adopt.'],
            ],
        ],
        [
            'label' => 'Distribution',
            'pages' => [
                ['slug' => 'cli', 'title' => 'CLI', 'description' => 'fancy-ui CLI reference — init, add, list, search.'],
                ['slug' => 'registry', 'title' => 'Registry', 'description' => 'The /r/index.json + /r/{slug}.json contract.'],
            ],
        ],
        [
            'label' => 'Agents',
            'pages' => [
                ['slug' => 'plugin', 'title' => 'Agent plugins', 'description' => 'One-step install of the registry MCP + the Fancy skills, for Claude Code and Codex.'],
                ['slug' => 'mcp', 'title' => 'MCP servers', 'description' => 'Install-MCP, runtime bridges, and how agents drive the UI.'],
                ['slug' => 'human-plus-ux', 'title' => 'Human+ UX', 'description' => 'The architectural framework — humans and agents in the same UI.'],
            ],
        ],
        [
            'label' => 'Reference',
            'pages' => [
                ['slug' => 'requirements', 'title' => 'Minimum requirements', 'description' => 'Supported browsers and versions, plus the PHP, Laravel and Node floors — and which layer of the stack sets each number.'],
                ['slug' => 'versions', 'title' => 'Versions & support', 'description' => 'Kit versions vs package versions, how long each release line is supported, and what happens at end of life.'],
                ['slug' => 'changelog', 'title' => 'Changelog', 'description' => 'Release notes across every '.Brand::NAME.' package.'],
            ],
        ],
    ];

    /** @return list<array{label: string, pages: list<array{slug: string, title: string, description?: string}>}> */
    public static function sections(): array
    {
        return self::SECTIONS;
    }

    /** @return list<array{slug: string, title: string, description?: string, section: string}> */
    public static function flat(): array
    {
        $flat = [];
        foreach (self::SECTIONS as $section) {
            foreach ($section['pages'] as $page) {
                $flat[] = $page + ['section' => $section['label']];
            }
        }

        return $flat;
    }

    /** @return array{slug: string, title: string, description?: string, section: string}|null */
    public static function find(string $slug): ?array
    {
        foreach (self::flat() as $page) {
            if ($page['slug'] === $slug) {
                return $page;
            }
        }

        return null;
    }

    /**
     * @return array{prev: array{slug: string, title: string}|null, next: array{slug: string, title: string}|null}
     */
    public static function neighbors(string $slug): array
    {
        $flat = self::flat();
        $i = null;
        foreach ($flat as $idx => $page) {
            if ($page['slug'] === $slug) {
                $i = $idx;
                break;
            }
        }
        if ($i === null) {
            return ['prev' => null, 'next' => null];
        }

        return [
            'prev' => $i > 0 ? ['slug' => $flat[$i - 1]['slug'], 'title' => $flat[$i - 1]['title']] : null,
            'next' => isset($flat[$i + 1]) ? ['slug' => $flat[$i + 1]['slug'], 'title' => $flat[$i + 1]['title']] : null,
        ];
    }
}
