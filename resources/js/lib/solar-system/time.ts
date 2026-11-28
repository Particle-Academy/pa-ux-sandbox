/**
 * Time for the solar-system model.
 *
 * Every function takes an `Instant` (a `Date`, epoch milliseconds, or an ISO
 * string) so a page can pass `Date.now()` for the sky as it is, or any other
 * instant to scrub. Nothing here reads the clock itself: the same instant is
 * always the same sky.
 */

export type Instant = Date | number | string;

/** Julian Date of the Unix epoch, 1970-01-01T00:00:00Z. */
const JD_UNIX_EPOCH = 2440587.5;
const MS_PER_DAY = 86_400_000;

/** Julian Date of J2000.0 (2000-01-01 12:00 TT). */
export const J2000 = 2451545.0;
export const DAYS_PER_JULIAN_CENTURY = 36525;
export const DAYS_PER_JULIAN_YEAR = 365.25;

/**
 * TT minus UTC, in seconds: 32.184 s plus the 37 leap seconds in force since
 * 2017-01-01 (IERS Bulletin C). Applied at every instant. Before 1972 the real
 * offset (Delta T) differs by up to minutes in the 20th century and hours in
 * antiquity; that moves the planets by far less than the mean elements' own
 * error, and the Moon (about 0.55 degrees an hour) by at most a few degrees
 * for dates centuries back. TDB is taken as equal to TT (they differ by under
 * 2 ms).
 */
export const TT_MINUS_UTC_SECONDS = 69.184;

/** Epoch milliseconds for an instant, or a RangeError if it is not one. */
export function toEpochMs(t: Instant): number {
    const ms = t instanceof Date ? t.getTime() : typeof t === "number" ? t : Date.parse(t);
    if (!Number.isFinite(ms)) throw new RangeError(`solar-system: not a valid instant: ${String(t)}`);
    return ms;
}

/** The instant as an ISO string in UTC. */
export function toIso(t: Instant): string {
    return new Date(toEpochMs(t)).toISOString();
}

/** Julian Date on the TT (= TDB here) scale, the scale every element table uses. */
export function julianDate(t: Instant): number {
    return (toEpochMs(t) + TT_MINUS_UTC_SECONDS * 1000) / MS_PER_DAY + JD_UNIX_EPOCH;
}

/** The UTC instant (epoch ms) of a TT/TDB Julian Date. */
export function julianDateToEpochMs(jd: number): number {
    return (jd - JD_UNIX_EPOCH) * MS_PER_DAY - TT_MINUS_UTC_SECONDS * 1000;
}

/** Julian centuries of TT since J2000.0: the `T` in the JPL element formulas. */
export function centuriesSinceJ2000(jd: number): number {
    return (jd - J2000) / DAYS_PER_JULIAN_CENTURY;
}
