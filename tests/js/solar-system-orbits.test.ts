import { readFileSync } from "node:fs";
import { resolve } from "node:path";
import { describe, expect, it } from "vitest";
import {
    AU_KM,
    BODY_IDS,
    julianDate,
    moonRelativeKm,
    nextPerihelion,
    planetElementsAt,
    positionFromElements,
    positionsAt,
    solveKepler,
    type Vec3,
} from "../../resources/js/lib/solar-system";

/**
 * The solar-system model's orbital mechanics, checked against values anyone
 * can look up. The ORACLES here are independent of the module's own element
 * tables: almanac dates (perihelion, oppositions, an eclipse) and NASA's fact
 * sheet periods, so a typo in an element shows up as a wrong sky rather than
 * being compared with itself.
 */

const DEG = Math.PI / 180;
const DAY = 86_400_000;

const sub = (a: Vec3, b: Vec3): Vec3 => ({ x: a.x - b.x, y: a.y - b.y, z: a.z - b.z });
const len = (a: Vec3) => Math.hypot(a.x, a.y, a.z);
const dot = (a: Vec3, b: Vec3) => a.x * b.x + a.y * b.y + a.z * b.z;
const lon = (a: Vec3) => ((Math.atan2(a.y, a.x) / DEG) % 360 + 360) % 360;
const angleBetween = (a: Vec3, b: Vec3) => Math.acos(Math.max(-1, Math.min(1, dot(a, b) / (len(a) * len(b))))) / DEG;
const lonDiff = (a: number, b: number) => {
    const d = Math.abs(a - b) % 360;
    return d > 180 ? 360 - d : d;
};

/** The instant in [from, to] where f is smallest, by a scan then golden-section refinement. */
function minimise(f: (t: number) => number, from: number, to: number, step: number): number {
    let best = from;
    for (let t = from; t <= to; t += step) if (f(t) < f(best)) best = t;
    let lo = best - step;
    let hi = best + step;
    for (let i = 0; i < 80; i++) {
        const m1 = lo + (hi - lo) * 0.382;
        const m2 = lo + (hi - lo) * 0.618;
        if (f(m1) < f(m2)) hi = m2;
        else lo = m1;
    }
    return (lo + hi) / 2;
}

describe("solveKepler", () => {
    const cases: number[] = [0, 0.0167, 0.2, 0.5, 0.9, 0.967, 0.99, 0.9995, 0.999999, 1 - 1e-9, 1 - 1e-12];
    const anomalies: number[] = [0, 1e-9, 1e-6, 1e-3, 0.1, 1, 2, 3, Math.PI, -0.5, -3, 7, 100, -1e-6];

    it.each(cases)("converges for e = %s across the whole range of M", (e) => {
        for (const M of anomalies) {
            const E = solveKepler(M, e);
            expect(Number.isFinite(E)).toBe(true);
            // Kepler's equation itself is the check: E - e sin E must give back M.
            expect(Math.abs(E - e * Math.sin(E) - M)).toBeLessThan(1e-12 * Math.max(1, Math.abs(M)));
        }
    });

    it("returns M itself for a circular orbit", () => {
        expect(solveKepler(1.234, 0)).toBe(1.234);
    });

    it("refuses an eccentricity it cannot solve rather than returning a wrong answer", () => {
        expect(() => solveKepler(1, 1)).toThrow(RangeError);
        expect(() => solveKepler(1, -0.1)).toThrow(RangeError);
        expect(() => solveKepler(Number.NaN, 0.5)).toThrow(RangeError);
    });
});

describe("julianDate", () => {
    it("puts J2000.0 at 2451545.0 (2000-01-01 12:00 TT)", () => {
        // 12:00 TT is 11:58:55.816 UTC (TT - UTC was 64.184 s in 2000). The
        // module applies today's 69.184 s at every instant, so in 2000 it is
        // 5 s (5.8e-5 day) off; that bound is what this pins.
        expect(Math.abs(julianDate("2000-01-01T11:58:55.816Z") - 2451545.0)).toBeLessThan(6e-5);
        // And exact for an instant after the last leap second (2017-01-01).
        expect(julianDate("2026-01-01T00:00:00Z")).toBeCloseTo(2461041.5 + 69.184 / 86400, 9);
    });

    it("takes a Date, epoch milliseconds or an ISO string, and agrees", () => {
        const iso = "2026-11-28T00:00:00Z";
        const ms = Date.parse(iso);
        expect(julianDate(new Date(ms))).toBe(julianDate(ms));
        expect(julianDate(iso)).toBe(julianDate(ms));
    });

    it("refuses an instant that is not a time", () => {
        expect(() => julianDate("not a date")).toThrow(RangeError);
        expect(() => julianDate(Number.NaN)).toThrow(RangeError);
    });
});

