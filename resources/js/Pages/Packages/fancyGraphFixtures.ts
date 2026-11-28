import type { GraphData } from "@particle-academy/fancy-graph";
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
                data: { href: node.href, version: node.version, ecosystem: node.ecosystem },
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
