/**
 * The bodies: what each one is, its card of facts, and how it looks.
 *
 * Every number on a card is a `Sourced` value naming a source in ./sources.
 * Where a value is DERIVED (a mass from a JPL GM, a rotation period from an
 * IAU rotation rate, a radius from a diameter) the note says how, so it can be
 * redone from the source by hand. A fact no cited source gives is `null`
 * rather than filled in from memory.
 *
 * Looks (skin colours, atmosphere thickness and glow, ring extents) are
 * ARTISTIC approximations chosen to read well in the cosmos view. They follow
 * the real body (which ones have rings or air, roughly what colour) but are
 * not measurements and carry no source.
 */

import { MOON_GM, MOONS, SMALL_BODIES, type MoonId } from "./elements";
import { moonOrbit, type BodyId } from "./positions";
import type { SourceId } from "./sources";

export interface Sourced {
    value: number;
    source: SourceId;
    /** How the value was derived from the source, when it is not copied straight. */
    note?: string;
}

export interface Mission {
    name: string;
    /** ISO date, a year, or null when the source gives none. */
    date: string | null;
    what: string;
    source: SourceId;
}

export interface Discovery {
    /** Who, as the source names them; null for bodies known since prehistory. */
    by: string | null;
    /** ISO date or year, as precise as the source. */
    date: string | null;
    source: SourceId | null;
    /** A key shared by bodies with the same discoverer, for light links. */
    key?: string;
    note?: string;
}

export interface BodyFacts {
    massKg: Sourced | null;
    /** Mean or equatorial radius, as the source gives it. */
    radiusKm: Sourced | null;
    /** Sidereal orbital period, days (around the parent). */
    orbitalPeriodDays: Sourced | null;
    /** Sidereal rotation period, hours (magnitude). */
    rotationHours: Sourced | null;
    /** Mean solar day, hours (NASA fact sheet; planets, the Moon and Pluto). */
    dayHours: Sourced | null;
    retrogradeRotation?: boolean;
    discovery: Discovery;
    missions: Mission[];
    summary: string;
    summarySources: SourceId[];
}

export type BodyKind = "star" | "planet" | "dwarf-planet" | "moon" | "comet";
export type Family = "terrestrial" | "gas-giant" | "ice-giant" | "dwarf-planet" | "galilean" | "short-period-comet" | "long-period-comet";

export type SkinType = "rocky" | "gas" | "ice" | "cratered" | "lava" | "ocean";

export interface BodyLook {
    color: string;
    skin: { type: SkinType; colors: [string, string] };
    atmosphere?: { color: string; thickness: number; glow: number };
    /** Ring extents are multiples of the planet's radius; `tilt` is the planet's obliquity, radians. */
    rings?: { color: string; inner: number; outer: number; tilt: number; opacity: number };
}

export interface Body {
    id: BodyId;
    name: string;
    kind: BodyKind;
    parent: BodyId | null;
    family: Family | null;
    facts: BodyFacts;
    look: BodyLook;
    /** The source that says the atmosphere is real, when the body has one. */
    atmosphereSource?: SourceId;
    ringsSource?: SourceId;
}

/** CODATA 2018 G, m^3 kg^-1 s^-2 (NIST). */
export const G = 6.6743e-11;

const FS: SourceId = "nssdc-planet-fact-sheet";
const ksat: SourceId = "jpl-sat-physical";
const RAD = Math.PI / 180;

const fs = (value: number, note?: string): Sourced => (note ? { value, source: FS, note } : { value, source: FS });
/** Mass from a GM in km^3/s^2: GM * 1e9 / G. */
const fromGm = (gm: number, source: SourceId = ksat): Sourced => ({ value: (gm * 1e9) / G, source, note: `GM ${gm} km^3/s^2 divided by G (CODATA 2018)` });
/** Sidereal rotation in hours from an IAU prime-meridian rate W in degrees per day: 24 * 360 / |W|. */
const iauRotation = (degPerDay: number): Sourced => ({ value: (24 * 360) / Math.abs(degPerDay), source: "iau-wgccre-2015", note: `24 h x 360 / ${Math.abs(degPerDay)} deg/day` });
const fsRadius = (diameterKm: number): Sourced => fs(diameterKm / 2, `half the fact sheet's ${diameterKm} km diameter`);
/**
 * A moon's sidereal period. Earth's Moon: the mean-element table. Every other
 * moon: 360 degrees over the mean-longitude rate fitted to JPL Horizons, because
 * the table's printed periods for several (Io 1.762732 d, Europa 3.525463 d,
 * Triton 5.8792 d) are not their sidereal periods (1.769138, 3.551181, 5.876854).
 */