describe("planets", () => {
    it("puts Earth at perihelion near 0.9833 AU in early January (2025-01-04)", () => {
        const r = (t: number) => len(positionsAt(t).earth.heliocentric);
        const t = minimise(r, Date.parse("2024-12-01T00:00:00Z"), Date.parse("2025-02-01T00:00:00Z"), DAY);
        expect(Math.abs(t - Date.parse("2025-01-04T13:28:00Z"))).toBeLessThan(2 * DAY);
        expect(r(t)).toBeCloseTo(0.98329, 3);
        // And aphelion half a year later, near 1.0167 AU.
        expect(len(positionsAt("2025-07-03T20:00:00Z").earth.heliocentric)).toBeCloseTo(1.01665, 3);
    });

    // NASA NSSDCA Planetary Fact Sheet sidereal periods, days.
    const factSheetPeriods: Record<string, number> = {
        mercury: 88.0,
        venus: 224.7,
        earth: 365.2,
        mars: 687.0,
        jupiter: 4331,
        saturn: 10747,
        uranus: 30589,
        neptune: 59800,
    };

    it.each(Object.entries(factSheetPeriods))("gives %s the fact sheet's orbital period within 1%%", (id, days) => {
        // From the element RATE: 360 degrees over the mean-longitude rate.
        // 1%, not tighter, for Neptune: the fact sheet prints 59,800 days,
        // where the JPL rate gives 60,190. Every other planet is within 0.4%.
        const el = planetElementsAt(id as "earth", 2451545.0);
        expect(Math.abs(el.periodDays - days) / days).toBeLessThan(id === "neptune" ? 0.01 : 0.004);
        // And from the propagated position: after one period it is back where
        // it started. Started in 1810 so Neptune's whole lap stays in Table 1.
        const t0 = Date.parse("1810-01-01T00:00:00Z");
        const a = positionsAt(t0)[id as "earth"].heliocentric;
        const b = positionsAt(t0 + el.periodDays * DAY)[id as "earth"].heliocentric;
        expect(lonDiff(lon(a), lon(b))).toBeLessThan(0.5);
    });

    it.each([
        // Published opposition instants: the planet and Earth share a
        // heliocentric longitude (true in any ecliptic frame, so precession
        // does not enter). 0.35 degrees is Table 1's own error budget for
        // Saturn; a 1-degree slip in any planet's elements fails here.
        ["mars", "2025-01-16T02:38:00Z"],
        ["jupiter", "2023-11-03T05:03:00Z"],
        ["saturn", "2023-08-27T08:28:00Z"],
    ])("puts %s at opposition at %s", (id, iso) => {
        const p = positionsAt(iso);
        expect(lonDiff(lon(p[id as "mars"].heliocentric), lon(p.earth.heliocentric))).toBeLessThan(0.35);
    });

    it.each(Object.keys(factSheetPeriods))("finds %s in the same place from Table 1 and Table 2 (independent fits)", (id) => {
        // A typo in either table's row shows up as disagreement here.
        for (const iso of ["1900-01-01T00:00:00Z", "2000-01-01T12:00:00Z", "2040-06-01T00:00:00Z"]) {
            const jd = julianDate(iso);
            const a = positionFromElements(planetElementsAt(id as "earth", jd, "jpl-table-1"));
            const b = positionFromElements(planetElementsAt(id as "earth", jd, "jpl-table-2"));
            expect(lonDiff(lon(a), lon(b)), `${id} ${iso}`).toBeLessThan(0.3);
            expect(Math.abs(len(a) - len(b)) / len(a), `${id} ${iso}`).toBeLessThan(0.003);
            expect(Math.abs(Math.asin(a.z / len(a)) - Math.asin(b.z / len(b))) / DEG, `${id} ${iso}`).toBeLessThan(0.1);
        }
    });

    it("uses JPL Table 2 (3000 BC to 3000 AD) outside 1800-2050, and says when it is extrapolating", () => {
        expect(positionsAt("2026-11-28T00:00:00Z").jupiter.validity).toBe("jpl-table-1");
        expect(positionsAt("2200-01-01T00:00:00Z").jupiter.validity).toBe("jpl-table-2");
        expect(positionsAt("1500-01-01T00:00:00Z").mars.validity).toBe("jpl-table-2");
        expect(positionsAt("4000-01-01T00:00:00Z").mars.validity).toBe("extrapolated");
        // The two tables agree closely where they overlap.
        const t = julianDate("2000-01-01T12:00:00Z");
        const t1 = planetElementsAt("jupiter", t, "jpl-table-1");
        const t2 = planetElementsAt("jupiter", t, "jpl-table-2");
        expect(Math.abs(t1.a - t2.a)).toBeLessThan(0.001);
    });
});

