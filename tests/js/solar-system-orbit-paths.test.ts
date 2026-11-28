import { describe, expect, it } from "vitest";
import { BODIES, BODY_IDS, buildSolarSystemGraph, orbitPaths, skyAt } from "../../resources/js/lib/solar-system";

/**
 * Orbit paths for the page's orbits layer: each body's real ellipse,
 * compressed exactly as its own offset, so the body sits on the path it is
 * drawn with. And light links can be left out, so nothing between two
 * planets reads as a path between them.
 */

const NOW = "2026-11-28T12:00:00Z";

/** Shortest distance from a point to a closed polyline. */
function distanceToLoop(p: number[], flat: number[]): number {
    let best = Infinity;
    const n = flat.length / 3;
    for (let k = 0; k < n; k++) {
        const a = flat.slice(k * 3, k * 3 + 3);
        const b = flat.slice(((k + 1) % n) * 3, ((k + 1) % n) * 3 + 3);
        const ab = b.map((v, i) => v - a[i]);
        const ap = p.map((v, i) => v - a[i]);
        const len2 = ab.reduce((s, v) => s + v * v, 0) || 1;
        const t = Math.max(0, Math.min(1, ap.reduce((s, v, i) => s + v * ab[i], 0) / len2));
        best = Math.min(best, Math.hypot(...ap.map((v, i) => v - t * ab[i])));
    }
    return best;
}

describe("orbit paths", () => {
    const paths = orbitPaths(NOW);
    const nodes = new Map(buildSolarSystemGraph({ now: NOW }).nodes.map((n) => [n.id, n]));

    it("draws one closed path for every body but the Sun, round its own parent", () => {
        expect(paths.map((p) => p.id).sort()).toEqual(BODY_IDS.filter((id) => id !== "sun").slice().sort());
        for (const p of paths) {
            expect(p.parent).toBe(BODIES[p.id].parent);
            expect(p.points.length % 3).toBe(0);
            expect(p.points.length / 3).toBeGreaterThanOrEqual(96);
            expect(p.points.every(Number.isFinite)).toBe(true);
        }
    });

    it("runs through every body where it is drawn now", () => {
        for (const p of paths) {
            const offset = nodes.get(p.id)!.cosmos.offset as [number, number, number];
            const r = Math.hypot(...offset);
            expect(distanceToLoop(offset, p.points), p.id).toBeLessThan(r * 0.005);
        }
    });

    it("gives the comets their long ellipses: Halley reaches past Neptune (35 au against 30), Hale-Bopp far beyond", () => {
        const reach = (id: string) => Math.max(...paths.find((p) => p.id === id)!.points.reduce<number[]>((acc, _, i, a) => (i % 3 === 0 ? [...acc, Math.hypot(a[i], a[i + 1], a[i + 2])] : acc), []));
        const neptune = reach("neptune");
        expect(reach("halley")).toBeGreaterThan(neptune);
        expect(reach("hale-bopp")).toBeGreaterThan(reach("halley") * 2);
    });
});

describe("light links", () => {
    it("can be left out, keeping only the orbits relation", () => {
        const sky = skyAt(NOW, { light: false });
        expect(sky.graph.links.length).toBeGreaterThan(0);
        expect(sky.graph.links.every((l) => l.kind === "orbits")).toBe(true);
        expect(skyAt(NOW).graph.links.some((l) => l.kind !== "orbits")).toBe(true);
    });
});
