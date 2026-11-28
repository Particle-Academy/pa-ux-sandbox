/**
 * Orbital element tables, copied from the cited sources. Do not "tidy" a
 * value: each is the source's own figure, so it can be checked against it.
 *
 * Planets: JPL "Approximate Positions of the Planets" (E. M. Standish),
 * J2000 mean ecliptic and equinox. Table 1 (1800 to 2050) and Tables 2a/2b
 * (3000 BC to 3000 AD). Element rates are per Julian century of TDB.
 *
 * Ceres, Pluto and the comets: JPL Small-Body Database osculating elements,
 * heliocentric, J2000 ecliptic, at each solution's own epoch, propagated as
 * a two-body orbit. Pluto comes from here because it is no longer in the
 * approximate-positions tables.
 *
 * Moons: JPL Planetary Satellite Mean Elements, epoch 2000-01-01.5 TDB,
 * planet-centred, each in the reference frame JPL states for it.
 */

import type { SourceId } from "./sources";

export type PlanetId = "mercury" | "venus" | "earth" | "mars" | "jupiter" | "saturn" | "uranus" | "neptune";

/** a (au), e, I (deg), L mean longitude (deg), long. of perihelion (deg), long. of ascending node (deg). */
export type SixElements = readonly [a: number, e: number, I: number, L: number, peri: number, node: number];

export interface PlanetRow {
    elements: SixElements;
    /** Per Julian century. */
    rates: SixElements;
}

/** Table 2b: M += b T^2 + c cos(f T) + s sin(f T), degrees, Jupiter to Neptune only. */
export interface Table2bTerms {
    b: number;
    c: number;
    s: number;
    f: number;
}

/**
 * Table 1, 1800 AD to 2050 AD. "earth" is JPL's "EM Bary", the Earth-Moon
 * barycentre; ./positions moves Earth off it by the Moon's pull.
 */
export const PLANETS_TABLE_1: Record<PlanetId, PlanetRow> = {
    mercury: {
        elements: [0.38709927, 0.20563593, 7.00497902, 252.2503235, 77.45779628, 48.33076593],
        rates: [0.00000037, 0.00001906, -0.00594749, 149472.67411175, 0.16047689, -0.12534081],
    },
    venus: {
        elements: [0.72333566, 0.00677672, 3.39467605, 181.9790995, 131.60246718, 76.67984255],
        rates: [0.0000039, -0.00004107, -0.0007889, 58517.81538729, 0.00268329, -0.27769418],
    },
    earth: {
        elements: [1.00000261, 0.01671123, -0.00001531, 100.46457166, 102.93768193, 0.0],
        rates: [0.00000562, -0.00004392, -0.01294668, 35999.37244981, 0.32327364, 0.0],
    },
    mars: {
        elements: [1.52371034, 0.0933941, 1.84969142, -4.55343205, -23.94362959, 49.55953891],
        rates: [0.00001847, 0.00007882, -0.00813131, 19140.30268499, 0.44441088, -0.29257343],
    },
    jupiter: {
        elements: [5.202887, 0.04838624, 1.30439695, 34.39644051, 14.72847983, 100.47390909],
        rates: [-0.00011607, -0.00013253, -0.00183714, 3034.74612775, 0.21252668, 0.20469106],
    },
    saturn: {
        elements: [9.53667594, 0.05386179, 2.48599187, 49.95424423, 92.59887831, 113.66242448],
        rates: [-0.0012506, -0.00050991, 0.00193609, 1222.49362201, -0.41897216, -0.28867794],
    },
    uranus: {
        elements: [19.18916464, 0.04725744, 0.77263783, 313.23810451, 170.9542763, 74.01692503],
        rates: [-0.00196176, -0.00004397, -0.00242939, 428.48202785, 0.40805281, 0.04240589],
    },
    neptune: {
        elements: [30.06992276, 0.00859048, 1.77004347, -55.12002969, 44.96476227, 131.78422574],
        rates: [0.00026291, 0.00005105, 0.00035372, 218.45945325, -0.32241464, -0.00508664],
    },
};

