/**
 * Two-body orbital mechanics, written here rather than taken from a library
 * (third-party code needs approval, and this is a page of maths).
 *
 * Frames: every position is a `Vec3` in the J2000 mean ecliptic and equinox,
 * the frame of JPL's "Approximate Positions of the Planets". Satellite
 * elements referred to another plane (a Laplace plane or a planet's equator)
 * are carried into it through `referencePlaneBasis`.
 */

export interface Vec3 {
    x: number;
    y: number;
    z: number;
}

export const DEG = Math.PI / 180;

/** Obliquity of the ecliptic at J2000, as used by JPL's approximate-positions page: 23.43928 degrees. */
export const OBLIQUITY_J2000_DEG = 23.43928;

/** Kilometres per astronomical unit (IAU 2012 Resolution B2, exact). */
export const AU_KM = 149_597_870.7;

const TWO_PI = 2 * Math.PI;

/** `x` reduced to [-180, 180) degrees. */
export function wrapDegrees180(x: number): number {
    const r = (((x + 180) % 360) + 360) % 360;
    return r - 180;
}

/**
 * Solves Kepler's equation `M = E - e sin E` for the eccentric anomaly E
 * (radians), for any elliptical eccentricity 0 <= e < 1, including e within a
 * hair of 1 where plain Newton iteration can wander.
 *
 * The method is Newton's, safeguarded by a bracket: for M reduced to [0, pi]
 * the root lies in [M, min(pi, M + e)], `f(E) = E - e sin E - M` is
 * non-decreasing there, and any Newton step that leaves the bracket (or fails
 * to shrink it) is replaced by bisection. So it always converges, quadratically
 * once close. The answer keeps M's revolution count and sign.
 */
export function solveKepler(M: number, e: number): number {
    if (!Number.isFinite(M) || !Number.isFinite(e)) throw new RangeError("solveKepler: M and e must be finite numbers");
    if (e < 0 || e >= 1) throw new RangeError(`solveKepler: eccentricity ${e} is not elliptical (0 <= e < 1)`);
    if (e === 0) return M;

    // Reduce to m in [0, pi], remembering the revolution and the mirror.
    const turns = Math.round(M / TWO_PI);
    let m = M - turns * TWO_PI; // [-pi, pi]
    const negative = m < 0;
    if (negative) m = -m;
    if (m === 0) return turns * TWO_PI;

    let lo = m;
    let hi = Math.min(Math.PI, m + e);
    // A starting guess that is good everywhere, high e included (Danby 1987).
    let E = Math.min(hi, Math.max(lo, m + 0.85 * e));
    for (let i = 0; i < 200; i++) {
        const f = E - e * Math.sin(E) - m;
        if (f === 0) break;
        if (f > 0) hi = E;
        else lo = E;
        const fp = 1 - e * Math.cos(E);
        let next = E - f / fp;
        if (!(next > lo && next < hi)) next = (lo + hi) / 2;
        if (Math.abs(next - E) <= 1e-15 * Math.max(1, Math.abs(E)) || hi - lo <= 1e-16) {
            E = next;
            break;
        }
        E = next;
    }
    return turns * TWO_PI + (negative ? -E : E);
}

export interface OrbitalElements {
    /** Semi-major axis, in any length unit; the position comes back in the same unit. */
    a: number;
    e: number;
    /** Inclination, degrees. */
    i: number;
    /** Longitude of the ascending node, degrees. */
    node: number;
    /** Argument of periapsis, degrees. */
    argPeri: number;
    /** Mean anomaly, degrees. */
    M: number;
}

/**
 * Position from classical elements in the elements' own reference frame
 * (x toward the frame's origin of longitude, z along its pole).
 */
export function positionFromElements(el: OrbitalElements): Vec3 {
    const E = solveKepler(el.M * DEG, el.e);
    const xp = el.a * (Math.cos(E) - el.e);
    const yp = el.a * Math.sqrt(1 - el.e * el.e) * Math.sin(E);
    const w = el.argPeri * DEG;
    const O = el.node * DEG;
    const I = el.i * DEG;
    const cw = Math.cos(w);
    const sw = Math.sin(w);
    const cO = Math.cos(O);
    const sO = Math.sin(O);
    const cI = Math.cos(I);
    const sI = Math.sin(I);
    return {
        x: (cw * cO - sw * sO * cI) * xp + (-sw * cO - cw * sO * cI) * yp,
        y: (cw * sO + sw * cO * cI) * xp + (-sw * sO + cw * cO * cI) * yp,
        z: sw * sI * xp + cw * sI * yp,
    };
}

/** A unit vector in ICRF (equatorial J2000) from right ascension and declination, degrees. */
export function unitFromRaDec(raDeg: number, decDeg: number): Vec3 {
    const a = raDeg * DEG;
    const d = decDeg * DEG;
    return { x: Math.cos(d) * Math.cos(a), y: Math.cos(d) * Math.sin(a), z: Math.sin(d) };
}

