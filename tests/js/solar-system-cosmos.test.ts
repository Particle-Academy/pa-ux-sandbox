import { describe, expect, it } from "vitest";
import { normalizeGraph } from "@particle-academy/fancy-graph/core";
import { cometTailPoints, cosmosLayout, cosmosRenderers, prepareCosmos, type CosmosMeta, type GraphLayer3D } from "@particle-academy/fancy-graph/three";
import { BODIES, cosmosSize, skyAt, type Sky } from "../../resources/js/lib/solar-system";
import { offsetBasis } from "../../resources/js/lib/solar-system/basis";
import { SUNWARD_TAIL_MAX, sunwardMeta, tailLength, withSunwardTails } from "../../resources/js/lib/solar-system/tails";

/**
 * The solar-system data run through the REAL fancy-graph 0.4.0 cosmos layout,
 * not a copy of its types: the two places the data leans on how the layout
 * reads it.
 *
 * 1. `cosmos.offset` on a body with a parent is added to that PARENT's live
 *    position (cosmos-layout `placeOne`). A moon's offset must therefore be
 *    relative to its planet, or the planet's distance from the Sun counts twice.
 * 2. An arrival's tail is drawn from the body's own path over the last few
 *    seconds of layout time (`cometTailPoints`). A pinned body has no path, so
 *    the page supplies one that points away from the Sun.
 */

const NOW = "2026-11-28T12:00:00Z";

function laidOut(sky: Sky) {
    const data = prepareCosmos(sky.graph as never, sky.lenses as never);
    const graph = normalizeGraph(data);
    const layout = cosmosLayout({ ...(sky.lenses as object), galaxyOrbitSpeed: 0 });
    const out = new Float32Array(graph.nodes.length * 3);
    layout.init!(graph, out, undefined as never);
    const meta = layout.meta as CosmosMeta;
    const at = (id: string): [number, number, number] => {
        const i = graph.index.get(id)!;
        return [out[i * 3], out[i * 3 + 1], out[i * 3 + 2]];
    };
    return { graph, out, meta, at };
}

const sub = (a: number[], b: number[]) => a.map((v, i) => v - b[i]);
const len = (a: number[]) => Math.hypot(...a);
const dot = (a: number[], b: number[]) => a.reduce((s, v, i) => s + v * b[i], 0);
const angle = (a: number[], b: number[]) => Math.acos(Math.max(-1, Math.min(1, dot(a, b) / (len(a) * len(b)))));
const vec = (v: { x: number; y: number; z: number }) => [v.x, v.y, v.z];

describe("the sky under fancy-graph's own cosmos layout", () => {
    const sky = skyAt(NOW);
    const { meta, at, graph } = laidOut(sky);

    it("pins every body, and reports no placement or look issues", () => {
        expect(meta.placementIssues).toEqual([]);
        expect(meta.lookIssues).toEqual([]);
        for (const id of ["earth", "moon", "jupiter", "io", "halley"]) expect(meta.bodies[graph.index.get(id)!].pinned).toBe(true);
    });

    it("puts each planet at its compressed distance from the Sun", () => {
        for (const id of ["mercury", "earth", "jupiter", "neptune", "pluto"]) {
            const r = len(sub(at(id), at("sun")));
            expect(r).toBeCloseTo(400 * Math.sqrt(sky.positions[id as "earth"].distanceFromSunAu), 1);
        }
    });

    it("puts each moon at its compressed distance from ITS PLANET, not from the Sun", () => {
        for (const [moon, planet] of [["moon", "earth"], ["io", "jupiter"], ["titan", "saturn"], ["triton", "neptune"], ["charon", "pluto"]] as const) {
            const parentRadius = BODIES[planet].facts.radiusKm!.value;
            const expected = cosmosSize(parentRadius) * (1.5 + 0.35 * Math.sqrt(sky.positions[moon].distanceFromParentKm / parentRadius));
            expect(len(sub(at(moon), at(planet)))).toBeCloseTo(expected, 1);
        }
    });

    it("keeps each moon's real direction from its planet", () => {
        // The layout turns the whole sky into its view basis, so compare an angle, which no rotation changes.
        for (const [moon, planet] of [["moon", "earth"], ["ganymede", "jupiter"], ["titan", "saturn"]] as const) {
            const real = angle(vec(sky.positions[moon].relative), vec(sky.positions[planet].heliocentric));
            const drawn = angle(sub(at(moon), at(planet)), sub(at(planet), at("sun")));
            expect(drawn).toBeCloseTo(real, 3);
        }
    });

    it("gives every comet an arrival tail of the strength the data asks for", () => {
        const comets = meta.comets.map((c) => meta.ids[c.index]).sort();
        expect(comets).toEqual(["67p", "encke", "hale-bopp", "halley"]);
        for (const id of comets) {
            const node = sky.graph.nodes.find((n) => n.id === id)!;
            const ageDays = (Date.parse(NOW) - Date.parse(node.data.tailFrom as string)) / 86_400_000;
            expect(meta.bodies[graph.index.get(id)!].tail).toBeCloseTo(Math.max(0.15, 1 - ageDays / 100), 6);
        }
    });
});

