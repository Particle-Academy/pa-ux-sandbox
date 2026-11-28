/**
 * Where every body is at an instant: heliocentric, J2000 ecliptic, in au.
 *
 * Planets: JPL's approximate-positions recipe (Standish): elements at T, then
 * M = L - perihelion (+ Table 2b terms), Kepler's equation, rotate to the
 * ecliptic. Earth is moved off the Earth-Moon barycentre by the Moon.
 * Small bodies: two-body propagation of SBDB osculating elements.
 * Moons: around the parent, in the reference plane JPL's mean-element table
 * states for each (its Laplace plane, the planet's equator, or for Earth's
 * Moon the ecliptic), with the table's semi-major axis and apsidal and nodal
 * precession. Earth's Moon uses the table's elements as they stand. Every
 * other moon is ANCHORED to JPL Horizons, because the table alone does not
 * reproduce JPL's own ephemerides: checked against Horizons, the Saturn and
 * Uranus rows land 5 to 165 degrees from Horizons at the table's own epoch,
 * and the printed periods (four to seven digits) carry Phobos, Io and
 * Ganymede 70 to 180 degrees out of phase by 2026. So the orbit's plane,
 * eccentricity and phase come from a Horizons state at 2000-01-01.5, and the
 * mean motion from a second at 2026-01-01 (whole revolutions counted from the
 * table period). Horizons at 1980 and 2050, which the fit never sees, is what
 * the tests check it against.
 *
 * Expected accuracy (from the sources): planets a few arcminutes in
 * 1800-2050 (Table 1) and up to about a degree for the outer planets across
 * 3000 BC to 3000 AD (Table 2). Comets and Pluto drift from the real orbit
 * the further an instant is from their osculation epoch, because the planets
 * perturb them and a two-body orbit does not. Moons: a precessing ellipse
 * leaves out the periodic terms (the Moon's evection alone is 1.3 degrees),
 * and anchored moons lose phase at an unknown rate outside 1980-2050.
 */

import { HORIZONS_ANCHORS } from "./horizons-anchors";
import {
    GM_EARTH,
    GM_MOON,
    MOON_GM,
    MOONS,
    MOON_EPOCH_JD,
    PARENT_GM,
    PLANETS_TABLE_1,
    PLANETS_TABLE_2,
    PLANETS_TABLE_2B,
    SMALL_BODIES,
    TABLE_1_CENTURIES,
    TABLE_2_CENTURIES,
    planetPole,
    type MoonId,
    type PlanetId,
    type SmallBodyId,
} from "./elements";
import {
    AU_KM,
    add,
    eclipticToEquatorial,
    elementsFromState,
    equatorialToEcliptic,
    equatorialToReferencePlane,
    length,
    positionFromElements,
    referencePlaneToEquatorial,
    scale,
    wrapDegrees180,
    type OrbitalElements,
    type Vec3,
} from "./kepler";
import { DAYS_PER_JULIAN_CENTURY, DAYS_PER_JULIAN_YEAR, centuriesSinceJ2000, julianDate, julianDateToEpochMs, type Instant } from "./time";

export type BodyId = "sun" | PlanetId | SmallBodyId | MoonId;

const PLANET_IDS: readonly PlanetId[] = ["mercury", "venus", "earth", "mars", "jupiter", "saturn", "uranus", "neptune"];
const SMALL_BODY_IDS: readonly SmallBodyId[] = ["ceres", "pluto", "halley", "encke", "67p", "hale-bopp"];
const MOON_IDS = Object.keys(MOONS) as MoonId[];

/** Every body, in a fixed order: the Sun, planets, dwarf planets, comets, moons. */
export const BODY_IDS: readonly BodyId[] = ["sun", ...PLANET_IDS, ...SMALL_BODY_IDS, ...MOON_IDS];

/** Which element set produced a position, so a page can say how far to trust it. */
export type Validity =
    | "origin"
    | "jpl-table-1"
    | "jpl-table-2"
    /** Outside 3000 BC to 3000 AD: Table 2 extrapolated past its stated range. */
    | "extrapolated"
    | "two-body"
    | "mean-elements";

export interface BodyState {
    id: BodyId;
    parent: BodyId | null;
    /** Heliocentric, J2000 ecliptic, au. */
    heliocentric: Vec3;
    /** From the parent (the Sun for planets, dwarf planets and comets), au. Zero for the Sun. */
    relative: Vec3;
    distanceFromSunAu: number;
    distanceFromParentKm: number;
    validity: Validity;
    /** Earth only: the Earth-Moon barycentre that JPL's "EM Bary" elements describe. */
    barycentre?: Vec3;
}

export type Positions = Record<BodyId, BodyState>;

export interface PlanetElements extends OrbitalElements {
    table: "jpl-table-1" | "jpl-table-2";
    /** Sidereal period from the mean-longitude rate, days. */
    periodDays: number;
}

