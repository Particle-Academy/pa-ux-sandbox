<?php

namespace App\Support;

/**
 * Real output of the kit's headless subagents, captured by the lab (flabs).
 *
 * Owner, 2026-11-27: the page exists to show the QUALITY a subagent produces,
 * from real lab builds. Never a mockup, never a hand-built reference site (the
 * lab's `reference` builder), and never a claimed pass.
 *
 * Owner, 2026-11-28: public pages carry no internal QA verdicts, reviewer
 * scores or disclaimers. Each `caption` states only the brief, the model and
 * the date. The lab's grading stays in the lab.
 *
 * How they were chosen (2026-11-27, read-only from the lab): every lane with a
 * site capture (163; 93 built by a model through `SiteCharlotteBuilder`, 70 by
 * the reference builder and excluded) ranked by structural outcome, then the
 * lab reviewer's score, keeping the newest models (Opus 5.5, Fable 5.2) and
 * one build per brief. Source: `storage/app/private/site-captures/lane-<lane>/
 * 1280.png` in fancy-labs; per-lane results at GET `/lab/runs/<run>/lanes`.
 *
 * `src` is the top 800px of the 1280px capture at 960x600; `full` is the whole
 * page at 1280px. Both webp. A subagent with no captures maps to `[]`, and the
 * page says so.
 */
final class SubagentShowcase
{
    /**
     * @var array<string, list<array{run: int, lane: int, model: string, date: string, brief: string, caption: string, src: string, full: string, alt: string}>>
     */
    public const SHOTS = [
        'charlotte' => [
            [
                'run' => 754,
                'lane' => 1023,
                'model' => 'Claude Opus 5.5',
                'date' => '2026-11-15',
                'brief' => 'Fitness studio',
                'caption' => 'Fitness studio, built by Claude Opus 5.5 on 2026-11-15.',
                'src' => '/subagent-shots/charlotte/run-754-fitness-studio-top.webp',
                'full' => '/subagent-shots/charlotte/run-754-fitness-studio.webp',
                'alt' => 'Charlotte\'s page for Pulse Room, a small-group strength studio: headline, booking buttons and a "Max 8 people per class" panel.',
            ],
            [
                'run' => 547,
                'lane' => 796,
                'model' => 'Claude Opus 5.5',
                'date' => '2026-11-13',
                'brief' => 'SaaS product landing page',
                'caption' => 'SaaS product landing page, built by Claude Opus 5.5 on 2026-11-13.',
                'src' => '/subagent-shots/charlotte/run-547-saas-landing-top.webp',
                'full' => '/subagent-shots/charlotte/run-547-saas-landing.webp',
                'alt' => 'Charlotte\'s landing page for Ledgerline, accounting software for freelancers: serif headline, free-trial button and a summary card.',
            ],
            [
                'run' => 656,
                'lane' => 919,
                'model' => 'Claude Fable 5.2',
                'date' => '2026-11-13',
                'brief' => 'Neighbourhood bakery',
                'caption' => 'Neighbourhood bakery, built by Claude Fable 5.2 on 2026-11-13.',
                'src' => '/subagent-shots/charlotte/run-656-bakery-top.webp',
                'full' => '/subagent-shots/charlotte/run-656-bakery.webp',
                'alt' => 'Charlotte\'s page for Crumb & Co., a bakery on Alder Street: headline, call and email buttons, and a photo of a sourdough loaf.',
            ],
            [
                'run' => 657,
                'lane' => 920,
                'model' => 'Claude Fable 5.2',
                'date' => '2026-11-13',
                'brief' => 'Small law firm',
                'caption' => 'Small law firm, built by Claude Fable 5.2 on 2026-11-13.',
                'src' => '/subagent-shots/charlotte/run-657-law-firm-top.webp',
                'full' => '/subagent-shots/charlotte/run-657-law-firm.webp',
                'alt' => 'Charlotte\'s page for Harrow & Vale, an employment law firm: "We act for employees, not employers." beside a desk photo.',
            ],
            [
                'run' => 758,
                'lane' => 1027,
                'model' => 'Claude Opus 5.5',
                'date' => '2026-11-15',
                'brief' => 'B2B consultancy',
                'caption' => 'B2B consultancy, built by Claude Opus 5.5 on 2026-11-15.',
                'src' => '/subagent-shots/charlotte/run-758-b2b-consultancy-top.webp',
                'full' => '/subagent-shots/charlotte/run-758-b2b-consultancy.webp',
                'alt' => 'Charlotte\'s page for Meridian Ops, a warehouse picking consultancy: "Fewer picking errors in your warehouse." beside a warehouse aisle photo.',
            ],
        ],
    ];

    /**
     * The captures for one subagent, best first; `[]` when the lab has none.
     *
     * @return list<array{run: int, lane: int, model: string, date: string, brief: string, caption: string, src: string, full: string, alt: string}>
     */
    public static function for(string $slug): array
    {
        return self::SHOTS[$slug] ?? [];
    }
}