describe("comet tails that point away from the Sun", () => {
    // Encke: perihelion 2027-02-19, so in January 2027 it is well inside 1 au.
    const sky = skyAt("2027-01-25T00:00:00Z");
    const { meta, out, at, graph } = laidOut(sky);
    const encke = graph.index.get("encke")!;

    it("the package alone draws a pinned comet's tail along its motion, and it has none", () => {
        const [h, , e] = cometTailPoints(meta, encke, 10, 400);
        expect(len(sub(e, h))).toBeLessThan(1e-3);
    });

    it("draws it from the Sun outward instead, its length following the tail strength", () => {
        const time = 10;
        const [h, m, e] = cometTailPoints(sunwardMeta(meta, out, time), encke, time, 400);
        const tail = sub(e, h);
        const fromSun = sub(at("encke"), at("sun"));
        expect(angle(tail, fromSun)).toBeLessThan(1e-4);
        expect(angle(sub(m, h), fromSun)).toBeLessThan(1e-4);
        expect(len(tail)).toBeCloseTo(tailLength(meta.bodies[encke].tail), 2);
        expect(len(tail)).toBeGreaterThan(SUNWARD_TAIL_MAX * 0.5);
    });

    it("shrinks to nothing far from the Sun, and is longest at perihelion", () => {
        expect(tailLength(0.15)).toBe(0);
        expect(tailLength(1)).toBe(SUNWARD_TAIL_MAX);
        expect(tailLength(0.6)).toBeLessThan(tailLength(0.8));
    });

    it("leaves every other body's path to the layout", () => {
        const time = 3;
        const wrapped = sunwardMeta(meta, out, time);
        const earth = graph.index.get("earth")!;
        const a = [0, 0, 0], b = [0, 0, 0];
        meta.positionAt(earth, time - 2, a);
        wrapped.positionAt(earth, time - 2, b);
        expect(b).toEqual(a);
    });
});

describe("withSunwardTails", () => {
    it("wraps the cosmos's comet-tail layer and keeps every other layer as it is", () => {
        const base = cosmosRenderers(skyAt(NOW).lenses as never);
        const swapped = withSunwardTails(base);
        const flat = (r: typeof base) => (["background", "cluster", "link", "node"] as const).flatMap((k) => (r[k] === undefined ? [] : Array.isArray(r[k]) ? (r[k] as GraphLayer3D[]) : [r[k] as GraphLayer3D]));
        const before = flat(base), after = flat(swapped);
        expect(after).toHaveLength(before.length);
        expect(before.filter((l) => l.layer === "comets")).toHaveLength(1);
        after.forEach((layer, i) => {
            if (layer.layer === "comets") expect(layer).not.toBe(before[i]);
            else expect(layer).toBe(before[i]);
        });
    });
});

describe("offsetBasis", () => {
    it("measures the map the layout applies to offsets, so a moon is found from its planet the same way", () => {
        const sky = skyAt(NOW);
        const { meta, at, graph } = laidOut(sky);
        const B = offsetBasis(meta, graph as never)!;
        expect(B).not.toBeNull();
        const apply = (o: number[]) => [0, 1, 2].map((r) => B[r * 3] * o[0] + B[r * 3 + 1] * o[1] + B[r * 3 + 2] * o[2]);
        for (const [id, parent] of [["mars", "sun"], ["moon", "earth"], ["titan", "saturn"], ["halley", "sun"]]) {
            const o = sky.graph.nodes.find((n) => n.id === id)!.cosmos.offset!;
            const expected = apply(o).map((v, i) => v + at(parent)[i]);
            expect(len(sub(at(id), expected)), id).toBeLessThan(0.05);
        }
    });
});
