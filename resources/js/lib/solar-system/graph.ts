/**
 * The solar system as `@particle-academy/fancy-graph` data for the 3D
 * `cosmos` preset (0.4.0).
 *
 * The node, link and lens shapes extend fancy-graph's own `GraphNode`,
 * `GraphLink` and `CosmosLenses` (type-only imports, so this module still
 * loads no three.js), narrowed to the fields this data always sets.
 *
 * - **Placement**: `cosmos.offset` pins each body where the ephemeris puts
 *   it. fancy-graph adds an offset to the PARENT's live position, so a
 *   planet's is relative to the Sun and a moon's to its planet.
 * - **Gravity** is one relation, `orbits`: SOURCE orbits TARGET. Moons orbit
 *   their planet; planets, dwarf planets and comets orbit the Sun.
 * - **Light** is only for facts that are true and sourced: a shared family
 *   (terrestrial, gas giant, ice giant, dwarf planet, Galilean moon,
 *   short-period comet), a shared discoverer, or a shared spacecraft
 *   mission. One link per pair, with every reason in `data.reasons`.
 * - **Looks** come from ./bodies: `cosmos.skin`, `atmosphere`, `rings`,
 *   `color`, and `size` on the compressed scale below.
 * - **Comets** carry `group: "comet"`, `data.comet: true` and a `tailFrom`
 *   time that the cosmos comet lens reads (see `solarSystemLenses`).
 */

import type { GraphCosmosSkinName, GraphLink, GraphNode } from "@particle-academy/fancy-graph";
import type { CosmosLenses } from "@particle-academy/fancy-graph/three";
import { BODIES, type Body, type Family } from "./bodies";
import { MOONS, PLANETS_TABLE_1, SMALL_BODIES } from "./elements";
import { AU_KM, length, type Vec3 } from "./kepler";
import { BODY_IDS, perihelionsAround, positionsAt, type BodyId, type BodyState, type Positions } from "./positions";
import { toEpochMs, toIso, type Instant } from "./time";

type SkinName = GraphCosmosSkinName;

export interface SolarGraphNode extends GraphNode {
    id: string;
    label: string;
    group: string;
    size: number;
    color: string;
    cosmos: {
        skin: { type: SkinName; colors: string[] };
        atmosphere?: { color: string; thickness: number; glow: number };
        rings?: { color: string; inner: number; outer: number; tilt: number; opacity: number };
        offset?: [number, number, number];
    };
    data: Record<string, unknown>;
}

export interface SolarGraphLink extends GraphLink {
    id: string;
    source: string;
    target: string;
    weight: number;
    kind: string;
    data?: Record<string, unknown>;
}

export interface SolarGraph {
    nodes: SolarGraphNode[];
    links: SolarGraphLink[];
}

export interface SolarSystemLenses extends CosmosLenses {
    systems: { by: { relation: string } };
    sort: { by: { field: string }; dir: "asc" | "desc" };
    constellations: { id: Family; label: string; match: { field: "family"; value: Family } }[];
    comets: { field: string; within: string; now: number }[];
}

/**
 * Body radius in world units: `0.5 * radiusKm ^ 0.35`, at least 0.8.
 *
 * Real radii span five orders of magnitude (the Sun 695,700 km, 67P 1.7 km),
 * which no screen shows. A power of 0.35 keeps the ORDER and roughly the
 * feel: the Sun about 55, Jupiter 25, Earth 11, the Moon 7, Phobos 1.2.
 */
export function cosmosSize(radiusKm: number): number {
    return Math.max(0.8, 0.5 * radiusKm ** 0.35);
}

/**
 * Distance from the Sun in world units: `400 * sqrt(au)`. Mercury sits at
 * about 250, Earth 400, Neptune 2,190, Hale-Bopp's aphelion about 7,500.
 * A moon sits at `parentSize * (1.5 + 0.35 * sqrt(distance / parentRadius))`
 * from its planet, so it always clears the planet's sphere. Directions are
 * real; only lengths are compressed.
 */
export const DISTANCE_SCALE = 400;

export interface BuildOptions {
    /** The instant to show. Pass `Date.now()` for the sky as it is. */
    now: Instant;
    /**
     * `"real"` (default): each body is pinned where the ephemeris puts it,
     * through `cosmos.offset`. `"layout"`: no offsets; the cosmos layout
     * arranges the orbits itself.
     */
    placement?: "real" | "layout";
    distanceScale?: number;
    /**
     * Light links for shared families, discoverers and missions. Default
     * true. The solar-system page passes false: in a solar system an arc
     * between two planets reads as a path between them, so families are shown
     * as constellations instead.
     */
    light?: boolean;
}