/** Table 2a, 3000 BC to 3000 AD. */
export const PLANETS_TABLE_2: Record<PlanetId, PlanetRow> = {
    mercury: {
        elements: [0.38709843, 0.20563661, 7.00559432, 252.25166724, 77.45771895, 48.33961819],
        rates: [0.0, 0.00002123, -0.00590158, 149472.67486623, 0.15940013, -0.12214182],
    },
    venus: {
        elements: [0.72332102, 0.00676399, 3.39777545, 181.9797085, 131.76755713, 76.67261496],
        rates: [-0.00000026, -0.00005107, 0.00043494, 58517.8156026, 0.05679648, -0.27274174],
    },
    earth: {
        elements: [1.00000018, 0.01673163, -0.00054346, 100.46691572, 102.93005885, -5.11260389],
        rates: [-0.00000003, -0.00003661, -0.01337178, 35999.37306329, 0.3179526, -0.24123856],
    },
    mars: {
        elements: [1.52371243, 0.09336511, 1.85181869, -4.56813164, -23.91744784, 49.71320984],
        rates: [0.00000097, 0.00009149, -0.00724757, 19140.29934243, 0.45223625, -0.26852431],
    },
    jupiter: {
        elements: [5.20248019, 0.0485359, 1.29861416, 34.33479152, 14.27495244, 100.29282654],
        rates: [-0.00002864, 0.00018026, -0.00322699, 3034.90371757, 0.18199196, 0.13024619],
    },
    saturn: {
        elements: [9.54149883, 0.05550825, 2.49424102, 50.07571329, 92.86136063, 113.63998702],
        rates: [-0.00003065, -0.00032044, 0.00451969, 1222.11494724, 0.54179478, -0.25015002],
    },
    uranus: {
        elements: [19.18797948, 0.0468574, 0.77298127, 314.20276625, 172.43404441, 73.96250215],
        rates: [-0.00020455, -0.0000155, -0.00180155, 428.49512595, 0.09266985, 0.05739699],
    },
    neptune: {
        elements: [30.06952752, 0.00895439, 1.7700552, 304.22289287, 46.68158724, 131.78635853],
        rates: [0.00006447, 0.00000818, 0.000224, 218.46515314, 0.01009938, -0.00606302],
    },
};

/** Table 2b. */
export const PLANETS_TABLE_2B: Partial<Record<PlanetId, Table2bTerms>> = {
    jupiter: { b: -0.00012452, c: 0.0606406, s: -0.35635438, f: 38.35125 },
    saturn: { b: 0.00025899, c: -0.13434469, s: 0.87320147, f: 38.35125 },
    uranus: { b: 0.00058331, c: -0.97731848, s: 0.17689245, f: 7.67025 },
    neptune: { b: -0.00041348, c: 0.68346318, s: -0.10162547, f: 7.67025 },
};

/**
 * Validity, in Julian centuries from J2000 (the tables' own T). Table 1:
 * 1800 AD to 2050 AD, T from -2.0 to +0.5 (to the end of 2050). Table 2:
 * 3000 BC to 3000 AD, T from -50 to +10.
 */
export const TABLE_1_CENTURIES: readonly [number, number] = [-2.0, 0.51];
export const TABLE_2_CENTURIES: readonly [number, number] = [-50, 10];

export type SmallBodyId = "ceres" | "pluto" | "halley" | "encke" | "67p" | "hale-bopp";

/** SBDB osculating elements. Angles in degrees, a in au, n in deg/day, Julian Dates in TDB. */
export interface SmallBodyRow {
    source: SourceId;
    orbitId: string;
    /** Osculation epoch. */
    epoch: number;
    a: number;
    e: number;
    i: number;
    node: number;
    argPeri: number;
    /** Mean anomaly at `epoch`. */
    M: number;
    /** Mean motion. */
    n: number;
    /** Time of perihelion passage. */
    tp: number;
    /** Sidereal period, days. */
    periodDays: number;
    q: number;
}

