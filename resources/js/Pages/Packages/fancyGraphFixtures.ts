import type { GraphData } from "@particle-academy/fancy-graph";
import type { CosmosLenses } from "@particle-academy/fancy-graph/three";
import kitGraph from "../../../registry/kit-graph.json";

/**
 * The fancy-graph demos' data: the kit's own dependency map (owner, 2026-11-27).
 *
 * Every catalogue package is a node; every dependency from one of OUR packages
 * to another is a link, typed `runtime`, `peer` or `dev`. Nothing third-party
 * appears. The edges come from each package's latest PUBLISHED manifest (npm,
 * Packagist, PyPI), compiled by `php artisan kit-graph:build` into the committed
 * resources/registry/kit-graph.json, so this file never asks a registry.
 *
 * A link points from the dependent to its dependency. A node's `group` is its
 * type (it picks the colour, the clusters and the 3D layers), so the demos can
 * type by catalogue group or by language.
 *
 * Each node's `data` also carries its language, the Features that list it and
 * when its latest version was released, for the 3D map's cosmos lenses.
 *
 * Each combination is built once and kept: a new `data` object restarts the
 * layout, so switching back to a filter must hand the view the same object.
 */
export type KitGraphNode = (typeof kitGraph.nodes)[number];
export type KitGraphType = "group" | "ecosystem";
export type KitLinkKind = "all" | "runtime" | "peer" | "dev";

export const TYPE_OPTIONS: Array<{ value: KitGraphType; label: string }> = [
    { value: "group", label: "Catalogue group" },
    { value: "ecosystem", label: "Language" },
];

export const LINK_OPTIONS: Array<{ value: KitLinkKind; label: string }> = [
    { value: "all", label: "Every dependency" },
    { value: "runtime", label: "Runtime only" },
    { value: "peer", label: "Peer only" },
    { value: "dev", label: "Dev only" },
];

const ECOSYSTEM_LABEL: Record<string, string> = { ts: "TypeScript", php: "PHP", py: "Python", polyglot: "Polyglot" };

const NODES = new Map<string, KitGraphNode>(kitGraph.nodes.map((node) => [node.id, node]));

const BUILT = new Map<string, GraphData>();

/** The dependency map, typed by `type`, with only the links of `kind`. Stable per combination. */
export function kitGraphData(type: KitGraphType = "group", kind: KitLinkKind = "all"): GraphData {
    const key = `${type}|${kind}`;
    let data = BUILT.get(key);
    if (data === undefined) {
        data = {
            nodes: kitGraph.nodes.map((node) => ({
                id: node.id,
                label: node.label,
                group: type === "ecosystem" ? (ECOSYSTEM_LABEL[node.ecosystem] ?? node.ecosystem) : node.group,
                data: {
                    href: node.href,
                    version: node.version,
                    ecosystem: node.ecosystem,
                    language: ECOSYSTEM_LABEL[node.ecosystem] ?? node.ecosystem,
                    features: node.features,
                    releasedAt: node.releasedAt,
                },
            })),
            links: kitGraph.links
                .filter((link) => kind === "all" || link.kind === kind)
                .map((link) => ({ id: `${link.source}|${link.target}|${link.kind}`, source: link.source, target: link.target, kind: link.kind })),
        };
        BUILT.set(key, data);
    }

    return data;
}

/** One package of the map, for the "selected" readout. */
export function kitGraphNode(id: string | null): KitGraphNode | null {
    return id === null ? null : (NODES.get(id) ?? null);
}

/** How many packages and links the map holds, for captions. */
export const KIT_GRAPH_COUNTS = { packages: kitGraph.nodes.length, links: kitGraph.links.length };

/** How many days back a release still trails a comet's tail in the 3D map. */
export const RECENT_RELEASE_DAYS = 14;

export type KitGalaxyField = "catalogue" | "features" | "language";

/** What the 3D map gathers into galaxies. Each choice re-forms them. */
export const GALAXY_OPTIONS: Array<{ value: KitGalaxyField; label: string }> = [
    { value: "catalogue", label: "Catalogue group" },
    { value: "features", label: "Feature" },
    { value: "language", label: "Language" },
];

/** A port's or adapter's suffix, and which sibling anchors a capability that has no bare-named package. */
const PORT_SUFFIX = /-(php|js|ts|py|ui)$/;
const ANCHOR_ORDER = ["php", "js", "ts", "py", "ui"];