/** A planet's osculating-style elements at a Julian Date (TT), from Table 1 or 2. */
export function planetElementsAt(id: PlanetId, jd: number, table?: "jpl-table-1" | "jpl-table-2"): PlanetElements {
    const T = centuriesSinceJ2000(jd);
    const use = table ?? (T >= TABLE_1_CENTURIES[0] && T <= TABLE_1_CENTURIES[1] ? "jpl-table-1" : "jpl-table-2");
    const row = (use === "jpl-table-1" ? PLANETS_TABLE_1 : PLANETS_TABLE_2)[id];
    const at = (k: number) => row.elements[k] + row.rates[k] * T;
    const [a, e, i, L, peri, node] = [at(0), at(1), at(2), at(3), at(4), at(5)];
    let M = L - peri;
    const extra = use === "jpl-table-2" ? PLANETS_TABLE_2B[id] : undefined;
    if (extra) {
        const fT = (extra.f * T * Math.PI) / 180;
        M += extra.b * T * T + extra.c * Math.cos(fT) + extra.s * Math.sin(fT);
    }
    return {
        a,
        e,
        i,
        node,
        argPeri: peri - node,
        M: wrapDegrees180(M),
        table: use,
        periodDays: 360 / (row.rates[3] / DAYS_PER_JULIAN_CENTURY),
    };
}

function planetValidity(jd: number): Validity {
    const T = centuriesSinceJ2000(jd);
    if (T >= TABLE_1_CENTURIES[0] && T <= TABLE_1_CENTURIES[1]) return "jpl-table-1";
    if (T >= TABLE_2_CENTURIES[0] && T <= TABLE_2_CENTURIES[1]) return "jpl-table-2";
    return "extrapolated";
}

/** A small body's elements at a Julian Date (TT), two-body from its SBDB epoch. */
export function smallBodyElementsAt(id: SmallBodyId, jd: number): OrbitalElements {
    const r = SMALL_BODIES[id];
    return { a: r.a, e: r.e, i: r.i, node: r.node, argPeri: r.argPeri, M: wrapDegrees180(r.M + r.n * (jd - r.epoch)) };
}

/** A moon's orbit as this model propagates it: elements at the epoch, in its reference plane, and their rates (degrees per day). */
export interface MoonOrbit {
    epoch: number;
    a: number;
    e: number;
    i: number;
    node0: number;
    argPeri0: number;
    /** Mean longitude, node + argument of periapsis + mean anomaly. */
    lambda0: number;
    lambdaRate: number;
    apsisRate: number;
    nodeRate: number;
    anchored: boolean;
    /**
     * The reference plane's pole in ICRF (null: the ecliptic). For an orbit
     * that is retrograde about the stated pole (Uranus's moons about the IAU
     * pole, Triton about Neptune's) it is the opposite pole, so the orbit is
     * described as prograde: at i near 180 degrees the node is noise and an
     * ellipse built on it drifts. The plane, and J2's precession (which does
     * not depend on which way the planet spins), are unchanged.
     */
    pole: { ra: number; dec: number } | null;
}

/** The reference plane's pole in ICRF, or null for the ecliptic. Equatorial poles are taken at J2000 so the frame stays fixed. */
function framePole(id: MoonId): { ra: number; dec: number } | null {
    const m = MOONS[id];
    if (m.frame.kind === "ecliptic") return null;
    if (m.frame.kind === "laplace") return { ra: m.frame.poleRa, dec: m.frame.poleDec };
    return planetPole(m.parent as "uranus" | "neptune" | "pluto", 0);
}

const intoFrame = (v: Vec3, pole: { ra: number; dec: number } | null): Vec3 => (pole ? equatorialToReferencePlane(eclipticToEquatorial(v), pole.ra, pole.dec) : v);
const outOfFrame = (v: Vec3, pole: { ra: number; dec: number } | null): Vec3 => (pole ? equatorialToEcliptic(referencePlaneToEquatorial(v, pole.ra, pole.dec)) : v);
const vec = (a: readonly [number, number, number]): Vec3 => ({ x: a[0], y: a[1], z: a[2] });

const orbits = new Map<MoonId, MoonOrbit>();

/**
 * The orbit used for a moon (see the file header). The table's precession
 * periods give the rates: the argument of periapsis advances; the node
 * regresses for a prograde orbit and advances for a retrograde one (the J2
 * precession's sign follows cos i). JPL's period is sidereal, so it is the
 * mean LONGITUDE that advances 360/P a day.
 */
