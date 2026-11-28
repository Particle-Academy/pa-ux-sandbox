import { SOURCES, type SourceId } from "@/lib/solar-system";

/**
 * One number per source, in the order the model lists them, so a fact card's
 * `[3]` and the provenance section's `[3]` are the same source.
 */
export const SOURCE_IDS = Object.keys(SOURCES) as SourceId[];

const NUMBERS = new Map<SourceId, number>(SOURCE_IDS.map((id, i) => [id, i + 1]));

export function sourceNumber(id: SourceId): number {
    return NUMBERS.get(id) ?? 0;
}