const moonPeriod = (id: MoonId): Sourced =>
    id === "moon"
        ? { value: MOONS[id].periodDays, source: "jpl-sat-elements" }
        : { value: Math.round((360 / moonOrbit(id).lambdaRate) * 1e6) / 1e6, source: "jpl-horizons", note: "360 degrees over the mean-longitude rate between the 2000 and 2026 Horizons states" };
const prehistoric: Discovery = { by: null, date: null, source: null, note: "Visible to the naked eye and known since prehistory; there is no discovery record." };
const satDisc = (by: string, year: string): Discovery => ({ by, date: year, source: "jpl-sat-discovery", key: by });

const look = (color: string, type: SkinType, colors: [string, string], extra: Partial<BodyLook> = {}): BodyLook => ({ color, skin: { type, colors }, ...extra });

const smallPeriod = (id: keyof typeof SMALL_BODIES): Sourced => ({ value: SMALL_BODIES[id].periodDays, source: SMALL_BODIES[id].source });

export const BODIES: Record<BodyId, Body> = {
    sun: {
        id: "sun",
        name: "Sun",
        kind: "star",
        parent: null,
        family: null,
        facts: {
            massKg: { value: 1_988_400e24, source: "nssdc-sun-fact-sheet" },
            radiusKm: { value: 695_700, source: "nssdc-sun-fact-sheet", note: "volumetric mean radius" },
            orbitalPeriodDays: null,
            rotationHours: { value: 609.12, source: "nssdc-sun-fact-sheet", note: "adopted period at 16 degrees latitude; the Sun's rotation varies with latitude" },
            dayHours: null,
            discovery: prehistoric,
            missions: [],
            summary: "The star at the centre, holding 1,988,400 x 10^24 kg. It does not rotate as a solid body: the adopted 609.12-hour period is the rate at 16 degrees latitude.",
            summarySources: ["nssdc-sun-fact-sheet"],
        },
        look: look("#ffcc4d", "lava", ["#fff3c4", "#ffb03b"]),
    },
    mercury: {
        id: "mercury",
        name: "Mercury",
        kind: "planet",
        parent: "sun",
        family: "terrestrial",
        facts: {
            massKg: fs(0.33e24),
            radiusKm: fsRadius(4879),
            orbitalPeriodDays: fs(88.0),
            rotationHours: iauRotation(6.1385108),
            dayHours: fs(4222.6),
            discovery: prehistoric,
            missions: [],
            summary: "The innermost planet. Its solar day, 4222.6 hours, is longer than its 88-day year.",
            summarySources: [FS],
        },
        look: look("#9c9a97", "cratered", ["#9c9a97", "#5f5d5a"]),
    },
    venus: {
        id: "venus",
        name: "Venus",
        kind: "planet",
        parent: "sun",
        family: "terrestrial",
        facts: {
            massKg: fs(4.87e24),
            radiusKm: fsRadius(12104),
            orbitalPeriodDays: fs(224.7),
            rotationHours: iauRotation(-1.4813688),
            dayHours: fs(2802.0),
            retrogradeRotation: true,
            discovery: prehistoric,
            missions: [],
            summary: "Venus spins backwards (a rotation period of -5832.5 hours on the fact sheet) under an atmosphere with 92 bars of pressure at the surface and a mean temperature of 464 C.",
            summarySources: [FS],
        },
        look: look("#e8d7a9", "gas", ["#e8d7a9", "#c9a96a"], { atmosphere: { color: "#f3e2b3", thickness: 0.25, glow: 1.0 } }),
        atmosphereSource: FS,
    },
    earth: {
        id: "earth",
        name: "Earth",
        kind: "planet",
        parent: "sun",
        family: "terrestrial",
        facts: {
            massKg: fs(5.97e24),
            radiusKm: fsRadius(12756),
            orbitalPeriodDays: fs(365.2),
            rotationHours: iauRotation(360.9856235),
            dayHours: fs(24.0),
            discovery: prehistoric,
            missions: [],
            summary: "Home, with a surface pressure of 1 bar and a mean temperature of 15 C. Its perihelion distance is 147.1 million km and its aphelion 152.1 million km.",
            summarySources: [FS],
        },
        look: look("#3a7bd5", "ocean", ["#2f6fb5", "#3f8f4a"], { atmosphere: { color: "#7fb7ff", thickness: 0.12, glow: 0.8 } }),
        atmosphereSource: FS,
    },
    mars: {
        id: "mars",
        name: "Mars",
        kind: "planet",
        parent: "sun",
        family: "terrestrial",
        facts: {
            massKg: fs(0.642e24),
            radiusKm: fsRadius(6792),
            orbitalPeriodDays: fs(687.0),
            rotationHours: { value: (24 * 360) / 350.891982443297, source: "iau-wgccre-2015", note: "24 h x 360 / 350.891982443297 deg/day" },
            dayHours: fs(24.7),
            discovery: prehistoric,
            missions: [],
            summary: "Mean temperature -65 C under a thin atmosphere, 0.01 bar at the surface, and a day of 24.7 hours. Its two small moons were both found by Asaph Hall in 1877.",
            summarySources: [FS, "jpl-sat-discovery"],
        },
        look: look("#c1440e", "rocky", ["#c1440e", "#8a3a1a"], { atmosphere: { color: "#e0a27a", thickness: 0.05, glow: 0.3 } }),
        atmosphereSource: FS,
    },
    jupiter: {
        id: "jupiter",
        name: "Jupiter",
        kind: "planet",
        parent: "sun",
        family: "gas-giant",
        facts: {
            massKg: fs(1898e24),
            radiusKm: fsRadius(142984),
            orbitalPeriodDays: fs(4331),
            rotationHours: iauRotation(870.536),
            dayHours: fs(9.9),
            discovery: prehistoric,
            missions: [{ name: "Voyager 2", date: "1979-07-09", what: "closest encounter", source: "nasa-voyager-2" }],
            summary: "The largest planet, 1898 x 10^24 kg. Its faint rings of dark dust were discovered by Voyager 1 in 1979.",
            summarySources: [FS, "nasa-jupiter-facts"],
        },
        look: look("#d8b48a", "gas", ["#d8b48a", "#a86f43"], {
            atmosphere: { color: "#e9cfa6", thickness: 0.06, glow: 0.5 },
            rings: { color: "#8c7a66", inner: 1.4, outer: 1.8, tilt: 3.1 * RAD, opacity: 0.12 },
        }),
        atmosphereSource: FS,
        ringsSource: "nasa-jupiter-facts",
    },
    saturn: {
        id: "saturn",
        name: "Saturn",
        kind: "planet",
        parent: "sun",
        family: "gas-giant",
        facts: {
            massKg: fs(568e24),
            radiusKm: fsRadius(120536),
            orbitalPeriodDays: fs(10747),
            rotationHours: iauRotation(810.7939024),
            dayHours: fs(10.7),
            discovery: prehistoric,
            missions: [
                { name: "Voyager 2", date: "1981-08-26", what: "closest encounter", source: "nasa-voyager-2" },
                { name: "Cassini", date: "2004", what: "first spacecraft to orbit Saturn", source: "nasa-cassini" },
            ],
            summary: "The least dense planet, 687 kg/m^3. Cassini became the first spacecraft to orbit it, in 2004.",
            summarySources: [FS, "nasa-cassini"],
        },
        look: look("#e3cf98", "gas", ["#e3cf98", "#b99a5f"], {
            atmosphere: { color: "#f0e1b5", thickness: 0.06, glow: 0.5 },
            rings: { color: "#d9c79e", inner: 1.24, outer: 2.27, tilt: 26.7 * RAD, opacity: 0.85 },
        }),
        atmosphereSource: FS,
        ringsSource: FS,
    },
    uranus: {
        id: "uranus",
        name: "Uranus",
        kind: "planet",
        parent: "sun",
        family: "ice-giant",
        facts: {
            massKg: fs(86.8e24),
            radiusKm: fsRadius(51118),
            orbitalPeriodDays: fs(30589),
            rotationHours: iauRotation(-501.1600928),
            dayHours: fs(17.2),
            retrogradeRotation: true,
            discovery: { by: "William Herschel", date: "1781", source: "nasa-uranus-facts", key: "W. Herschel" },
            missions: [{ name: "Voyager 2", date: "1986-01-24", what: "closest approach; the only spacecraft to visit", source: "nasa-voyager-2" }],
            summary: "Tipped on its side, with an obliquity of 97.8 degrees. William Herschel discovered it in 1781, and Voyager 2 is the only spacecraft to have visited.",
            summarySources: [FS, "nasa-uranus-facts", "nasa-voyager-2"],
        },
        look: look("#9fdbe0", "gas", ["#a6e1e5", "#7cc4cc"], {
            atmosphere: { color: "#bdf1f4", thickness: 0.08, glow: 0.6 },
            rings: { color: "#5f6b70", inner: 1.6, outer: 2.0, tilt: 97.8 * RAD, opacity: 0.3 },
        }),
        atmosphereSource: FS,
        ringsSource: "nasa-uranus-facts",
    },
    neptune: {
        id: "neptune",
        name: "Neptune",
        kind: "planet",
        parent: "sun",
        family: "ice-giant",
        facts: {
            massKg: fs(102e24),
            radiusKm: fsRadius(49528),
            orbitalPeriodDays: fs(59800, "the fact sheet's figure; the JPL mean-longitude rate gives 60,190 days"),
            rotationHours: iauRotation(541.1397757),
            dayHours: fs(16.1),
            discovery: { by: "Johann Gottfried Galle, from Urbain Le Verrier's predicted position", date: "1846", source: "nasa-neptune-facts" },
            missions: [{ name: "Voyager 2", date: "1989-08-25", what: "flyby; the only spacecraft to visit", source: "nasa-voyager-2" }],
            summary: "Found in 1846 where Le Verrier's mathematics said a planet must be, from the pull it had on Uranus. It has at least five main rings.",
            summarySources: ["nasa-neptune-facts"],
        },
        look: look("#3f6fd8", "gas", ["#3f6fd8", "#2a4ea8"], {
            atmosphere: { color: "#6f95f0", thickness: 0.08, glow: 0.7 },
            rings: { color: "#4b5566", inner: 1.7, outer: 2.6, tilt: 28.3 * RAD, opacity: 0.18 },
        }),
        atmosphereSource: FS,
        ringsSource: "nasa-neptune-facts",
    },
    ceres: {
        id: "ceres",
        name: "Ceres",
        kind: "dwarf-planet",
        parent: "sun",
        family: "dwarf-planet",
        facts: {
            massKg: fromGm(62.6284, "jpl-sbdb-ceres"),
            radiusKm: { value: 939.4 / 2, source: "jpl-sbdb-ceres", note: "half the 939.4 km diameter" },
            orbitalPeriodDays: smallPeriod("ceres"),
            rotationHours: { value: 9.07417, source: "jpl-sbdb-ceres" },
            dayHours: null,
            discovery: { by: "G. Piazzi, at Palermo", date: "1801-01-01", source: "jpl-sbdb-ceres" },
            missions: [{ name: "Dawn", date: "2015-03-05", what: "arrival", source: "nasa-dawn-ceres" }],
            summary: "A dwarf planet 939.4 km across, found by Piazzi on the first night of 1801. NASA's Dawn arrived on 2015-03-05.",
            summarySources: ["jpl-sbdb-ceres", "nasa-dawn-ceres"],
        },
        look: look("#77736d", "cratered", ["#77736d", "#4e4b47"]),
    },
    pluto: {
        id: "pluto",
        name: "Pluto",
        kind: "dwarf-planet",
        parent: "sun",
        family: "dwarf-planet",
        facts: {
            massKg: fs(0.013e24),
            radiusKm: fsRadius(2376),
            orbitalPeriodDays: fs(90560),
            rotationHours: iauRotation(56.3625225),
            dayHours: fs(153.3),
            retrogradeRotation: true,
            discovery: { by: "C. W. Tombaugh, at Flagstaff", date: "1930-01-23", source: "jpl-sbdb-pluto" },
            missions: [{ name: "New Horizons", date: "2015-07-14", what: "flyby, about 7,800 km above the surface", source: "nasa-new-horizons" }],
            summary: "Found by Clyde Tombaugh on 1930-01-23. New Horizons flew about 7,800 km above it on 2015-07-14; its thin atmosphere presses 0.00001 bar at the surface.",
            summarySources: ["jpl-sbdb-pluto", "nasa-new-horizons", FS],
        },
        look: look("#d9b99b", "ice", ["#d9b99b", "#8c5f45"], { atmosphere: { color: "#b9c8e8", thickness: 0.03, glow: 0.3 } }),
        atmosphereSource: FS,
    },
    halley: {
        id: "halley",
        name: "1P/Halley",
        kind: "comet",
        parent: "sun",
        family: "short-period-comet",
        facts: {
            massKg: null,
            radiusKm: { value: 11.0 / 2, source: "jpl-sbdb-halley", note: "half the 11.0 km diameter (Lamy et al. 2004)" },
            orbitalPeriodDays: smallPeriod("halley"),
            rotationHours: null,
            dayHours: null,
            discovery: { by: "J. G. Palitzsch", date: "1758-12-25", source: "jpl-sbdb-halley", note: "the discovery record JPL's Small-Body Database holds" },
            missions: [{ name: "Giotto", date: "1986-03-14", what: "passed within 596 km of the nucleus", source: "esa-giotto" }],
            summary: "A retrograde comet (inclination 162.2 degrees) that returns about every 75.9 years. ESA's Giotto passed within 596 km of its nucleus on 1986-03-14.",
            summarySources: ["jpl-sbdb-halley", "esa-giotto"],
        },
        look: look("#4a433d", "ice", ["#3b3632", "#5a534d"]),
    },
    encke: {
        id: "encke",
        name: "2P/Encke",
        kind: "comet",
        parent: "sun",
        family: "short-period-comet",
        facts: {
            massKg: null,
            radiusKm: { value: 4.8 / 2, source: "jpl-sbdb-encke", note: "half the 4.8 km diameter (Lamy et al. 2004)" },
            orbitalPeriodDays: smallPeriod("encke"),
            rotationHours: { value: 11.083, source: "jpl-sbdb-encke" },
            dayHours: null,
            discovery: { by: "P. F. A. Mechain", date: "1786-01-17", source: "jpl-sbdb-encke" },
            missions: [],
            summary: "The comet with the shortest period of the four, 1206.8 days, swinging in to 0.339 au from the Sun.",
            summarySources: ["jpl-sbdb-encke"],
        },
        look: look("#4a433d", "ice", ["#3b3632", "#5a534d"]),
    },
    "67p": {
        id: "67p",
        name: "67P/Churyumov-Gerasimenko",
        kind: "comet",
        parent: "sun",
        family: "short-period-comet",
        facts: {
            massKg: fromGm(662.2e-9, "jpl-sbdb-67p"),
            radiusKm: { value: 3.4 / 2, source: "jpl-sbdb-67p", note: "half the 3.4 km diameter (Sierks et al. 2015)" },
            orbitalPeriodDays: smallPeriod("67p"),
            rotationHours: { value: 12.76129, source: "jpl-sbdb-67p" },
            dayHours: null,
            discovery: { by: "K. I. Churyumov, at Alma-Ata Observatory", date: "1969-10-22", source: "jpl-sbdb-67p" },
            missions: [{ name: "Rosetta", date: "2014-08-06", what: "arrival", source: "esa-rosetta-faq" }],
            summary: "ESA's Rosetta met it on 2014-08-06. Its density is only 0.533 g/cm^3, lower than that of water.",
            summarySources: ["esa-rosetta-faq", "jpl-sbdb-67p"],
        },
        look: look("#4a433d", "ice", ["#3b3632", "#5a534d"]),
    },
    "hale-bopp": {
        id: "hale-bopp",
        name: "C/1995 O1 (Hale-Bopp)",
        kind: "comet",
        parent: "sun",
        family: "long-period-comet",
        facts: {
            massKg: null,
            radiusKm: { value: 60 / 2, source: "jpl-sbdb-hale-bopp", note: "half the 60 km diameter (Fernandez 2002)" },
            orbitalPeriodDays: smallPeriod("hale-bopp"),
            rotationHours: null,
            dayHours: null,
            discovery: { by: "Alan Hale and Thomas Bopp, independently", date: "1995-07-23", source: "nasa-hale-bopp" },
            missions: [],
            summary: "Visible to the naked eye for 18 months in 1996 and 1997, it reached perihelion on 1997-04-01. Its orbit, as JPL's 2022 elements describe it, takes about 2,360 years.",
            summarySources: ["nasa-hale-bopp", "jpl-sbdb-hale-bopp"],
        },
        look: look("#4a433d", "ice", ["#3b3632", "#5a534d"]),
    },
    moon: {
        id: "moon",
        name: "Moon",
        kind: "moon",
        parent: "earth",
        family: null,
        facts: {
            massKg: fromGm(MOON_GM.moon),
            radiusKm: { value: 1737.4, source: ksat },
            orbitalPeriodDays: moonPeriod("moon"),
            rotationHours: iauRotation(13.17635815),
            dayHours: fs(708.7),
            discovery: prehistoric,
            missions: [],
            summary: "Earth's only moon, 384,400 km away on average. It turns once per orbit, so the same face always points at Earth.",
            summarySources: ["jpl-sat-elements", "iau-wgccre-2015"],
        },
        look: look("#bdbab3", "cratered", ["#bdbab3", "#77746e"]),
    },
    phobos: {
        id: "phobos",
        name: "Phobos",
        kind: "moon",
        parent: "mars",
        family: null,
        facts: {
            massKg: fromGm(MOON_GM.phobos),
            radiusKm: { value: 11.08, source: ksat },
            orbitalPeriodDays: moonPeriod("phobos"),
            rotationHours: { value: (24 * 360) / 1128.84475928, source: "iau-wgccre-2015", note: "24 h x 360 / 1128.84475928 deg/day" },
            dayHours: null,
            discovery: satDisc("A. Hall", "1877"),
            missions: [],
            summary: "Mars's larger moon circles it in 0.319 days, faster than Mars turns, only 9,375 km from the planet's centre.",
            summarySources: ["jpl-sat-elements", "jpl-horizons"],
        },
        look: look("#6e655c", "cratered", ["#6e655c", "#463f39"]),
    },
    deimos: {
        id: "deimos",
        name: "Deimos",
        kind: "moon",
        parent: "mars",
        family: null,
        facts: {
            massKg: fromGm(MOON_GM.deimos),
            radiusKm: { value: 6.2, source: ksat },
            orbitalPeriodDays: moonPeriod("deimos"),
            rotationHours: iauRotation(285.16188899),
            dayHours: null,
            discovery: satDisc("A. Hall", "1877"),
            missions: [],
            summary: "The smaller and outer of Mars's two moons, 6.2 km in mean radius, found by Asaph Hall in 1877 along with Phobos.",
            summarySources: [ksat, "jpl-sat-discovery"],
        },
        look: look("#8a8077", "cratered", ["#8a8077", "#5b534b"]),
    },
    io: {
        id: "io",
        name: "Io",
        kind: "moon",
        parent: "jupiter",
        family: "galilean",
        facts: {
            massKg: fromGm(MOON_GM.io),
            radiusKm: { value: 1821.49, source: ksat },
            orbitalPeriodDays: moonPeriod("io"),
            rotationHours: iauRotation(203.4889538),
            dayHours: null,
            discovery: satDisc("Galileo", "1610"),
            missions: [],
            summary: "The innermost of the four moons Galileo found in 1610, circling Jupiter every 1.77 days, 421,800 km out.",
            summarySources: ["jpl-sat-discovery", "jpl-sat-elements", "jpl-horizons"],
        },
        look: look("#e8d44d", "lava", ["#e8d44d", "#b8642a"]),
    },
    europa: {
        id: "europa",
        name: "Europa",
        kind: "moon",
        parent: "jupiter",
        family: "galilean",
        facts: {
            massKg: fromGm(MOON_GM.europa),
            radiusKm: { value: 1560.8, source: ksat },
            orbitalPeriodDays: moonPeriod("europa"),
            rotationHours: iauRotation(101.3747235),
            dayHours: null,
            discovery: satDisc("Galileo", "1610"),
            missions: [],
            summary: "The smallest Galilean moon, 1560.8 km in radius, taking 3.55 days to orbit Jupiter.",
            summarySources: [ksat, "jpl-horizons"],
        },
        look: look("#d9cbb0", "ice", ["#d9cbb0", "#a1785a"]),
    },
    ganymede: {
        id: "ganymede",
        name: "Ganymede",
        kind: "moon",
        parent: "jupiter",
        family: "galilean",
        facts: {
            massKg: fromGm(MOON_GM.ganymede),
            radiusKm: { value: 2631.2, source: ksat },
            orbitalPeriodDays: moonPeriod("ganymede"),
            rotationHours: iauRotation(50.3176081),
            dayHours: null,
            discovery: satDisc("Galileo", "1610"),
            missions: [],
            summary: "The largest moon here, 2631.2 km in radius: wider than Mercury's 2439.5 km.",
            summarySources: [ksat, FS],
        },
        look: look("#a59a8c", "cratered", ["#a59a8c", "#6b6158"]),
    },
    callisto: {
        id: "callisto",
        name: "Callisto",
        kind: "moon",
        parent: "jupiter",
        family: "galilean",
        facts: {
            massKg: fromGm(MOON_GM.callisto),
            radiusKm: { value: 2410.3, source: ksat },
            orbitalPeriodDays: moonPeriod("callisto"),
            rotationHours: iauRotation(21.5710715),
            dayHours: null,
            discovery: satDisc("Galileo", "1610"),
            missions: [],
            summary: "The outermost Galilean moon, 1,882,700 km from Jupiter, with an orbit of 16.69 days.",
            summarySources: ["jpl-sat-elements", "jpl-horizons"],
        },
        look: look("#6d635a", "cratered", ["#6d635a", "#3f3934"]),
    },
    titan: {
        id: "titan",
        name: "Titan",
        kind: "moon",
        parent: "saturn",
        family: null,
        facts: {
            massKg: fromGm(MOON_GM.titan),
            radiusKm: { value: 2574.76, source: ksat },
            orbitalPeriodDays: moonPeriod("titan"),
            rotationHours: iauRotation(22.5769768),
            dayHours: null,
            discovery: satDisc("C. Huygens", "1655"),
            missions: [{ name: "Huygens", date: "2005", what: "descent to the surface", source: "nasa-titan-facts" }],
            summary: "Its atmosphere is about 95 percent nitrogen and 5 percent methane, with a surface pressure about 60 percent greater than Earth's. ESA's Huygens probe descended to its surface in 2005.",
            summarySources: ["nasa-titan-facts"],
        },
        look: look("#d79b3c", "gas", ["#d79b3c", "#a8702c"], { atmosphere: { color: "#e0a645", thickness: 0.3, glow: 1.2 } }),
        atmosphereSource: "nasa-titan-facts",
    },
    enceladus: {
        id: "enceladus",
        name: "Enceladus",
        kind: "moon",
        parent: "saturn",
        family: null,
        facts: {
            massKg: fromGm(MOON_GM.enceladus),
            radiusKm: { value: 252.1, source: ksat },
            orbitalPeriodDays: moonPeriod("enceladus"),
            rotationHours: iauRotation(262.7318996),
            dayHours: null,
            discovery: satDisc("W. Herschel", "1789"),
            missions: [{ name: "Cassini", date: null, what: "saw plumes of water ice and vapour from a liquid ocean", source: "nasa-cassini" }],
            summary: "A small icy moon, 252.1 km in radius, whose jets blast water ice and vapour into space from a liquid water ocean.",
            summarySources: [ksat, "nasa-cassini"],
        },
        look: look("#f2f6f9", "ice", ["#f7f9fb", "#cfd8df"]),
    },
    rhea: {
        id: "rhea",
        name: "Rhea",
        kind: "moon",
        parent: "saturn",
        family: null,
        facts: {
            massKg: fromGm(MOON_GM.rhea),
            radiusKm: { value: 763.5, source: ksat },
            orbitalPeriodDays: moonPeriod("rhea"),
            rotationHours: iauRotation(79.6900478),
            dayHours: null,
            discovery: satDisc("G.D. Cassini", "1672"),
            missions: [],
            summary: "763.5 km in radius, found by Giovanni Domenico Cassini in 1672.",
            summarySources: [ksat, "jpl-sat-discovery"],
        },
        look: look("#cfc9bf", "cratered", ["#cfc9bf", "#8f887d"]),
    },
    iapetus: {
        id: "iapetus",
        name: "Iapetus",
        kind: "moon",
        parent: "saturn",
        family: null,
        facts: {
            massKg: fromGm(MOON_GM.iapetus),
            radiusKm: { value: 734.3, source: ksat },
            orbitalPeriodDays: moonPeriod("iapetus"),
            rotationHours: iauRotation(4.5379572),
            dayHours: null,
            discovery: satDisc("G.D. Cassini", "1671"),
            missions: [],
            summary: "Far out at 3,561,700 km, on an orbit tilted 7.6 degrees to its Laplace plane, which itself lies 14.8 degrees from Saturn's equator.",
            summarySources: ["jpl-sat-elements"],
        },
        look: look("#bdb6aa", "cratered", ["#e5e1d8", "#3a2e25"]),
    },
    titania: {
        id: "titania",
        name: "Titania",
        kind: "moon",
        parent: "uranus",
        family: null,
        facts: {
            massKg: fromGm(MOON_GM.titania),
            radiusKm: { value: 788.9, source: ksat },
            orbitalPeriodDays: moonPeriod("titania"),
            rotationHours: iauRotation(-41.3514316),
            dayHours: null,
            discovery: satDisc("W. Herschel", "1787"),
            missions: [],
            summary: "788.9 km in radius, found by William Herschel in 1787, six years after he found Uranus.",
            summarySources: [ksat, "jpl-sat-discovery", "nasa-uranus-facts"],
        },
        look: look("#b7aca2", "cratered", ["#b7aca2", "#7b7068"]),
    },
    oberon: {
        id: "oberon",
        name: "Oberon",
        kind: "moon",
        parent: "uranus",
        family: null,
        facts: {
            massKg: fromGm(MOON_GM.oberon),
            radiusKm: { value: 761.4, source: ksat },
            orbitalPeriodDays: moonPeriod("oberon"),
            rotationHours: iauRotation(-26.7394932),
            dayHours: null,
            discovery: satDisc("W. Herschel", "1787"),
            missions: [],
            summary: "583,511 km from Uranus, found by Herschel in 1787 alongside Titania.",
            summarySources: ["jpl-sat-elements", "jpl-sat-discovery"],
        },
        look: look("#a3958b", "cratered", ["#a3958b", "#6a5d55"]),
    },
    triton: {
        id: "triton",
        name: "Triton",
        kind: "moon",
        parent: "neptune",
        family: null,
        facts: {
            massKg: fromGm(MOON_GM.triton),
            radiusKm: { value: 1352.6, source: ksat },
            orbitalPeriodDays: moonPeriod("triton"),
            rotationHours: iauRotation(-61.2572637),
            dayHours: null,
            discovery: satDisc("W. Lassell", "1846"),
            missions: [],
            summary: "Triton orbits backwards, inclined 157.3 degrees to Neptune's equator. William Lassell found it in 1846, the year Neptune itself was found.",
            summarySources: ["jpl-sat-elements", "jpl-sat-discovery"],
        },
        look: look("#e2cdc5", "ice", ["#e9d6cf", "#b9a39b"]),
    },
    charon: {
        id: "charon",
        name: "Charon",
        kind: "moon",
        parent: "pluto",
        family: null,
        facts: {
            massKg: fromGm(MOON_GM.charon),
            radiusKm: { value: 606.0, source: ksat },
            orbitalPeriodDays: moonPeriod("charon"),
            rotationHours: iauRotation(56.3625225),
            dayHours: null,
            discovery: satDisc("J.W. Christy", "1978"),
            missions: [{ name: "New Horizons", date: "2015-07-14", what: "flyby, at about 28,800 km", source: "nasa-new-horizons" }],
            summary: "More than half Pluto's radius (606.0 km against 1188 km), it orbits in 6.387 days, the same as Pluto's own spin.",
            summarySources: [ksat, FS, "jpl-sat-elements", "iau-wgccre-2015"],
        },
        look: look("#a9a39d", "ice", ["#a9a39d", "#6f655f"]),
    },
};

