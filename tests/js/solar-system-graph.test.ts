import { describe, expect, it } from "vitest";
import {
    BODIES,
    BODY_IDS,
    PROVENANCE,
    SOURCES,
    buildSolarSystemGraph,
    cosmosSize,
    skyAt,
    solarSystemLenses,
} from "../../resources/js/lib/solar-system";

/**
 * The solar system as fancy-graph data: one node per body, gravity (`orbits`)
 * for what goes round what, light only for facts that are true, and every
 * number on a body's card traceable to a cited source.
 */

const NOW = "2026-11-28T12:00:00Z";

const MOONS: Record<string, string> = {
    moon: "earth",
    phobos: "mars",
    deimos: "mars",
    io: "jupiter",
    europa: "jupiter",
    ganymede: "jupiter",
    callisto: "jupiter",
    titan: "saturn",
    enceladus: "saturn",
    rhea: "saturn",
    iapetus: "saturn",
    titania: "uranus",
    oberon: "uranus",
    triton: "neptune",
    charon: "pluto",
};
const PLANETS = ["mercury", "venus", "earth", "mars", "jupiter", "saturn", "uranus", "neptune"];
const DWARFS = ["pluto", "ceres"];
const COMETS = ["halley", "encke", "67p", "hale-bopp"];

describe("the catalogue", () => {
    it("holds the Sun, eight planets, Pluto and Ceres, the major moons and four comets", () => {
        expect([...BODY_IDS].sort()).toEqual(["sun", ...PLANETS, ...DWARFS, ...Object.keys(MOONS), ...COMETS].sort());
        for (const [moon, parent] of Object.entries(MOONS)) expect(BODIES[moon as "moon"].parent).toBe(parent);
    });

    it("cites a source that exists for every number on every card", () => {
        for (const id of BODY_IDS) {
            const f = BODIES[id].facts;
            for (const field of [f.massKg, f.radiusKm, f.orbitalPeriodDays, f.rotationHours, f.dayHours]) {
                if (field === null) continue;
                expect(Number.isFinite(field.value)).toBe(true);
                expect(SOURCES[field.source], `${id}: ${field.source}`).toBeDefined();
            }
            if (f.discovery.source !== null) expect(SOURCES[f.discovery.source], `${id} discovery`).toBeDefined();
            expect(f.summary.length).toBeGreaterThan(20);
            for (const s of f.summarySources) expect(SOURCES[s], `${id} summary: ${s}`).toBeDefined();
            for (const m of f.missions) expect(SOURCES[m.source], `${id} mission ${m.name}`).toBeDefined();
        }
    });

    it("has a radius for every body, and a mass for everything but the comets nobody has weighed", () => {
        for (const id of BODY_IDS) expect(BODIES[id].facts.radiusKm, id).not.toBeNull();
        for (const id of BODY_IDS) {
            if (["halley", "encke", "hale-bopp"].includes(id)) continue;
            expect(BODIES[id].facts.massKg, id).not.toBeNull();
        }
    });

    it("carries the published masses (NASA fact sheet, JPL GM)", () => {
        expect(BODIES.earth.facts.massKg!.value).toBeCloseTo(5.97e24, -22);
        expect(BODIES.jupiter.facts.massKg!.value).toBeCloseTo(1898e24, -25);
        // Titan from GM 8978.1371 km^3/s^2: 1.3452e23 kg.
        expect(BODIES.titan.facts.massKg!.value / 1.3452e23).toBeCloseTo(1, 3);
        expect(BODIES.sun.facts.radiusKm!.value).toBe(695_700);
    });

    it("has a provenance row per body, naming its orbit source and epoch", () => {
        expect(PROVENANCE.map((r) => r.body).sort()).toEqual([...BODY_IDS].sort());
        for (const row of PROVENANCE) {
            if (row.body === "sun") {
                expect(row.orbitSource).toBeNull();
                continue;
            }
            expect(row.orbitSource, row.body).not.toBeNull();
            expect(SOURCES[row.orbitSource!], row.body).toBeDefined();
            for (const s of row.sources) expect(SOURCES[s], `${row.body}: ${s}`).toBeDefined();
            expect(row.epoch.length, row.body).toBeGreaterThan(0);
        }
        for (const s of Object.values(SOURCES)) expect(s.url).toMatch(/^https:\/\//);
    });
});

describe("buildSolarSystemGraph", () => {
    const graph = buildSolarSystemGraph({ now: NOW });
    const byId = new Map(graph.nodes.map((n) => [n.id, n]));

    it("makes one node per body and no link to a missing node", () => {
        expect(graph.nodes.map((n) => n.id).sort()).toEqual([...BODY_IDS].sort());
        for (const l of graph.links) {
            expect(byId.has(l.source), l.source).toBe(true);
            expect(byId.has(l.target), l.target).toBe(true);
            expect(l.source).not.toBe(l.target);
        }
        const ids = graph.links.map((l) => l.id);
        expect(new Set(ids).size).toBe(ids.length);
    });

    it("draws gravity: every moon orbits its planet, everything else orbits the Sun", () => {
        const orbits = graph.links.filter((l) => l.kind === "orbits");
        expect(orbits).toHaveLength(BODY_IDS.length - 1);
        for (const [moon, parent] of Object.entries(MOONS)) expect(orbits.some((l) => l.source === moon && l.target === parent)).toBe(true);
        for (const id of [...PLANETS, ...DWARFS, ...COMETS]) expect(orbits.some((l) => l.source === id && l.target === "sun")).toBe(true);
    });

    it("draws light only for real shared facts", () => {
        const light = graph.links.filter((l) => l.kind !== "orbits");
        expect(light.length).toBeGreaterThan(0);
        const pair = (a: string, b: string) => light.find((l) => (l.source === a && l.target === b) || (l.source === b && l.target === a));
        expect(pair("io", "callisto")?.kind).toBe("same-family"); // Galilean moons
        expect(pair("uranus", "neptune")?.kind).toBe("same-family"); // ice giants
        expect(pair("pluto", "charon")?.data?.reasons).toContain("mission:New Horizons");
        expect(pair("phobos", "deimos")?.data?.reasons).toContain("discoverer:A. Hall");
        expect(pair("uranus", "titania")?.kind).toBe("same-discoverer"); // William Herschel found both
        expect(pair("earth", "jupiter")).toBeUndefined();
        for (const l of light) expect((l.data?.reasons as string[]).length).toBeGreaterThan(0);
    });

    it("gives every body a look from its data", () => {
        for (const n of graph.nodes) {
            expect(n.cosmos?.skin, n.id).toBeDefined();
            expect(n.size, n.id).toBeGreaterThan(0);
            expect(n.color, n.id).toMatch(/^#[0-9a-f]{6}$/);
        }
        expect(byId.get("earth")!.cosmos!.skin).toMatchObject({ type: "ocean" });
        expect(byId.get("jupiter")!.cosmos!.skin).toMatchObject({ type: "gas" });
        expect(byId.get("moon")!.cosmos!.skin).toMatchObject({ type: "cratered" });
        expect(byId.get("io")!.cosmos!.skin).toMatchObject({ type: "lava" });
    });

    it("rings Jupiter (faint), Saturn, Uranus and Neptune, and nothing else", () => {
        const ringed = graph.nodes.filter((n) => n.cosmos?.rings).map((n) => n.id).sort();
        expect(ringed).toEqual(["jupiter", "neptune", "saturn", "uranus"]);
        const opacity = (id: string) => (byId.get(id)!.cosmos!.rings as { opacity: number }).opacity;
        expect(opacity("jupiter")).toBeLessThan(opacity("saturn"));
    });

    it("gives an atmosphere only where there is one", () => {
        const withAir = graph.nodes.filter((n) => n.cosmos?.atmosphere).map((n) => n.id).sort();
        expect(withAir).toEqual(["earth", "jupiter", "mars", "neptune", "pluto", "saturn", "titan", "uranus", "venus"]);
    });

    it("sizes bodies on the documented compressed scale, preserving order", () => {
        expect(cosmosSize(695_700)).toBeCloseTo(0.5 * 695_700 ** 0.35, 6);
        const r = (id: string) => BODIES[id as "sun"].facts.radiusKm!.value;
        const ids = [...BODY_IDS].sort((a, b) => r(a) - r(b));
        for (let i = 1; i < ids.length; i++) expect(byId.get(ids[i])!.size!).toBeGreaterThanOrEqual(byId.get(ids[i - 1])!.size!);
        expect(byId.get("sun")!.size!).toBeGreaterThan(byId.get("jupiter")!.size!);
    });

    it("flags the comets for the cosmos comet lens", () => {
        for (const id of COMETS) {
            const n = byId.get(id)!;
            expect(n.group).toBe("comet");
            expect(n.data!.comet).toBe(true);
            expect(Number.isFinite(Date.parse(n.data!.tailFrom as string))).toBe(true);
        }
        for (const n of graph.nodes) if (!COMETS.includes(n.id)) expect(n.data!.comet).toBe(false);
        const lenses = solarSystemLenses(NOW);
        expect(lenses.systems).toEqual({ by: { relation: "orbits" } });
        expect(lenses.comets).toEqual([{ field: "tailFrom", within: "100d", now: Date.parse(NOW) }]);
        // A constellation per family, each named for people rather than by its key.
        expect(lenses.constellations.map((c) => c.id).sort()).toEqual([...new Set(graph.nodes.map((n) => n.data!.family).filter(Boolean))].sort());
        expect(lenses.constellations.find((c) => c.id === "gas-giant")).toEqual({ id: "gas-giant", label: "Gas giants", match: { field: "family", value: "gas-giant" } });
    });

    it("lengthens a comet's tail as it nears the Sun", () => {
        // Halley was at perihelion on 1986-02-09 and near aphelion in late 2023.
        const tail = (iso: string) => {
            const n = buildSolarSystemGraph({ now: iso }).nodes.find((x) => x.id === "halley")!;
            return (Date.parse(iso) - Date.parse(n.data!.tailFrom as string)) / 86_400_000;
        };
        expect(tail("1986-02-09T00:00:00Z")).toBeLessThan(15);
        expect(tail("2023-12-09T00:00:00Z")).toBeCloseTo(85, 0);
    });

    it("places bodies from the ephemeris by default, and leaves it to the layout when asked", () => {
        const earth = byId.get("earth")!;
        expect(earth.cosmos!.offset).toHaveLength(3);
        const moon = byId.get("moon")!;
        // A moon's offset is relative to its planet (fancy-graph adds it to the parent's position).
        const d = Math.hypot(...(moon.cosmos!.offset as [number, number, number]));
        expect(d).toBeGreaterThan(earth.size!);
        expect(d).toBeLessThan(Math.hypot(...(earth.cosmos!.offset as [number, number, number])) / 4);
        expect(byId.get("sun")!.cosmos!.offset).toBeUndefined();
        const free = buildSolarSystemGraph({ now: NOW, placement: "layout" });
        for (const n of free.nodes) expect(n.cosmos!.offset).toBeUndefined();
    });

    it("is deterministic and plain JSON", () => {
        const a = buildSolarSystemGraph({ now: NOW });
        const b = buildSolarSystemGraph({ now: Date.parse(NOW) });
        expect(b).toEqual(a);
        expect(JSON.parse(JSON.stringify(a))).toEqual(a);
    });

    it("moves with time: the sky a year apart is a different sky, with the same bodies", () => {
        const later = buildSolarSystemGraph({ now: "2027-11-28T12:00:00Z" });
        expect(later.nodes.map((n) => n.id)).toEqual(graph.nodes.map((n) => n.id));
        const mars = (g: typeof graph) => g.nodes.find((n) => n.id === "mars")!.cosmos!.offset;
        expect(mars(later)).not.toEqual(mars(graph));
    });
});

describe("skyAt", () => {
    it("bundles the graph, the positions, the lenses and the instant for a page to render or scrub", () => {
        const sky = skyAt(NOW);
        expect(sky.now).toBe("2026-11-28T12:00:00.000Z");
        expect(sky.graph.nodes).toHaveLength(BODY_IDS.length);
        expect(sky.positions.earth.distanceFromSunAu).toBeGreaterThan(0.98);
        expect(sky.lenses.systems).toEqual({ by: { relation: "orbits" } });
    });
});
