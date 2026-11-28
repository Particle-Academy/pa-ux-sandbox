import { describe, expect, it } from "vitest";
import { GALAXY_OPTIONS, kitCosmos, kitCosmosData, kitMirrorOf } from "../../resources/js/Pages/Packages/fancyGraphFixtures";

/**
 * The kit map as a universe: galaxies by the picker's field, each package a
 * star with its ports and adapters in orbit (`mirror-of`), language as the
 * colour, dependencies as light.
 */
describe("the kit map's cosmos", () => {
    const mirror = kitMirrorOf();

    it("puts ports and adapters in orbit round their package", () => {
        expect(mirror.get("holy-sheet-js")).toBe("holy-sheet");
        expect(mirror.get("holy-sheet-py")).toBe("holy-sheet");
        expect(mirror.get("fancy-3d-three")).toBe("fancy-3d");
        expect(mirror.get("fancy-3d-babylon")).toBe("fancy-3d");
        // An adapter of an adapter is a moon.
        expect(mirror.get("prism-browser-ts")).toBe("prism-browser");
        expect(mirror.get("prism-browser")).toBe("prism");
        // Siblings with no bare-named package orbit one of themselves.
        expect(mirror.get("fancy-chat-js")).toBe("fancy-chat-php");
        expect(mirror.has("fancy-chat-php")).toBe(false);
        expect(mirror.has("holy-sheet")).toBe(false);
    });

    it("never loops, and every package it names exists", () => {
        const ids = new Set(kitCosmosData().nodes.map((n) => n.id));
        for (const [source, target] of mirror) {
            expect(ids.has(source) && ids.has(target)).toBe(true);
            let at: string | undefined = target;
            for (let hops = 0; at !== undefined; hops++) {
                expect(hops).toBeLessThan(5);
                expect(at).not.toBe(source);
                at = mirror.get(at);
            }
        }
    });

    it("colours by language and keeps dependencies as light beside the orbits", () => {
        const data = kitCosmosData();
        expect(new Set(data.nodes.map((n) => n.group))).toEqual(new Set(["TypeScript", "PHP", "Python", "Polyglot"].filter((l) => data.nodes.some((n) => n.group === l))));
        expect(data.links.filter((l) => l.kind === "mirror-of")).toHaveLength(mirror.size);
        expect(data.links.some((l) => l.kind === "runtime" || l.kind === "peer" || l.kind === "dev")).toBe(true);
        expect(data.nodes.every((n) => typeof n.data?.catalogue === "string")).toBe(true);
        // Galaxies are named for people: display names, not slugs or registry names.
        const graph = data.nodes.find((n) => n.id === "fancy-graph")!;
        expect(graph.label).toBe("fancy-graph");
        expect(graph.data!.features).toEqual(expect.arrayContaining(["3D"]));
        expect(graph.data!.catalogue).toBe("Surfaces");
    });

    it("re-forms the galaxies from the picker's choice, and never puts packages round a language star", () => {
        for (const { value } of GALAXY_OPTIONS) {
            const lenses = kitCosmos(value);
            expect(lenses.galaxies).toEqual({ by: { field: value } });
            expect(lenses.systems).toEqual({ by: { relation: "mirror-of" } });
        }
        expect(kitCosmos("catalogue")).not.toEqual(kitCosmos("features"));
    });
});
