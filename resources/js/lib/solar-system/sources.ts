/**
 * Every source the solar-system model draws on. Each number in the element
 * tables and on a body's card names one of these ids, and the provenance table
 * (`PROVENANCE` in ./bodies) names one per body for its orbit.
 *
 * All were read on 2026-11-28 (`ACCESSED`). NASA and JPL data are works of
 * the US government or produced under NASA contract and are published for
 * public use; the IAU values are reproduced from NASA NAIF's kernel. No image
 * or other asset is taken from any of them.
 */

export const ACCESSED = "2026-11-28";

export interface Source {
    title: string;
    publisher: string;
    url: string;
    /** What it supplies here, in a few words. */
    supplies: string;
}

export const SOURCES = {
    "jpl-approx-table-1": {
        title: "Approximate Positions of the Planets, Table 1 (E. M. Standish): Keplerian elements and rates, J2000 mean ecliptic and equinox, valid 1800 AD to 2050 AD",
        publisher: "NASA JPL Solar System Dynamics",
        url: "https://ssd.jpl.nasa.gov/planets/approx_pos.html",
        supplies: "planet orbits, 1800 to 2050",
    },
    "jpl-approx-table-2": {
        title: "Approximate Positions of the Planets, Tables 2a and 2b (E. M. Standish): elements, rates and extra mean-anomaly terms, valid 3000 BC to 3000 AD",
        publisher: "NASA JPL Solar System Dynamics",
        url: "https://ssd.jpl.nasa.gov/planets/approx_pos.html",
        supplies: "planet orbits outside 1800 to 2050",
    },
    "jpl-sbdb-ceres": {
        title: "Small-Body Database: 1 Ceres, orbit solution 48 (heliocentric osculating elements, J2000 ecliptic) and physical parameters",
        publisher: "NASA JPL Solar System Dynamics",
        url: "https://ssd-api.jpl.nasa.gov/sbdb.api?sstr=Ceres&phys-par=1&discovery=1&full-prec=1",
        supplies: "Ceres orbit, size, GM, rotation, discovery",
    },
    "jpl-sbdb-pluto": {
        title: "Small-Body Database: 134340 Pluto, orbit solution 1 (heliocentric osculating elements, J2000 ecliptic)",
        publisher: "NASA JPL Solar System Dynamics",
        url: "https://ssd-api.jpl.nasa.gov/sbdb.api?sstr=Pluto&phys-par=1&discovery=1&full-prec=1",
        supplies: "Pluto orbit and discovery (Pluto was removed from the approximate-positions tables)",
    },
    "jpl-sbdb-halley": {
        title: "Small-Body Database: 1P/Halley, orbit solution 75 (heliocentric osculating elements, J2000 ecliptic) and physical parameters",
        publisher: "NASA JPL Solar System Dynamics",
        url: "https://ssd-api.jpl.nasa.gov/sbdb.api?sstr=1P&phys-par=1&discovery=1&full-prec=1",
        supplies: "Halley orbit, nucleus size, discovery record",
    },
    "jpl-sbdb-encke": {
        title: "Small-Body Database: 2P/Encke, orbit solution K273/32 (heliocentric osculating elements, J2000 ecliptic) and physical parameters",
        publisher: "NASA JPL Solar System Dynamics",
        url: "https://ssd-api.jpl.nasa.gov/sbdb.api?sstr=2P&phys-par=1&discovery=1&full-prec=1",
        supplies: "Encke orbit, nucleus size, rotation, discovery",
    },
    "jpl-sbdb-67p": {
        title: "Small-Body Database: 67P/Churyumov-Gerasimenko, orbit solution K284/1 (heliocentric osculating elements, J2000 ecliptic) and physical parameters",
        publisher: "NASA JPL Solar System Dynamics",
        url: "https://ssd-api.jpl.nasa.gov/sbdb.api?sstr=67P&phys-par=1&discovery=1&full-prec=1",
        supplies: "67P orbit, nucleus size, GM, rotation, discovery",
    },
    "jpl-sbdb-hale-bopp": {
        title: "Small-Body Database: C/1995 O1 (Hale-Bopp), orbit solution 226 (heliocentric osculating elements, J2000 ecliptic) and physical parameters",
        publisher: "NASA JPL Solar System Dynamics",
        url: "https://ssd-api.jpl.nasa.gov/sbdb.api?sstr=C/1995%20O1&phys-par=1&discovery=1&full-prec=1",
        supplies: "Hale-Bopp orbit and nucleus size",
    },
    "jpl-sat-elements": {
        title: "Planetary Satellite Mean Elements (epoch 2000-01-01.5 TDB; ephemerides DE405/LE405, MAR099, JUP365, SAT441, URA182, NEP098, PLU060)",
        publisher: "NASA JPL Solar System Dynamics",
        url: "https://ssd.jpl.nasa.gov/sats/elem/",
        supplies: "moon orbits, their reference planes and sidereal periods",
    },
    "jpl-horizons": {
        title: "Horizons system: planet-centred state vectors (J2000 ecliptic, TDB) for each moon at 2000-01-01.5 and 2026-01-01, from the satellite ephemerides mar099, jup365, sat441, ura184, nep098 and plu060",
        publisher: "NASA JPL Solar System Dynamics",
        url: "https://ssd.jpl.nasa.gov/horizons/",
        supplies: "each moon's orbital plane, eccentricity, phase and mean motion (Earth's Moon excepted)",
    },
    "jpl-sat-physical": {
        title: "Planetary Satellite Physical Parameters (GM and mean radius), and Planet and Pluto GM values",
        publisher: "NASA JPL Solar System Dynamics",
        url: "https://ssd.jpl.nasa.gov/sats/phys_par/",
        supplies: "moon masses (from GM) and radii; Earth and Moon GM for the barycentre",
    },
    "jpl-sat-discovery": {
        title: "Planetary Satellite Discovery Circumstances",
        publisher: "NASA JPL Solar System Dynamics",
        url: "https://ssd.jpl.nasa.gov/sats/discovery.html",
        supplies: "moon discovery years and discoverers",
    },
    "iau-wgccre-2015": {
        title: "Report of the IAU Working Group on Cartographic Coordinates and Rotational Elements: 2015 (Archinal et al. 2018, Celest. Mech. 130:22), as the NAIF PCK pck00011.tpc",
        publisher: "NASA NAIF",
        url: "https://naif.jpl.nasa.gov/pub/naif/generic_kernels/pck/pck00011.tpc",
        supplies: "planet pole directions and sidereal rotation rates",
    },
    "nist-codata-g": {
        title: "CODATA recommended value: Newtonian constant of gravitation, G = 6.67430e-11 m^3 kg^-1 s^-2",
        publisher: "NIST",
        url: "https://physics.nist.gov/cgi-bin/cuu/Value?bg",
        supplies: "G, to turn a JPL GM into a mass",
    },
    "nssdc-planet-fact-sheet": {
        title: "Planetary Fact Sheet - Metric (D. R. Williams)",
        publisher: "NASA Goddard NSSDCA",
        url: "https://nssdc.gsfc.nasa.gov/planetary/factsheet/",
        supplies: "planet, Moon and Pluto mass, diameter, rotation, day length, orbital period, obliquity, surface pressure",
    },
    "nssdc-sun-fact-sheet": {
        title: "Sun Fact Sheet (D. R. Williams)",
        publisher: "NASA Goddard NSSDCA",
        url: "https://nssdc.gsfc.nasa.gov/planetary/factsheet/sunfact.html",
        supplies: "Sun mass, radius, sidereal rotation",
    },
    "nasa-voyager-2": {
        title: "Voyager 2 mission page",
        publisher: "NASA Science",
        url: "https://science.nasa.gov/mission/voyager/voyager-2/",
        supplies: "Voyager 2 closest approaches to Jupiter, Saturn, Uranus and Neptune",
    },
    "nasa-new-horizons": {
        title: "New Horizons mission page",
        publisher: "NASA Science",
        url: "https://science.nasa.gov/mission/new-horizons/",
        supplies: "Pluto and Charon flyby, 2015-07-14",
    },
    "nasa-dawn-ceres": {
        title: "Dawn at Ceres",
        publisher: "NASA Science",
        url: "https://science.nasa.gov/mission/dawn/science/ceres/",
        supplies: "Dawn's Ceres arrival, 2015-03-05",
    },
    "nasa-cassini": {
        title: "Cassini mission page",
        publisher: "NASA Science",
        url: "https://science.nasa.gov/mission/cassini/",
        supplies: "first spacecraft to orbit Saturn (2004); Enceladus plumes",
    },
    "nasa-titan-facts": {
        title: "Titan: Facts",
        publisher: "NASA Science",
        url: "https://science.nasa.gov/saturn/moons/titan/facts/",
        supplies: "Titan's nitrogen-methane atmosphere; Huygens descent, 2005",
    },
    "nasa-uranus-facts": {
        title: "Uranus: Facts",
        publisher: "NASA Science",
        url: "https://science.nasa.gov/uranus/facts/",
        supplies: "Uranus discovered by William Herschel, 1781; faint rings",
    },
    "nasa-neptune-facts": {
        title: "Neptune: Facts",
        publisher: "NASA Science",
        url: "https://science.nasa.gov/neptune/facts/",
        supplies: "Neptune found by Galle in 1846 from Le Verrier's prediction; rings",
    },
    "nasa-jupiter-facts": {
        title: "Jupiter: Facts",
        publisher: "NASA Science",
        url: "https://science.nasa.gov/jupiter/facts/",
        supplies: "Jupiter's rings, discovered by Voyager 1 in 1979",
    },
    "nasa-hale-bopp": {
        title: "Comet C/1995 O1 (Hale-Bopp)",
        publisher: "NASA Science",
        url: "https://science.nasa.gov/solar-system/comets/c-1995-o1-hale-bopp/",
        supplies: "Hale-Bopp discovery, 1995-07-23; perihelion 1997-04-01; 18 months naked-eye",
    },
    "esa-giotto": {
        title: "Giotto overview",
        publisher: "ESA",
        url: "https://www.esa.int/Science_Exploration/Space_Science/Giotto_overview",
        supplies: "Giotto at Halley, 1986-03-14, within 596 km of the nucleus",
    },
    "esa-rosetta-faq": {
        title: "Rosetta: Frequently asked questions",
        publisher: "ESA",
        url: "https://www.esa.int/Science_Exploration/Space_Science/Rosetta/Frequently_asked_questions",
        supplies: "Rosetta met 67P on 2014-08-06",
    },
} as const satisfies Record<string, Source>;

export type SourceId = keyof typeof SOURCES;