export const SMALL_BODIES: Record<SmallBodyId, SmallBodyRow> = {
    ceres: {
        source: "jpl-sbdb-ceres",
        orbitId: "48",
        epoch: 2461200.5,
        a: 2.765552595034094,
        e: 0.07969229514816586,
        i: 10.58802780183462,
        node: 80.24862682043221,
        argPeri: 73.29421453021587,
        M: 274.4193463761342,
        n: 0.21430445064843,
        tp: 2461599.841466614066,
        periodDays: 1679.853119758983,
        q: 2.545159361382861,
    },
    pluto: {
        source: "jpl-sbdb-pluto",
        orbitId: "1",
        epoch: 2457588.5,
        a: 39.58862938517124,
        e: 0.2518378778576892,
        i: 17.14771140999114,
        node: 110.2923840543057,
        argPeri: 113.7090015158565,
        M: 38.68366347318184,
        n: 0.003956838955553025,
        tp: 2447812.09415995609,
        periodDays: 90981.71647718345,
        q: 29.61871297351516,
    },
    halley: {
        source: "jpl-sbdb-halley",
        orbitId: "75",
        epoch: 2439875.5,
        a: 17.92863504856923,
        e: 0.9679359956953211,
        i: 162.1905300439129,
        node: 59.09894720612437,
        argPeri: 112.2414314637764,
        M: 274.3823371366792,
        n: 0.01298324443268444,
        tp: 2446469.973616146677,
        periodDays: 27728.04608790421,
        q: 0.5748638313743413,
    },
    encke: {
        source: "jpl-sbdb-encke",
        orbitId: "K273/32",
        epoch: 2460676.5,
        a: 2.218262545825663,
        e: 0.8470390274144163,
        i: 11.34132270086944,
        node: 334.0134132510543,
        argPeri: 187.2815335757859,
        M: 130.2041032820363,
        n: 0.2983215688230302,
        tp: 2460240.044453739194,
        periodDays: 1206.751497789148,
        q: 0.3393075964596664,
    },
    "67p": {
        source: "jpl-sbdb-67p",
        orbitId: "K284/1",
        epoch: 2457305.5,
        a: 3.462249490129549,
        e: 0.6409081308996354,
        i: 7.040294937543767,
        node: 50.13557377155012,
        argPeri: 12.79824970228189,
        M: 8.859927425218402,
        n: 0.1529912291873851,
        tp: 2457247.588657812098,
        periodDays: 2353.076067903661,
        q: 1.243265640702404,
    },
    "hale-bopp": {
        source: "jpl-sbdb-hale-bopp",
        orbitId: "226",
        epoch: 2459837.5,
        a: 177.4333839117583,
        e: 0.9949810027633206,
        i: 89.28759424740302,
        node: 282.7334213961641,
        argPeri: 130.4146670659176,
        M: 3.878386339423241,
        n: 0.0004170144183266921,
        tp: 2450537.134907143944,
        periodDays: 863279.5034870314,
        q: 0.890537663547794,
    },
};

export type MoonId =
    | "moon"
    | "phobos"
    | "deimos"
    | "io"
    | "europa"
    | "ganymede"
    | "callisto"
    | "titan"
    | "enceladus"
    | "rhea"
    | "iapetus"
    | "titania"
    | "oberon"
    | "triton"
    | "charon";

export type MoonParent = "earth" | "mars" | "jupiter" | "saturn" | "uranus" | "neptune" | "pluto";

/**
 * A satellite's reference frame, as JPL states it. `laplace` carries the
 * Laplace-plane pole JPL lists beside the elements; `equatorial` uses the
 * parent's IAU pole (`PLANET_POLES`).
 */
export type MoonFrame = { kind: "ecliptic" } | { kind: "laplace"; poleRa: number; poleDec: number } | { kind: "equatorial" };