/** ICRF (equatorial J2000) to the J2000 ecliptic: a rotation about x by the obliquity. */
export function equatorialToEcliptic(v: Vec3): Vec3 {
    const eps = OBLIQUITY_J2000_DEG * DEG;
    const c = Math.cos(eps);
    const s = Math.sin(eps);
    return { x: v.x, y: c * v.y + s * v.z, z: -s * v.y + c * v.z };
}

/**
 * Carries a position given in a satellite reference plane into ICRF. JPL's
 * satellite mean elements give, for each plane, its pole's RA and Dec in ICRF
 * and measure the node "from the node of the reference plane on the ICRF
 * equator", so the plane's x axis is that node, at RA = pole RA + 90 degrees.
 */
export function referencePlaneToEquatorial(v: Vec3, poleRaDeg: number, poleDecDeg: number): Vec3 {
    const p = unitFromRaDec(poleRaDeg, poleDecDeg);
    const a = poleRaDeg * DEG;
    const n: Vec3 = { x: -Math.sin(a), y: Math.cos(a), z: 0 };
    const q: Vec3 = { x: p.y * n.z - p.z * n.y, y: p.z * n.x - p.x * n.z, z: p.x * n.y - p.y * n.x };
    return {
        x: v.x * n.x + v.y * q.x + v.z * p.x,
        y: v.x * n.y + v.y * q.y + v.z * p.y,
        z: v.x * n.z + v.y * q.z + v.z * p.z,
    };
}

/** The inverse of `equatorialToEcliptic`. */
export function eclipticToEquatorial(v: Vec3): Vec3 {
    const eps = OBLIQUITY_J2000_DEG * DEG;
    const c = Math.cos(eps);
    const s = Math.sin(eps);
    return { x: v.x, y: c * v.y - s * v.z, z: s * v.y + c * v.z };
}

/** The inverse of `referencePlaneToEquatorial`: ICRF into a satellite reference plane. */
export function equatorialToReferencePlane(v: Vec3, poleRaDeg: number, poleDecDeg: number): Vec3 {
    const p = unitFromRaDec(poleRaDeg, poleDecDeg);
    const a = poleRaDeg * DEG;
    const n: Vec3 = { x: -Math.sin(a), y: Math.cos(a), z: 0 };
    const q: Vec3 = { x: p.y * n.z - p.z * n.y, y: p.z * n.x - p.x * n.z, z: p.x * n.y - p.y * n.x };
    return { x: dot(v, n), y: dot(v, q), z: dot(v, p) };
}

const dot = (a: Vec3, b: Vec3): number => a.x * b.x + a.y * b.y + a.z * b.z;
const cross = (a: Vec3, b: Vec3): Vec3 => ({ x: a.y * b.z - a.z * b.y, y: a.z * b.x - a.x * b.z, z: a.x * b.y - a.y * b.x });

/**
 * Osculating elements from a state vector (position r, velocity v, in any one
 * frame; mu in matching units), angles in degrees in that frame. For an orbit
 * with no measurable inclination the node is set to 0 and the periapsis is
 * measured from the frame's x axis; with no measurable eccentricity the
 * periapsis is set to the node. Either way node + argPeri + M, the mean
 * longitude, stays exact, and it is what a near-circular orbit is placed by.
 */
export function elementsFromState(r: Vec3, v: Vec3, mu: number): Omit<OrbitalElements, "a"> & { a: number } {
    const rr = length(r);
    const h = cross(r, v);
    const hh = length(h);
    const i = Math.acos(Math.max(-1, Math.min(1, h.z / hh)));
    const nodeVec: Vec3 = { x: -h.y, y: h.x, z: 0 };
    const nn = length(nodeVec);
    const inclined = nn > 1e-9 * hh;
    const node = inclined ? Math.atan2(nodeVec.y, nodeVec.x) : 0;
    const pHat: Vec3 = inclined ? scale(nodeVec, 1 / nn) : { x: 1, y: 0, z: 0 };
    const qHat = scale(cross(h, pHat), 1 / hh);
    const vv = dot(v, v);
    const eVec = scale(add(scale(r, vv - mu / rr), scale(v, -dot(r, v))), 1 / mu);
    const e = length(eVec);
    const argPeri = e > 1e-9 ? Math.atan2(dot(eVec, qHat), dot(eVec, pHat)) : 0;
    const u = Math.atan2(dot(r, qHat), dot(r, pHat));
    const nu = u - argPeri;
    const E = 2 * Math.atan2(Math.sqrt(1 - e) * Math.sin(nu / 2), Math.sqrt(1 + e) * Math.cos(nu / 2));
    const M = E - e * Math.sin(E);
    const a = 1 / (2 / rr - vv / mu);
    return { a, e, i: i / DEG, node: node / DEG, argPeri: argPeri / DEG, M: M / DEG };
}

export const add = (a: Vec3, b: Vec3): Vec3 => ({ x: a.x + b.x, y: a.y + b.y, z: a.z + b.z });
export const scale = (a: Vec3, k: number): Vec3 => ({ x: a.x * k, y: a.y * k, z: a.z * k });
export const length = (a: Vec3): number => Math.hypot(a.x, a.y, a.z);