describe("the Moon and the other satellites", () => {
    // JPL Horizons, planet-centred, J2000 ecliptic. The model is anchored to
    // Horizons at 2000-01-01.5 and 2026-01-01 (Earth's Moon is not); 1980 and
    // 2050 never enter the fit, so they are the independent check. Tolerances
    // are about 1.5 times each moon's measured worst error over the four
    // epochs (in brackets, degrees): a precessing ellipse leaves out the
    // periodic terms, largest for the Moon (evection alone is 1.3 degrees),
    // then Phobos and Europa. Tight on purpose: a loose bound let a 10,000 km
    // corruption of Titan's anchor through.
    const horizons = JSON.parse(readFileSync(resolve(__dirname, "fixtures/solar-system-horizons.json"), "utf8")) as {
        moons: Record<string, Record<string, { jd: number; r: [number, number, number] }>>;
    };
    const tolerance: Record<string, number> = {
        moon: 5, // [3.88]
        phobos: 3, // [2.27]
        deimos: 0.75, // [0.49]
        io: 0.2, // [0.10]
        europa: 2.5, // [1.78]
        ganymede: 0.4, // [0.26]
        callisto: 0.15, // [0.06]
        enceladus: 0.8, // [0.57]
        rhea: 0.15, // [0.08]
        titan: 0.1, // [0.03]
        iapetus: 0.2, // [0.13]
        titania: 0.35, // [0.23]
        oberon: 0.4, // [0.27]
        triton: 0.1, // [0.01]
        charon: 0.1, // [0.00]
    };
    it.each(Object.keys(horizons.moons))("puts %s where JPL Horizons does, 1980 to 2050", (id) => {
        for (const [label, state] of Object.entries(horizons.moons[id])) {
            const model = moonRelativeKm(id as "io", state.jd);
            const truth = { x: state.r[0], y: state.r[1], z: state.r[2] };
            expect(angleBetween(model, truth), `${id} at ${label}`).toBeLessThan(tolerance[id]);
            expect(Math.abs(len(model) / len(truth) - 1), `${id} distance at ${label}`).toBeLessThan(0.03);
        }
    });

    it("keeps the Moon between perigee and apogee", () => {
        for (let d = 0; d < 60; d += 0.5) {
            const p = positionsAt(Date.parse("2026-01-01T00:00:00Z") + d * DAY);
            const km = len(p.moon.relative) * AU_KM;
            expect(km).toBeGreaterThan(356_000);
            expect(km).toBeLessThan(407_000);
        }
    });

    it("lines up Sun, Earth and Moon at the total lunar eclipse of 2000-01-21 04:44 UT", () => {
        const p = positionsAt("2000-01-21T04:44:00Z");
        const sunFromEarth = sub(p.sun.heliocentric, p.earth.heliocentric);
        // Opposite the Sun (a full moon), within the size of the mean-element error.
        expect(angleBetween(p.moon.relative, sunFromEarth)).toBeGreaterThan(172);
        // And close to the ecliptic: an eclipse needs the Moon at a node.
        const latitude = Math.asin(p.moon.relative.z / len(p.moon.relative)) / DEG;
        expect(Math.abs(latitude)).toBeLessThan(1.5);
    });

    it("moves Earth off the Earth-Moon barycentre, opposite the Moon", () => {
        const p = positionsAt("2026-03-01T00:00:00Z");
        const offsetKm = len(sub(p.earth.heliocentric, p.earth.barycentre!)) * AU_KM;
        expect(offsetKm).toBeGreaterThan(4_400);
        expect(offsetKm).toBeLessThan(5_000);
        expect(angleBetween(sub(p.earth.heliocentric, p.earth.barycentre!), p.moon.relative)).toBeGreaterThan(179.9);
    });

    it.each([
        // Io's from its IAU synchronous rotation rate, 360 / 203.4889538: the
        // mean-element table prints 1.762732, which is not its sidereal period.
        ["io", 360 / 203.4889538],
        ["titan", 15.945448],
        ["triton", 5.8792],
        ["charon", 6.387222],
    ])("brings %s back round its planet after its sidereal period (%s days)", (id, period) => {
        const t0 = Date.parse("2026-06-01T00:00:00Z");
        const a = positionsAt(t0)[id as "io"].relative;
        const b = positionsAt(t0 + period * DAY)[id as "io"].relative;
        expect(angleBetween(a, b)).toBeLessThan(1);
        const half = positionsAt(t0 + (period / 2) * DAY)[id as "io"].relative;
        expect(angleBetween(a, half)).toBeGreaterThan(170);
    });

    it.each([
        // IAU WGCCRE 2015 poles. These moons lie within 0.2 degrees of their
        // planet's equator, so each orbit's normal is the pole or its
        // opposite. The IAU puts a planet's north pole on the north side of
        // the invariable plane, and Uranus spins retrograde (W rate -501.16
        // deg/day), so its moons, which go round with its spin, run
        // ANTI-parallel to that pole. Pluto's pole follows the right-hand rule
        // (W rate +56.36), so Charon's orbit runs parallel to it. JPL Horizons
        // agrees on both.
        ["titania", 257.311, -15.175, "anti-parallel"],
        ["oberon", 257.311, -15.175, "anti-parallel"],
        ["charon", 132.993, -6.163, "parallel"],
    ])("orients %s's orbit about its planet's IAU pole", (id, ra, dec, sense) => {
        const t0 = Date.parse("2026-06-01T00:00:00Z");
        const a = positionsAt(t0)[id as "titania"].relative;
        const b = positionsAt(t0 + DAY / 4)[id as "titania"].relative;
        const angle = angleBetween(cross(a, b), equatorialToEcliptic(ra as number, dec as number));
        if (sense === "parallel") expect(angle).toBeLessThan(0.5);
        else expect(angle).toBeGreaterThan(179.5);
    });

    it("keeps Saturn's regular moons in its ring plane, Iapetus tilted out of it, and Triton retrograde", () => {
        // Saturn's pole (IAU WGCCRE 2015): RA 40.589, Dec 83.537, ICRF; to the ecliptic.
        const pole = equatorialToEcliptic(40.589, 83.537);
        const normal = (id: "titan" | "iapetus" | "triton") => {
            const t0 = Date.parse("2026-06-01T00:00:00Z");
            const a = positionsAt(t0)[id].relative;
            const b = positionsAt(t0 + DAY)[id].relative;
            return cross(a, b);
        };
        expect(angleBetween(normal("titan"), pole)).toBeLessThan(1.5);
        expect(angleBetween(normal("iapetus"), pole)).toBeGreaterThan(5);
        const neptunePole = equatorialToEcliptic(299.36 + 0.7 * Math.sin(357.85 * DEG), 43.46 - 0.51 * Math.cos(357.85 * DEG));
        expect(angleBetween(normal("triton"), neptunePole)).toBeGreaterThan(150);
    });
});

