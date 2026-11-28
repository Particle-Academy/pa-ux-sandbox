<?php

namespace App\Support;

/**
 * Real output of the kit's headless subagents, captured by the lab (flabs).
 *
 * Owner, 2026-11-27: the page exists to show the QUALITY a subagent produces.
 * The earlier bar, "only passing runs", showed nothing at all, because no
 * website run has passed the reviewer's professional-grade bar yet. So these
 * are the best real builds by the lab's own evidence, each captioned with the
 * reviewer's actual verdict. Never a mockup, never a hand-built reference site
 * (the lab's `reference` builder), and never a claimed pass.
 *
 * How they were chosen (2026-11-27, read-only from the lab): every lane with a
 * site capture (163; 93 built by a model through `SiteCharlotteBuilder`, 70 by
 * the reference builder and excluded) ranked by structural outcome, then the
 * reviewer's 0-100 score, keeping the newest models (Opus 5.5, Fable 5.2) and
 * one build per brief. Source: `storage/app/private/site-captures/lane-<lane>/
 * 1280.png` in fancy-labs, verdicts from GET `/lab/runs/<run>/lanes`.
 *
 * `src` is the top 800px of the 1280px capture at 960x600; `full` is the whole
 * page at 1280px. Both webp. A subagent with no captures maps to `[]`, and the
 * page says so.
 */
final class SubagentShowcase
{
    /**
     * @var array<string, list<array{run: int, lane: int, model: string, date: string, brief: string, score: float, verdict: string, src: string, full: string, alt: string}>>
     */
    public const SHOTS = [
        'charlotte' => [
            [
                'run' => 754,
                'lane' => 1023,
                'model' => 'Claude Opus 5.5',
                'date' => '2026-11-15',
                'brief' => 'Fitness studio',
                'score' => 84.6,
                'verdict' => 'Structural checks passed. The reviewer scored it 84.6 of 100 and did not pass it as professional-grade: it flagged a generic, decorative hero block and a thin location section.',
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
                'score' => 83.6,
                'verdict' => 'Structural checks passed. The reviewer scored it 83.6 of 100 and did not pass it as professional-grade: it flagged an unbalanced two-card pricing row at desktop and a cramped mobile nav.',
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
                'score' => 82.9,
                'verdict' => 'Structural checks passed. The reviewer scored it 82.9 of 100 and did not pass it as professional-grade: it flagged filler copy on the product cards and dashed borders repeated until they read as a template.',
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
                'score' => 82.8,
                'verdict' => 'Structural checks passed. The reviewer scored it 82.8 of 100 and did not pass it as professional-grade: it flagged the required legal disclaimer as too small to notice, in the footer only.',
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
                'score' => 82.3,
                'verdict' => 'Structural checks passed. The reviewer scored it 82.3 of 100 and did not pass it as professional-grade: it flagged the 41% figure repeated four times and step cards that only restate their headings.',
                'src' => '/subagent-shots/charlotte/run-758-b2b-consultancy-top.webp',
                'full' => '/subagent-shots/charlotte/run-758-b2b-consultancy.webp',
                'alt' => 'Charlotte\'s page for Meridian Ops, a warehouse picking consultancy: "Fewer picking errors in your warehouse." beside a warehouse aisle photo.',
            ],
        ],
    ];

    /**
     * The captures for one subagent, best first; `[]` when the lab has none.
     *
     * @return list<array{run: int, lane: int, model: string, date: string, brief: string, score: float, verdict: string, src: string, full: string, alt: string}>
     */
    public static function for(string $slug): array
    {
        return self::SHOTS[$slug] ?? [];
    }
}