/** JPL satellite mean elements at 2000-01-01.5 TDB: a in km, angles in degrees, P in days, apsis and node periods in Julian years. */
export interface MoonRow {
    parent: MoonParent;
    ephemeris: string;
    frame: MoonFrame;
    a: number;
    e: number;
    argPeri: number;
    M: number;
    i: number;
    node: number;
    periodDays: number;
    /** Argument-of-periapsis precession period; null where JPL gives none. */
    apsisYears: number | null;
    /** Node precession period; null where JPL gives none. */
    nodeYears: number | null;
}

export const MOON_EPOCH_JD = 2451545.0;

export const MOONS: Record<MoonId, MoonRow> = {
    moon: { parent: "earth", ephemeris: "DE405/LE405", frame: { kind: "ecliptic" }, a: 384400, e: 0.0554, argPeri: 318.15, M: 135.27, i: 5.16, node: 125.08, periodDays: 27.322, apsisYears: 5.997, nodeYears: 18.6 },
    phobos: { parent: "mars", ephemeris: "MAR099", frame: { kind: "laplace", poleRa: 317.7, poleDec: 52.9 }, a: 9375, e: 0.015, argPeri: 216.3, M: 189.7, i: 1.1, node: 169.2, periodDays: 0.3187, apsisYears: 1.1, nodeYears: 2.3 },
    deimos: { parent: "mars", ephemeris: "MAR099", frame: { kind: "laplace", poleRa: 316.6, poleDec: 53.5 }, a: 23457, e: 0.0, argPeri: 0.0, M: 205.0, i: 1.8, node: 54.3, periodDays: 1.2625, apsisYears: null, nodeYears: 56.2 },
    io: { parent: "jupiter", ephemeris: "JUP365", frame: { kind: "laplace", poleRa: 268.1, poleDec: 64.5 }, a: 421800, e: 0.004, argPeri: 49.1, M: 330.9, i: 0.0, node: 0.0, periodDays: 1.762732, apsisYears: 1.333, nodeYears: null },
    europa: { parent: "jupiter", ephemeris: "JUP365", frame: { kind: "laplace", poleRa: 268.1, poleDec: 64.5 }, a: 671100, e: 0.009, argPeri: 45.0, M: 345.4, i: 0.5, node: 184.0, periodDays: 3.525463, apsisYears: 1.394, nodeYears: 30.202 },
    ganymede: { parent: "jupiter", ephemeris: "JUP365", frame: { kind: "laplace", poleRa: 268.2, poleDec: 64.6 }, a: 1070400, e: 0.001, argPeri: 198.3, M: 324.8, i: 0.2, node: 58.5, periodDays: 7.155588, apsisYears: 68.301, nodeYears: 137.812 },
    callisto: { parent: "jupiter", ephemeris: "JUP365", frame: { kind: "laplace", poleRa: 268.7, poleDec: 64.8 }, a: 1882700, e: 0.007, argPeri: 43.8, M: 87.4, i: 0.3, node: 309.1, periodDays: 16.69044, apsisYears: 277.921, nodeYears: 577.264 },
    enceladus: { parent: "saturn", ephemeris: "SAT441", frame: { kind: "laplace", poleRa: 40.6, poleDec: 83.5 }, a: 238400, e: 0.005, argPeri: 119.5, M: 57.0, i: 0.0, node: 0.0, periodDays: 1.370218, apsisYears: 2.916, nodeYears: null },
    rhea: { parent: "saturn", ephemeris: "SAT441", frame: { kind: "laplace", poleRa: 40.6, poleDec: 83.5 }, a: 527200, e: 0.001, argPeri: 44.3, M: 31.5, i: 0.3, node: 133.7, periodDays: 4.517503, apsisYears: 33.939, nodeYears: 35.775 },
    titan: { parent: "saturn", ephemeris: "SAT441", frame: { kind: "laplace", poleRa: 36.4, poleDec: 84.0 }, a: 1221900, e: 0.029, argPeri: 78.3, M: 11.7, i: 0.3, node: 78.6, periodDays: 15.945448, apsisYears: 346.68, nodeYears: 687.37 },
    iapetus: { parent: "saturn", ephemeris: "SAT441", frame: { kind: "laplace", poleRa: 288.7, poleDec: 78.9 }, a: 3561700, e: 0.028, argPeri: 254.5, M: 74.8, i: 7.6, node: 86.5, periodDays: 79.331002, apsisYears: 1662.9, nodeYears: 3130.302 },
    titania: { parent: "uranus", ephemeris: "URA182", frame: { kind: "equatorial" }, a: 436298, e: 0.002, argPeri: 184.0, M: 68.1, i: 0.1, node: 29.5, periodDays: 8.705869, apsisYears: 579.928, nodeYears: 1644.649 },
    oberon: { parent: "uranus", ephemeris: "URA182", frame: { kind: "equatorial" }, a: 583511, e: 0.002, argPeri: 132.2, M: 143.6, i: 0.1, node: 76.8, periodDays: 13.463237, apsisYears: 158.604, nodeYears: 192.798 },
    // Triton departs from its table row in two places, both from IAU WGCCRE
    // 2015 (Neptune's pole): its plane precesses about the Neptune-Triton
    // invariable pole, the fixed centre of Neptune's precessing pole (RA
    // 299.36, Dec 43.46), and its node goes round with the IAU angle N, at
    // 52.316 degrees a century (688.13 years). The row's equatorial frame and
    // 299.4-year node period miss JPL Horizons by 4 to 6 degrees over
    // 1980-2050; these agree with it to 0.01 degrees.
    triton: { parent: "neptune", ephemeris: "NEP098", frame: { kind: "laplace", poleRa: 299.36, poleDec: 43.46 }, a: 354800, e: 0.0, argPeri: 0.0, M: 63.0, i: 157.3, node: 177.7, periodDays: 5.8792, apsisYears: 675.2, nodeYears: 36000 / 52.316 },
    charon: { parent: "pluto", ephemeris: "PLU060", frame: { kind: "equatorial" }, a: 19600, e: 0.0, argPeri: 0.0, M: 304.1, i: 0.0, node: 0.0, periodDays: 6.387222, apsisYears: null, nodeYears: null },
};