const round = (v: number) => Math.round(v * 1000) / 1000;
const DAY_MS = 86_400_000;

/** The comet tail window the lens uses, and the share of it a comet beyond 5 au is given. */
const TAIL_WINDOW_DAYS = 100;
const TAIL_FULL_AU = 5;
const TAIL_MAX_AGE = 0.85;

function radiusOf(b: Body): number {
    return b.facts.radiusKm?.value ?? 1;
}

function semiMajorAxisAu(id: BodyId): number {
    if (id === "sun") return 0;
    if (id in MOONS) return MOONS[id as keyof typeof MOONS].a / AU_KM;
    if (id in SMALL_BODIES) return SMALL_BODIES[id as keyof typeof SMALL_BODIES].a;
    return PLANETS_TABLE_1[id as keyof typeof PLANETS_TABLE_1].elements[0];
}

function compressed(v: Vec3, worldLength: number): Vec3 {
    const r = length(v);
    if (r === 0) return { x: 0, y: 0, z: 0 };
    const k = worldLength / r;
    return { x: v.x * k, y: v.y * k, z: v.z * k };
}

/** Where a body the Sun holds is drawn, relative to the Sun: its real direction, `scale * sqrt(au)` long. */
export function sunOffset(heliocentricAu: Vec3, scale: number = DISTANCE_SCALE): Vec3 {
    return compressed(heliocentricAu, scale * Math.sqrt(length(heliocentricAu)));
}

/** Where a moon is drawn, relative to its planet: its real direction, clear of the planet's sphere. */
export function moonOffset(relativeAu: Vec3, parent: BodyId): Vec3 {
    const body = BODIES[parent];
    const parentSize = cosmosSize(radiusOf(body));
    const d = parentSize * (1.5 + 0.35 * Math.sqrt((length(relativeAu) * AU_KM) / radiusOf(body)));
    return compressed(relativeAu, d);
}

function offsets(positions: Positions, scale: number): Map<BodyId, Vec3> {
    const out = new Map<BodyId, Vec3>();
    for (const id of BODY_IDS) {
        const s = positions[id];
        if (s.parent === null) continue;
        // fancy-graph adds a body's offset to its PARENT's live position, so a moon's is relative to its planet.
        out.set(id, s.parent === "sun" ? sunOffset(s.heliocentric, scale) : moonOffset(s.relative, s.parent));
    }
    return out;
}

/**
 * When a comet's tail starts, for the cosmos arrival lens. The lens gives an
 * arrival a tail of `1 - age / window`, so this sets the age from the real
 * distance: a full tail at the Sun, shrinking to 15 percent at 5 au and
 * beyond (roughly where real comets grow a visible coma).
 */
function tailFrom(nowMs: number, state: BodyState): string {
    const share = Math.min(state.distanceFromSunAu / TAIL_FULL_AU, 1) * TAIL_MAX_AGE;
    return new Date(nowMs - share * TAIL_WINDOW_DAYS * DAY_MS).toISOString();
}

function nodeFor(b: Body, state: BodyState, nowMs: number, offset: Vec3 | undefined): SolarGraphNode {
    const isComet = b.kind === "comet";
    const data: Record<string, unknown> = {
        kind: b.kind,
        parent: b.parent,
        family: b.family,
        discoverer: b.facts.discovery.key ?? null,
        missions: b.facts.missions.map((m) => m.name),
        comet: isComet,
        semiMajorAxisAu: semiMajorAxisAu(b.id),
        distanceFromSunAu: Math.round(state.distanceFromSunAu * 1e6) / 1e6,
        distanceFromParentKm: Math.round(state.distanceFromParentKm),
        heliocentricAu: [state.heliocentric.x, state.heliocentric.y, state.heliocentric.z],
        validity: state.validity,
        facts: b.facts,
    };
    if (b.id in SMALL_BODIES) {
        const p = perihelionsAround(b.id as keyof typeof SMALL_BODIES, nowMs);
        data.lastPerihelion = p.last;
        data.nextPerihelion = p.next;
    }
    if (isComet) data.tailFrom = tailFrom(nowMs, state);

    const cosmos: SolarGraphNode["cosmos"] = { skin: { type: b.look.skin.type, colors: [...b.look.skin.colors] } };
    if (b.look.atmosphere) cosmos.atmosphere = { ...b.look.atmosphere };
    if (b.look.rings) cosmos.rings = { ...b.look.rings };
    if (offset) cosmos.offset = [round(offset.x), round(offset.y), round(offset.z)];

    return {
        id: b.id,
        label: b.name,
        group: b.kind,
        size: round(cosmosSize(radiusOf(b))),
        color: b.look.color,
        cosmos,
        data,
    };
}