describe("comets", () => {
    it("brings Halley to perihelion on 1986-02-09 at 0.575 AU", () => {
        const r = (t: number) => len(positionsAt(t).halley.heliocentric);
        const t = minimise(r, Date.parse("1985-06-01T00:00:00Z"), Date.parse("1986-10-01T00:00:00Z"), DAY);
        expect(Math.abs(t - Date.parse("1986-02-09T11:00:00Z"))).toBeLessThan(DAY);
        expect(r(t)).toBeCloseTo(0.5749, 3);
    });

    it("brings Hale-Bopp to perihelion within 3 days of 1997-04-01", () => {
        // NASA gives 1997-04-01. The model uses JPL's 2022-epoch osculating
        // elements (right for the sky NOW), whose two-body perihelion is JD
        // 2450537.13 = 1997-03-29.6: 2.4 days early, because a 2,400-year
        // orbit osculating 25 years after perihelion is not the 1997 one.
        const r = (t: number) => len(positionsAt(t)["hale-bopp"].heliocentric);
        const t = minimise(r, Date.parse("1997-01-01T00:00:00Z"), Date.parse("1997-07-01T00:00:00Z"), DAY);
        expect(Math.abs(t - Date.parse("1997-04-01T00:00:00Z"))).toBeLessThan(3 * DAY);
        expect(r(t)).toBeCloseTo(0.8905, 3);
    });

    it("keeps each comet's real eccentricity: far out at aphelion, close in at perihelion", () => {
        const halleyAphelion = Date.parse("2023-12-09T00:00:00Z");
        expect(len(positionsAt(halleyAphelion).halley.heliocentric)).toBeGreaterThan(35);
        // Hale-Bopp, three decades past perihelion, is far out and still climbing.
        const hb = len(positionsAt("2026-11-28T00:00:00Z")["hale-bopp"].heliocentric);
        expect(hb).toBeGreaterThan(30);
        expect(hb).toBeLessThan(80);
        expect(len(positionsAt("2027-11-28T00:00:00Z")["hale-bopp"].heliocentric)).toBeGreaterThan(hb);
    });

    it("finds Encke's next perihelion after its 2023-10-22 one, one period on", () => {
        const next = nextPerihelion("encke", "2023-11-01T00:00:00Z");
        expect(next).not.toBeNull();
        const days = (Date.parse(next!) - Date.parse("2023-10-22T13:04:00Z")) / DAY;
        expect(days).toBeGreaterThan(1200);
        expect(days).toBeLessThan(1212);
        // Halley's next perihelion is 2061-07-28. A two-body orbit from the
        // 1968 osculating elements keeps the 1986 period (75.9 yr), and the
        // planets will stretch the real one, so the model lands about half a
        // year late. The page must say so; this pins the size of that error.
        const halley = Date.parse(nextPerihelion("halley", "2026-01-01T00:00:00Z")!);
        expect(Math.abs(halley - Date.parse("2061-07-28T00:00:00Z")) / DAY).toBeLessThan(200);
    });
});

