/**
 * Each body's orbit path, for drawing: the real ellipse at an instant,
 * compressed exactly as the body's own `cosmos.offset` is (./graph
 * `sunOffset` / `moonOffset`), so a body always sits on its drawn path.
 *
 * - Planets, Ceres, Pluto and the comets: their elements at the instant
 *   (JPL Table 1/2, or SBDB two-body), swept once round in eccentric anomaly,
 *   which puts points close together near perihelion where a comet's ellipse
 *   bends hardest.
 * - Moons: their mean-element orbit at the instant, sampled over one sidereal
 *   period. Their planes precess, so a moon's path is the one it is on now.
 *
 * Points are relative to the parent (the Sun, or the planet), in the same
 * ecliptic-aligned offset space as `cosmos.offset`, flattened x, y, z.
 */

import { BODIES } from "./bodies";
import { MOONS, type MoonId, type PlanetId, type SmallBodyId } from "./elements";
import { AU_KM, DEG, positionFromElements, scale, type OrbitalElements } from "./kepler";
import { BODY_IDS, moonOrbit, moonRelativeKm, planetElementsAt, smallBodyElementsAt, type BodyId } from "./positions";
import { moonOffset, sunOffset, DISTANCE_SCALE } from "./graph";
import { julianDate, type Instant } from "./time";

export interface OrbitPath {
    id: BodyId;
    parent: BodyId;
    /** Flattened x, y, z, relative to the parent, a closed loop (the last point does not repeat the first). */
    points: number[];
}

const SAMPLES_SUN = 256;
const SAMPLES_MOON = 96;

/** A point on an orbit at eccentric anomaly `E` (radians). */
function atEccentricAnomaly(el: OrbitalElements, E: number) {
    const M = (E - el.e * Math.sin(E)) / DEG;
    return positionFromElements({ ...el, M });
}

function heliocentricPath(el: OrbitalElements, distanceScale: number): number[] {
    const out: number[] = [];
    for (let k = 0; k < SAMPLES_SUN; k++) {
        const v = sunOffset(atEccentricAnomaly(el, (k / SAMPLES_SUN) * 2 * Math.PI - Math.PI), distanceScale);
        out.push(v.x, v.y, v.z);
    }
    return out;
}

function moonPath(id: MoonId, jd: number): number[] {
    const period = 360 / moonOrbit(id).lambdaRate;
    const out: number[] = [];
    for (let k = 0; k < SAMPLES_MOON; k++) {
        const rel = scale(moonRelativeKm(id, jd + (k / SAMPLES_MOON) * period), 1 / AU_KM);
        const v = moonOffset(rel, MOONS[id].parent as BodyId);
        out.push(v.x, v.y, v.z);
    }
    return out;
}

/** Every body's orbit path at an instant, the Sun excepted. */
export function orbitPaths(now: Instant, distanceScale: number = DISTANCE_SCALE): OrbitPath[] {
    const jd = julianDate(now);
    const paths: OrbitPath[] = [];
    for (const id of BODY_IDS) {
        const body = BODIES[id];
        if (body.parent === null) continue;
        let points: number[];
        if (id in MOONS) points = moonPath(id as MoonId, jd);
        else if (body.kind === "planet") points = heliocentricPath(planetElementsAt(id as PlanetId, jd), distanceScale);
        else points = heliocentricPath(smallBodyElementsAt(id as SmallBodyId, jd), distanceScale);
        paths.push({ id, parent: body.parent, points: points.map((v) => Math.round(v * 1000) / 1000) });
    }
    return paths;
}