export interface ProvenanceRow {
    body: BodyId;
    /** null for the Sun, the origin. */
    orbitSource: SourceId | null;
    /** The orbit's epoch as the source states it. */
    epoch: string;
    frame: string;
    method: string;
    /** Every source behind the card, the orbit's included. */
    sources: SourceId[];
}

const PLANET_EPOCH = "J2000.0 (JD 2451545.0 TDB), rates per Julian century";
const ECLIPTIC = "J2000 mean ecliptic and equinox, heliocentric";

function moonFrame(id: MoonId): string {
    const f = MOONS[id].frame;
    if (f.kind === "ecliptic") return "ecliptic, planet-centred";
    if (f.kind === "laplace") return `local Laplace plane (pole RA ${f.poleRa}, Dec ${f.poleDec}, ICRF), planet-centred`;
    return "the planet's equator (IAU WGCCRE 2015 pole), planet-centred";
}

function rowFor(b: Body): ProvenanceRow {
    const cited = new Set<SourceId>();
    const f = b.facts;
    for (const s of [f.massKg, f.radiusKm, f.orbitalPeriodDays, f.rotationHours, f.dayHours]) if (s) cited.add(s.source);
    if (f.discovery.source) cited.add(f.discovery.source);
    for (const m of f.missions) cited.add(m.source);
    for (const s of f.summarySources) cited.add(s);
    if (b.atmosphereSource) cited.add(b.atmosphereSource);
    if (b.ringsSource) cited.add(b.ringsSource);
    if (f.massKg?.note?.includes("CODATA")) cited.add("nist-codata-g");

    let orbit: Pick<ProvenanceRow, "orbitSource" | "epoch" | "frame" | "method">;
    if (b.kind === "star") {
        orbit = { orbitSource: null, epoch: "", frame: "origin", method: "fixed at the origin (heliocentric frame)" };
    } else if (b.kind === "moon") {
        const m = MOONS[b.id as MoonId];
        if (b.id === "moon") {
            orbit = {
                orbitSource: "jpl-sat-elements",
                epoch: `2000-01-01.5 TDB (JD 2451545.0), ephemeris ${m.ephemeris}`,
                frame: moonFrame(b.id as MoonId),
                method: "mean elements with apsidal and nodal precession, Kepler's equation",
            };
            cited.add(ksat);
        } else {
            orbit = {
                orbitSource: "jpl-horizons",
                epoch: `plane, eccentricity and phase at 2000-01-01.5 TDB; mean motion to 2026-01-01 TDB (Horizons, ephemeris ${m.ephemeris}); a and precession periods from the mean-element table at 2000-01-01.5`,
                frame: moonFrame(b.id as MoonId),
                method: "precessing ellipse anchored to JPL Horizons state vectors, Kepler's equation",
            };
            cited.add("jpl-sat-elements");
            cited.add(ksat);
        }
        if (m.frame.kind === "equatorial" || b.id === "triton") cited.add("iau-wgccre-2015");
    } else if (b.id in SMALL_BODIES) {
        const s = SMALL_BODIES[b.id as keyof typeof SMALL_BODIES];
        orbit = { orbitSource: s.source, epoch: `JD ${s.epoch} TDB (orbit solution ${s.orbitId})`, frame: ECLIPTIC, method: "two-body propagation of osculating elements, Kepler's equation" };
    } else {
        orbit = {
            orbitSource: "jpl-approx-table-1",
            epoch: PLANET_EPOCH,
            frame: ECLIPTIC,
            method: "JPL approximate-positions recipe: Table 1 for 1800-2050, Tables 2a/2b outside it; Kepler's equation",
        };
        cited.add("jpl-approx-table-2");
        if (b.id === "earth") cited.add(ksat);
    }
    if (orbit.orbitSource) cited.add(orbit.orbitSource);
    return { body: b.id, ...orbit, sources: [...cited].sort() };
}

/** One row per body: where its orbit comes from, at what epoch and in what frame, and every source on its card. */
export const PROVENANCE: ProvenanceRow[] = Object.values(BODIES).map(rowFor);