describe("positionsAt", () => {
    it("is deterministic: the same instant is the same sky, whatever form it arrives in", () => {
        const iso = "2026-11-28T09:30:00Z";
        const a = positionsAt(iso);
        const b = positionsAt(Date.parse(iso));
        const c = positionsAt(new Date(iso));
        expect(b).toEqual(a);
        expect(c).toEqual(a);
        expect(JSON.stringify(positionsAt(iso))).toBe(JSON.stringify(a));
    });

    it("covers every body, finitely, at a far past and a far future instant too", () => {
        for (const iso of ["1066-10-14T00:00:00Z", "2026-11-28T00:00:00Z", "2999-01-01T00:00:00Z"]) {
            const p = positionsAt(iso);
            expect(Object.keys(p).sort()).toEqual([...BODY_IDS].sort());
            for (const id of BODY_IDS) {
                const s = p[id];
                for (const v of [s.heliocentric.x, s.heliocentric.y, s.heliocentric.z]) expect(Number.isFinite(v)).toBe(true);
            }
        }
    });

    it("puts the Sun at the origin and every moon near its parent", () => {
        const p = positionsAt("2026-11-28T00:00:00Z");
        expect(len(p.sun.heliocentric)).toBe(0);
        for (const id of BODY_IDS) {
            const s = p[id];
            if (s.parent === null || s.parent === "sun") continue;
            const parent = p[s.parent].heliocentric;
            expect(len(sub(s.heliocentric, parent))).toBeLessThan(0.03);
        }
    });
});

function equatorialToEcliptic(raDeg: number, decDeg: number): Vec3 {
    const eps = 23.43928 * DEG;
    const x = Math.cos(decDeg * DEG) * Math.cos(raDeg * DEG);
    const y = Math.cos(decDeg * DEG) * Math.sin(raDeg * DEG);
    const z = Math.sin(decDeg * DEG);
    return { x, y: Math.cos(eps) * y + Math.sin(eps) * z, z: -Math.sin(eps) * y + Math.cos(eps) * z };
}

function cross(a: Vec3, b: Vec3): Vec3 {
    return { x: a.y * b.z - a.z * b.y, y: a.z * b.x - a.x * b.z, z: a.x * b.y - a.y * b.x };
}
