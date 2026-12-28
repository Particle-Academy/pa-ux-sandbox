import { readFileSync } from "node:fs";
import { resolve } from "node:path";
import { describe, expect, it } from "vitest";

/**
 * Package and component pages scrolled sideways on a 375px phone. jsdom lays
 * nothing out, so the two causes are asserted in the source.
 */
const css = readFileSync(resolve(process.cwd(), "resources/css/showcase/packages.css"), "utf8");
const component = readFileSync(resolve(process.cwd(), "resources/js/Pages/Packages/Component.tsx"), "utf8");

describe("package pages fit a phone", () => {
    it.each(["detail-hero", "fam-hero"])("lets the .%s text column shrink below its content", (name) => {
        const rules = [...css.matchAll(new RegExp(`[.]${name} [{][^}]*grid-template-columns: ([^;]+);`, "g"))].map((m) => m[1]);
        expect(rules.length).toBeGreaterThanOrEqual(2);
        // A bare `1fr` never gets narrower than its longest unbreakable content.
        for (const rule of rules) expect(rule).toMatch(/^minmax[(]0, 1fr[)]/);
    });

    it("scrolls the tab row instead of the page", () => {
        expect(component).toMatch(/<Tabs[.]List className="[^"]*overflow-x-auto/);
    });
});
