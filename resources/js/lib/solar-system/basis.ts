/**
 * The 3x3 map the cosmos layout applies to `cosmos.offset`: world = parent +
 * B * offset. fancy-graph turns offsets into its home-view basis; rather than
 * copy that formula, this measures B from the layout's own placements (least
 * squares over every body the Sun holds), so drawn orbit paths line up with
 * the bodies whatever the view basis is.
 *
 * Type-only imports: nothing here loads three.js.
 */

import type { CosmosMeta } from "@particle-academy/fancy-graph/three";

export type Basis = [number, number, number, number, number, number, number, number, number];

interface GraphLike {
    nodes: ReadonlyArray<{ id: string; cosmos?: { offset?: number[] } }>;
    index: ReadonlyMap<string, number>;
}

function invert3(m: number[]): number[] | null {
    const [a, b, c, d, e, f, g, h, i] = m;
    const A = e * i - f * h, B = -(d * i - f * g), C = d * h - e * g;
    const det = a * A + b * B + c * C;
    if (Math.abs(det) < 1e-12) return null;
    const k = 1 / det;
    return [A * k, -(b * i - c * h) * k, (b * f - c * e) * k, B * k, (a * i - c * g) * k, -(a * f - c * d) * k, C * k, -(a * h - b * g) * k, (a * e - b * d) * k];
}

/** B, row-major, or null when the layout pinned too few bodies to measure it. */
export function offsetBasis(meta: CosmosMeta, graph: GraphLike, star = "sun"): Basis | null {
    const s = graph.index.get(star);
    if (s === undefined) return null;
    const at = (i: number) => {
        const out = [0, 0, 0];
        meta.positionAt(i, 0, out);
        return out;
    };
    const sun = at(s);
    const WO = new Array(9).fill(0);
    const OO = new Array(9).fill(0);
    let used = 0;
    graph.nodes.forEach((node, i) => {
        const o = node.cosmos?.offset;
        const b = meta.bodies[i];
        if (!o || o.length !== 3 || !b || b.parent !== s) return;
        const p = at(i);
        const w = [p[0] - sun[0], p[1] - sun[1], p[2] - sun[2]];
        for (let r = 0; r < 3; r++) {
            for (let c = 0; c < 3; c++) {
                WO[r * 3 + c] += w[r] * o[c];
                OO[r * 3 + c] += o[r] * o[c];
            }
        }
        used++;
    });
    if (used < 3) return null;
    const inv = invert3(OO);
    if (!inv) return null;
    const out = new Array(9).fill(0);
    for (let r = 0; r < 3; r++) for (let c = 0; c < 3; c++) for (let k = 0; k < 3; k++) out[r * 3 + c] += WO[r * 3 + k] * inv[k * 3 + c];
    return out as Basis;
}
