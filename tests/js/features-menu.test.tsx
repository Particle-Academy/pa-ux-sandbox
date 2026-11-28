// @vitest-environment jsdom
import { readFileSync } from "node:fs";
import { resolve } from "node:path";
import { act } from "react";
import { createRoot } from "react-dom/client";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

const visit = vi.fn();
vi.mock("@inertiajs/react", () => ({ router: { visit: (href: string) => visit(href) } }));

import { FeaturesMenu } from "../../resources/js/Pages/Features/shared/FeaturesMenu";
import { FEATURE_PAGES } from "../../resources/js/Pages/Features/shared/featurePages";
import type { FeatureNav } from "../../resources/js/Pages/Features/shared/types";

/**
 * The header's Features dropdown: a wide panel holding the Features in a
 * react-fancy Grid (1 / 2 / 4 columns), with "All features" as the footer row,
 * still driven by the Dropdown's own keyboard handling in reading order.
 */

const FEATURES: FeatureNav[] = Array.from({ length: 10 }, (_, i) => ({
    slug: `f${i}`,
    name: `Feature ${i}`,
    tagline: `Tagline ${i}`,
    icon: "box",
    href: `/features/f${i}`,
}));

let host: HTMLDivElement;
let root: ReturnType<typeof createRoot>;

beforeEach(() => {
    visit.mockClear();
    host = document.createElement("div");
    document.body.appendChild(host);
    root = createRoot(host);
});

afterEach(() => {
    act(() => root.unmount());
    host.remove();
});

async function openMenu() {
    await act(async () => {
        root.render(<FeaturesMenu features={FEATURES} active={false} />);
    });
    const trigger = host.querySelector<HTMLButtonElement>("[data-co-handle=nav-features]")!;
    await act(async () => trigger.click());
    return { trigger, menu: document.querySelector<HTMLElement>("[role=menu]")! };
}

const items = (menu: HTMLElement) => [...menu.querySelectorAll<HTMLElement>("[role=menuitem]")];

describe("the Features menu", () => {
    it("lays every Feature out in a react-fancy Grid, icon, title and tagline in each cell", async () => {
        const { menu } = await openMenu();
        expect(menu.classList.contains("features-menu")).toBe(true);
        const grid = menu.querySelector<HTMLElement>("[data-features-grid]")!;
        expect(grid.hasAttribute("data-react-fancy-grid")).toBe(true);
        expect(grid.getAttribute("role")).toBe("none");
        expect(grid.style.getPropertyValue("--fancy-grid-cols")).toBe("4");
        const cells = [...grid.querySelectorAll<HTMLElement>("[data-feature-item]")];
        expect(cells.map((c) => c.dataset.featureItem)).toEqual(FEATURES.map((f) => f.slug));
        for (const cell of cells) {
            expect(cell.querySelector(".features-menu__icon")).not.toBeNull();
            expect(cell.querySelector(".features-menu__name")?.textContent).toMatch(/^Feature \d$/);
            expect(cell.querySelector(".features-menu__tagline")?.textContent).toMatch(/^Tagline \d$/);
        }
    });

    it("keeps All features as the footer row, outside the grid and last in the menu", async () => {
        const { menu } = await openMenu();
        const all = items(menu).at(-1)!;
        expect(all.textContent).toBe("All features");
        expect(all.closest("[data-features-grid]")).toBeNull();
        expect(all.classList.contains("features-menu__footer")).toBe(true);
        await act(async () => all.click());
        expect(visit).toHaveBeenCalledWith("/features");
    });

    it("lists the pages below a Feature after the grid, before All features, each going to its page", async () => {
        const { menu } = await openMenu();
        const pages = [...menu.querySelectorAll<HTMLElement>("[data-feature-page]")];
        expect(pages.map((p) => p.dataset.featurePage)).toEqual(FEATURE_PAGES.map((p) => p.href));
        expect(FEATURE_PAGES.map((p) => p.href)).toContain("/features/3d/solar-system");
        for (const p of pages) expect(p.closest("[data-features-grid]")).toBeNull();
        await act(async () => pages[0].click());
        expect(visit).toHaveBeenCalledWith(FEATURE_PAGES[0].href);
    });

    it("walks the items in reading order with the arrow keys, wrapping, then Escape returns focus to the trigger", async () => {
        const { trigger, menu } = await openMenu();
        const all = items(menu);
        expect(all).toHaveLength(FEATURES.length + FEATURE_PAGES.length + 1);
        const key = (k: string) => act(async () => menu.dispatchEvent(new KeyboardEvent("keydown", { key: k, bubbles: true })));
        await key("ArrowDown");
        expect(document.activeElement).toBe(all[0]);
        await key("ArrowDown");
        expect(document.activeElement).toBe(all[1]);
        await key("End");
        expect(document.activeElement?.textContent).toBe("All features");
        await key("ArrowDown");
        expect(document.activeElement).toBe(all[0]);
        await act(async () => document.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" })));
        expect(document.activeElement).toBe(trigger);
    });

    it("centres the panel in the viewport instead of hanging it off the trigger", async () => {
        // The Dropdown writes its anchor-derived x as an inline `left`. The
        // stylesheet must beat it, or a 1040px panel under a left-of-centre
        // trigger runs out to the right edge (the bug this pins).
        const style = document.createElement("style");
        style.textContent = readFileSync(resolve(__dirname, "../../resources/css/showcase/features.css"), "utf8");
        document.head.appendChild(style);
        try {
            const { menu } = await openMenu();
            menu.style.left = "437px";
            const computed = getComputedStyle(menu);
            expect(computed.left).toBe("0px");
            expect(computed.right).toBe("0px");
            expect(computed.marginLeft).toBe("auto");
            expect(computed.marginRight).toBe("auto");
        } finally {
            style.remove();
        }
    });

    it("never lets the centred panel reach either viewport edge", () => {
        // Centred with left/right 0 and auto margins, the gap each side is
        // (viewport - width) / 2, and the width is min(1040, viewport - 24).
        const css = readFileSync(resolve(__dirname, "../../resources/css/showcase/features.css"), "utf8");
        expect(css).toMatch(/\.features-menu \{\s*width: min\(1040px, calc\(100vw - 24px\)\);[^}]*left: 0 !important; right: 0 !important; margin-left: auto; margin-right: auto;/);
        for (const viewport of [320, 768, 1064, 1280, 1440, 2560]) {
            const width = Math.min(1040, viewport - 24);
            const gap = (viewport - width) / 2;
            expect(gap).toBeGreaterThanOrEqual(12);
        }
    });

    it("sizes the panel wide but inside the viewport, at 1 / 2 / 4 columns", () => {
        const css = readFileSync(resolve(__dirname, "../../resources/css/showcase/features.css"), "utf8");
        expect(css).toMatch(/\.features-menu \{\s*width: min\(1040px, calc\(100vw - 24px\)\)/);
        expect(css).toMatch(/\.features-menu__grid \{ --fancy-grid-cols: 1 !important;/);
        expect(css).toMatch(/@media \(min-width: 768px\) \{ \.features-menu__grid \{ --fancy-grid-cols: 2 !important; \} \}/);
        expect(css).toMatch(/@media \(min-width: 1024px\) \{ \.features-menu__grid \{ --fancy-grid-cols: 4 !important; \} \}/);
    });
});
