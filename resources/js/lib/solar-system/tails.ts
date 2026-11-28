/**
 * Comet tails that point away from the Sun, for the solar-system page.
 *
 * fancy-graph 0.4.0 draws an arrival's tail (`cosmosCometTails`) through
 * `cometTailPoints`, which samples the body's own path a few seconds back in
 * layout time. Every body here is pinned where the ephemeris puts it
 * (`cosmos.offset`), so it has no path, and the package's tail has no length.
 * A real comet's tail points away from the Sun, so this wraps the layer and
 * hands it that path instead: for a pinned body with a tail, "where it was"
 * lies on the line from the body it orbits, out through the body. Everything
 * else reads the layout's own path.
 *
 * Type-only imports: nothing here loads three.js.
 */

import type { CosmosMeta, GraphLayer3D, GraphRenderers3D, LayerFrame3D } from "@particle-academy/fancy-graph/three";

/** World units of the longest tail, at perihelion. Under fancy-graph's default `maxCometTail` (400). */
export const SUNWARD_TAIL_MAX = 360;

/** The lens's floor: a tail strength at or under it is a comet with no visible tail. */
const TAIL_FLOOR = 0.15;

/**
 * Tail length in world units from the lens's tail strength (0.15 far out to
 * 1 at the Sun): none beyond about 5 au, growing steeply as the comet nears
 * the Sun, as a real coma and tail do.
 */
export function tailLength(strength: number, max = SUNWARD_TAIL_MAX): number {
    const k = Math.max(0, Math.min(1, (strength - TAIL_FLOOR) / (1 - TAIL_FLOOR)));
    return max * k ** 1.5;
}

/** The seconds `cometTailPoints` samples back for a tail strength (0.4.0: `8 * max(0.2, tail)`). */
const sampledSeconds = (strength: number) => 8 * Math.max(0.2, strength);

/**
 * The layout's meta with `positionAt` answering, for each pinned body with a
 * tail, a point on the anti-sunward line: `head + away * length * (time - t) / tau`.
 * `positions` and `time` are the frame's.
 */
export function sunwardMeta(meta: CosmosMeta, positions: ArrayLike<number>, time: number): CosmosMeta {
    const positionAt: CosmosMeta["positionAt"] = (i, t, out) => {
        const b = meta.bodies[i];
        if (!b || !b.pinned || b.tail <= 0 || b.parent < 0) {
            meta.positionAt(i, t, out);
            return;
        }
        const hx = positions[i * 3],
            hy = positions[i * 3 + 1],
            hz = positions[i * 3 + 2];
        const p = b.parent;
        let dx = hx - positions[p * 3],
            dy = hy - positions[p * 3 + 1],
            dz = hz - positions[p * 3 + 2];
        const d = Math.hypot(dx, dy, dz) || 1;
        dx /= d;
        dy /= d;
        dz /= d;
        const along = (tailLength(b.tail) * Math.max(0, time - t)) / sampledSeconds(b.tail);
        out[0] = hx + dx * along;
        out[1] = hy + dy * along;
        out[2] = hz + dz * along;
    };
    return { ...meta, positionAt };
}

/** Wraps fancy-graph's comet-tail layer so pinned comets trail away from the Sun. */
export function sunwardTails(base: GraphLayer3D): GraphLayer3D {
    return {
        layer: base.layer,
        mount: (ctx) => base.mount(ctx),
        update(frame: LayerFrame3D) {
            const meta = frame.meta as CosmosMeta | undefined;
            base.update(meta?.bodies ? { ...frame, meta: sunwardMeta(meta, frame.positions, frame.time) } : frame);
        },
        dispose: () => base.dispose(),
    };
}

/** The same renderers with every `comets` layer wrapped by {@link sunwardTails}. */
export function withSunwardTails(renderers: GraphRenderers3D): GraphRenderers3D {
    const swap = (layer: GraphLayer3D) => (layer.layer === "comets" ? sunwardTails(layer) : layer);
    const out: GraphRenderers3D = {};
    for (const slot of ["background", "cluster", "link", "node"] as const) {
        const layers = renderers[slot];
        if (layers === undefined) continue;
        out[slot] = Array.isArray(layers) ? layers.map(swap) : swap(layers);
    }
    return out;
}