/**
 * IAU WGCCRE 2015 north poles (ICRF), for the satellites JPL refers to their
 * planet's equator. Neptune's carries its periodic term, N = 357.85 + 52.316 T.
 */
export function planetPole(parent: "uranus" | "neptune" | "pluto", T: number): { ra: number; dec: number } {
    if (parent === "uranus") return { ra: 257.311, dec: -15.175 };
    if (parent === "pluto") return { ra: 132.993, dec: -6.163 };
    const N = (357.85 + 52.316 * T) * (Math.PI / 180);
    return { ra: 299.36 + 0.7 * Math.sin(N), dec: 43.46 - 0.51 * Math.cos(N) };
}

/** GM, km^3/s^2, from JPL satellite physical parameters (DE440): Earth 398600.436, Moon 4902.800. */
export const GM_EARTH = 398600.436;
export const GM_MOON = 4902.8;

/** Planet (and Pluto) GM, km^3/s^2: JPL "Planet and Pluto GM Values" (source `jpl-sat-physical`). */
export const PARENT_GM: Record<MoonParent, number> = {
    earth: GM_EARTH,
    mars: 42828.37362,
    jupiter: 126686531.9,
    saturn: 37931206.23,
    uranus: 5793951.3,
    neptune: 6835099.97,
    pluto: 869.3,
};

/** Satellite GM, km^3/s^2: JPL Planetary Satellite Physical Parameters (source `jpl-sat-physical`). */
export const MOON_GM: Record<MoonId, number> = {
    moon: GM_MOON,
    phobos: 0.0007087,
    deimos: 0.0000962,
    io: 5959.91547,
    europa: 3202.7121,
    ganymede: 9887.83275,
    callisto: 7179.2834,
    enceladus: 7.21037,
    rhea: 153.94175,
    titan: 8978.1371,
    iapetus: 120.51511,
    titania: 226.9,
    oberon: 205.3,
    triton: 1428.49546,
    charon: 106.1,
};
