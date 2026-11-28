/**
 * A real, explorable model of the solar system, for the fancy-graph cosmos
 * showcase. Pure TypeScript: no network, no third-party code, no clock reads.
 *
 *   skyAt(Date.now())            the sky right now, ready for <GraphView3D preset="cosmos">
 *   positionsAt(instant)         every body's heliocentric position, au
 *   buildSolarSystemGraph(...)   nodes + links only
 *   BODIES / PROVENANCE / SOURCES   the facts, and where each one came from
 */

export { ACCESSED, SOURCES, type Source, type SourceId } from "./sources";
export { AU_KM, DEG, OBLIQUITY_J2000_DEG, positionFromElements, solveKepler, type OrbitalElements, type Vec3 } from "./kepler";
export { J2000, TT_MINUS_UTC_SECONDS, centuriesSinceJ2000, julianDate, julianDateToEpochMs, toEpochMs, toIso, type Instant } from "./time";
export { MOONS, PLANETS_TABLE_1, PLANETS_TABLE_2, PLANETS_TABLE_2B, SMALL_BODIES, type MoonId, type PlanetId, type SmallBodyId } from "./elements";
export {
    BODY_IDS,
    moonOrbit,
    moonRelativeKm,
    nextPerihelion,
    perihelionsAround,
    planetElementsAt,
    positionsAt,
    smallBodyElementsAt,
    type BodyId,
    type BodyState,
    type MoonOrbit,
    type Positions,
    type Validity,
} from "./positions";
export { BODIES, G, PROVENANCE, type Body, type BodyFacts, type BodyKind, type BodyLook, type Discovery, type Family, type Mission, type ProvenanceRow, type Sourced } from "./bodies";
export {
    DISTANCE_SCALE,
    FAMILY_LABELS,
    buildSolarSystemGraph,
    cosmosSize,
    skyAt,
    solarSystemLenses,
    type BuildOptions,
    type Sky,
    type SolarGraph,
    type SolarGraphLink,
    type SolarGraphNode,
    type SolarSystemLenses,
} from "./graph";
export { moonOffset, sunOffset } from "./graph";
export { orbitPaths, type OrbitPath } from "./orbits";