/**
 * What each package orbits in the 3D map, derived from the artifact's ids:
 *
 * - an adapter or port orbits the longest other package id it extends
 *   (`holy-sheet-js` and `holy-sheet-py` orbit `holy-sheet`, `fancy-3d-three`
 *   orbits `fancy-3d`, and `prism-browser-ts` orbits `prism-browser`, which
 *   orbits `prism`, so it is a moon);
 * - siblings with no bare-named package (`fancy-chat-js`, `-php`, `-ui`)
 *   orbit one of themselves, the first by `php, js, ts, py, ui`.
 *
 * Everything else is a star of its own.
 */
export function kitMirrorOf(): Map<string, string> {
    const ids = kitGraph.nodes.map((n) => n.id).sort();
    const out = new Map<string, string>();
    const orphans = new Map<string, string[]>();
    for (const id of ids) {
        let base: string | null = null;
        for (const other of ids) if (other !== id && id.startsWith(`${other}-`) && (base === null || other.length > base.length)) base = other;
        if (base !== null) out.set(id, base);
        else if (PORT_SUFFIX.test(id)) {
            const stem = id.replace(PORT_SUFFIX, "");
            orphans.set(stem, [...(orphans.get(stem) ?? []), id]);
        }
    }
    for (const members of orphans.values()) {
        if (members.length < 2) continue;
        const rank = (id: string) => ANCHOR_ORDER.indexOf(id.match(PORT_SUFFIX)![1]);
        const [anchor, ...rest] = [...members].sort((a, b) => rank(a) - rank(b) || a.localeCompare(b));
        for (const id of rest) out.set(id, anchor);
    }
    return out;
}

const MIRROR_OF = kitMirrorOf();
const FEATURE_NAME = new Map(kitGraph.features.map((f) => [f.slug, f.name]));
const CATALOGUE_LABEL: Record<string, string> = { core: "Core", surfaces: "Surfaces", platform: "Platform", documents: "Documents", commerce: "Commerce", tooling: "Tooling" };
const BUILT_COSMOS = new Map<string, GraphData>();

/**
 * The 3D map's data: language is the colour (`group`), the catalogue group
 * and Features (by display name, so a galaxy is named for people), language
 * and release date ride in `data` for the lenses, and a
 * `mirror-of` link ties each port or adapter to what it orbits. Dependency
 * links of `kind` stay, as light. Stable per kind.
 */
export function kitCosmosData(kind: KitLinkKind = "all"): GraphData {
    let data = BUILT_COSMOS.get(kind);
    if (data === undefined) {
        data = {
            nodes: kitGraph.nodes.map((node) => {
                const language = ECOSYSTEM_LABEL[node.ecosystem] ?? node.ecosystem;
                return {
                    id: node.id,
                    // The short id: a sky of `particle-academy/...` names is unreadable.
                    label: node.id,
                    group: language,
                    data: {
                        href: node.href,
                        version: node.version,
                        ecosystem: node.ecosystem,
                        language,
                        catalogue: CATALOGUE_LABEL[node.group] ?? node.group,
                        features: node.features.map((slug) => FEATURE_NAME.get(slug) ?? slug),
                        releasedAt: node.releasedAt,
                    },
                };
            }),
            links: [
                ...[...MIRROR_OF].map(([source, target]) => ({ id: `${source}|${target}|mirror-of`, source, target, kind: "mirror-of" })),
                ...kitGraph.links
                    .filter((link) => kind === "all" || link.kind === kind)
                    .map((link) => ({ id: `${link.source}|${link.target}|${link.kind}`, source: link.source, target: link.target, kind: link.kind })),
            ],
        };
        BUILT_COSMOS.set(kind, data);
    }
    return data;
}

const LANGUAGES = [...new Set(kitGraph.nodes.map((n) => ECOSYSTEM_LABEL[n.ecosystem] ?? n.ecosystem))].sort();

/**
 * The 3D map's cosmos lenses (fancy-graph 0.4.0), as a universe: a spiral
 * galaxy per `galaxies` value (catalogue group, Feature or language) round
 * its own core; each package a star, its ports and adapters orbiting it
 * (`mirror-of`); dependencies as light, drawn for the focus only; a
 * constellation per language to switch on; and a comet for every package
 * released in the last two weeks. Plain JSON.
 */
export function kitCosmos(galaxies: KitGalaxyField = "catalogue"): CosmosLenses {
    return {
        systems: { by: { relation: "mirror-of" } },
        galaxies: { by: { field: galaxies } },
        sort: { by: "degree", dir: "desc" },
        constellations: LANGUAGES.map((language) => ({ id: `language:${language}`, label: language, match: { field: "language", value: language } })),
        comets: [{ field: "releasedAt", within: `${RECENT_RELEASE_DAYS}d` }],
    };
}