export function moonOrbit(id: MoonId): MoonOrbit {
    const cached = orbits.get(id);
    if (cached) return cached;
    const m = MOONS[id];
    const rates = (iDeg: number) => ({
        apsisRate: m.apsisYears ? 360 / (m.apsisYears * DAYS_PER_JULIAN_YEAR) : 0,
        nodeRate: m.nodeYears ? (-Math.sign(Math.cos((iDeg * Math.PI) / 180)) * 360) / (m.nodeYears * DAYS_PER_JULIAN_YEAR) : 0,
    });
    let orbit: MoonOrbit;
    if (id === "moon") {
        orbit = {
            epoch: MOON_EPOCH_JD,
            a: m.a,
            e: m.e,
            i: m.i,
            node0: m.node,
            argPeri0: m.argPeri,
            lambda0: m.node + m.argPeri + m.M,
            lambdaRate: 360 / m.periodDays,
            ...rates(m.i),
            anchored: false,
            pole: null,
        };
    } else {
        const anchor = HORIZONS_ANCHORS[id];
        const mu = PARENT_GM[m.parent] + MOON_GM[id];
        let pole = framePole(id);
        const at = (s: typeof anchor.a) => elementsFromState(intoFrame(vec(s.r), pole), intoFrame(vec(s.v), pole), mu);
        if (pole && at(anchor.a).i > 90) pole = { ra: (pole.ra + 180) % 360, dec: -pole.dec };
        const a = at(anchor.a);
        const lambdaA = a.node + a.argPeri + a.M;

        // Count whole revolutions a step at a time (5 d, 100 d, 2000 d, then
        // the 2026 anchor), each predicted from the rate the last step
        // measured, so no step is long enough for the count to slip.
        let rate = 360 / m.periodDays;
        let unwrapped = lambdaA;
        let last = anchor.a.jd;
        for (const s of [...anchor.chain, anchor.b]) {
            const el = at(s);
            const raw = el.node + el.argPeri + el.M;
            const predicted = unwrapped + rate * (s.jd - last);
            unwrapped = raw + 360 * Math.round((predicted - raw) / 360);
            last = s.jd;
            rate = (unwrapped - lambdaA) / (s.jd - anchor.a.jd);
        }
        orbit = {
            epoch: anchor.a.jd,
            a: m.a,
            e: a.e,
            i: a.i,
            node0: a.node,
            argPeri0: a.argPeri,
            lambda0: lambdaA,
            lambdaRate: rate,
            ...rates(a.i),
            anchored: true,
            pole,
        };
    }
    orbits.set(id, orbit);
    return orbit;
}

/** A moon's position relative to its planet, J2000 ecliptic, in km. */
export function moonRelativeKm(id: MoonId, jd: number): Vec3 {
    const o = moonOrbit(id);
    const d = jd - o.epoch;
    const node = o.node0 + o.nodeRate * d;
    const argPeri = o.argPeri0 + o.apsisRate * d;
    const lambda = o.lambda0 + o.lambdaRate * d;
    const local = positionFromElements({ a: o.a, e: o.e, i: o.i, node, argPeri, M: wrapDegrees180(lambda - node - argPeri) });
    return outOfFrame(local, o.pole);
}

const ZERO: Vec3 = { x: 0, y: 0, z: 0 };

/** Every body's position at an instant. Pure: the same instant gives the same answer. */
export function positionsAt(t: Instant): Positions {
    const jd = julianDate(t);
    const out = {} as Positions;
    const state = (id: BodyId, parent: BodyId | null, heliocentric: Vec3, relative: Vec3, validity: Validity): BodyState => ({
        id,
        parent,
        heliocentric,
        relative,
        distanceFromSunAu: length(heliocentric),
        distanceFromParentKm: length(relative) * AU_KM,
        validity,
    });

    out.sun = state("sun", null, ZERO, ZERO, "origin");

    const planetValid = planetValidity(jd);
    for (const id of PLANET_IDS) {
        const p = positionFromElements(planetElementsAt(id, jd));
        out[id] = state(id, "sun", p, p, planetValid);
    }
    for (const id of SMALL_BODY_IDS) {
        const p = positionFromElements(smallBodyElementsAt(id, jd));
        out[id] = state(id, "sun", p, p, "two-body");
    }

    // Earth sits off the barycentre, opposite the Moon, by the Moon's share of the mass.
    const barycentre = out.earth.heliocentric;
    const moonFromEarth = scale(moonRelativeKm("moon", jd), 1 / AU_KM);
    const earth = add(barycentre, scale(moonFromEarth, -GM_MOON / (GM_EARTH + GM_MOON)));
    out.earth = { ...state("earth", "sun", earth, earth, planetValid), barycentre };

    for (const id of MOON_IDS) {
        const parent = MOONS[id].parent;
        const rel = id === "moon" ? moonFromEarth : scale(moonRelativeKm(id, jd), 1 / AU_KM);
        out[id] = state(id, parent, add(out[parent].heliocentric, rel), rel, "mean-elements");
    }
    return out;
}

/** Perihelion passages of a small body: the last at or before `t`, and the next after it. ISO strings (UTC). */
export function perihelionsAround(id: SmallBodyId, t: Instant): { last: string; next: string } {
    const r = SMALL_BODIES[id];
    const jd = julianDate(t);
    const k = Math.floor((jd - r.tp) / r.periodDays);
    const last = r.tp + k * r.periodDays;
    const iso = (x: number) => new Date(julianDateToEpochMs(x)).toISOString();
    return { last: iso(last), next: iso(last + r.periodDays) };
}

/** The next perihelion of a small body after `t`, or null for a body that has none here (the Sun, planets, moons). */
export function nextPerihelion(id: BodyId, t: Instant): string | null {
    return id in SMALL_BODIES ? perihelionsAround(id as SmallBodyId, t).next : null;
}