/** Light: one link per pair of bodies sharing a real fact, reasons in order family, discoverer, mission. */
function lightLinks(): SolarGraphLink[] {
    const groups = new Map<string, BodyId[]>();
    const join = (reason: string, id: BodyId) => {
        const list = groups.get(reason) ?? [];
        if (!list.includes(id)) list.push(id);
        groups.set(reason, list);
    };
    for (const id of BODY_IDS) {
        const b = BODIES[id];
        if (b.family) join(`family:${b.family}`, id);
    }
    for (const id of BODY_IDS) {
        const key = BODIES[id].facts.discovery.key;
        if (key) join(`discoverer:${key}`, id);
    }
    for (const id of BODY_IDS) for (const m of BODIES[id].facts.missions) join(`mission:${m.name}`, id);

    const kindOf = (reason: string) => (reason.startsWith("family:") ? "same-family" : reason.startsWith("discoverer:") ? "same-discoverer" : "same-mission");
    const pairs = new Map<string, SolarGraphLink>();
    for (const [reason, members] of groups) {
        for (let i = 0; i < members.length; i++) {
            for (let j = i + 1; j < members.length; j++) {
                const [a, b] = [members[i], members[j]];
                const key = `${a}~${b}`;
                const existing = pairs.get(key);
                if (existing) {
                    (existing.data!.reasons as string[]).push(reason);
                    continue;
                }
                pairs.set(key, { id: `light:${a}~${b}`, source: a, target: b, weight: 0.5, kind: kindOf(reason), data: { reasons: [reason] } });
            }
        }
    }
    return [...pairs.values()];
}

/** The graph at an instant: every body, gravity and light, looks and placement from data. */
export function buildSolarSystemGraph(options: BuildOptions): SolarGraph {
    const nowMs = toEpochMs(options.now);
    const positions = positionsAt(nowMs);
    const placed = (options.placement ?? "real") === "real" ? offsets(positions, options.distanceScale ?? DISTANCE_SCALE) : null;

    const nodes = BODY_IDS.map((id) => nodeFor(BODIES[id], positions[id], nowMs, placed?.get(id)));
    const gravity: SolarGraphLink[] = BODY_IDS.filter((id) => BODIES[id].parent !== null).map((id) => ({
        id: `orbits:${id}`,
        source: id,
        target: BODIES[id].parent!,
        weight: 1,
        kind: "orbits",
    }));
    return { nodes, links: options.light === false ? gravity : [...gravity, ...lightLinks()] };
}

/** A family's name as the sky labels its constellation. */
export const FAMILY_LABELS: Record<Family, string> = {
    terrestrial: "Terrestrial planets",
    "gas-giant": "Gas giants",
    "ice-giant": "Ice giants",
    "dwarf-planet": "Dwarf planets",
    galilean: "Galilean moons",
    "short-period-comet": "Short-period comets",
    "long-period-comet": "Long-period comets",
};

/**
 * The cosmos lenses this data is built for: systems by the `orbits` relation,
 * inner orbits first, a constellation per family (named in FAMILY_LABELS), and comets as arrivals
 * whose tails follow their distance from the Sun at `now`.
 */
export function solarSystemLenses(now: Instant): SolarSystemLenses {
    return {
        systems: { by: { relation: "orbits" } },
        sort: { by: { field: "semiMajorAxisAu" }, dir: "asc" },
        constellations: (Object.keys(FAMILY_LABELS) as Family[]).map((family) => ({ id: family, label: FAMILY_LABELS[family], match: { field: "family", value: family } })),
        comets: [{ field: "tailFrom", within: `${TAIL_WINDOW_DAYS}d`, now: toEpochMs(now) }],
    };
}

export interface Sky {
    /** The instant shown, ISO UTC. */
    now: string;
    graph: SolarGraph;
    positions: Positions;
    lenses: SolarSystemLenses;
}

/**
 * Everything a page needs to draw the sky at an instant. Call it with
 * `Date.now()` for now, or with any instant to scrub; it is pure, so the
 * same instant always gives the same sky.
 */
export function skyAt(now: Instant, options: Omit<BuildOptions, "now"> = {}): Sky {
    const ms = toEpochMs(now);
    return { now: toIso(ms), graph: buildSolarSystemGraph({ ...options, now: ms }), positions: positionsAt(ms), lenses: solarSystemLenses(ms) };
}
