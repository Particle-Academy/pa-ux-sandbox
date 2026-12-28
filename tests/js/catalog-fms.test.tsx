/** @vitest-environment jsdom */
import { readFileSync, readdirSync } from "node:fs";
import { createRequire } from "node:module";
import { join, resolve } from "node:path";
import { renderToString } from "react-dom/server";
import { afterEach, describe, expect, it, vi } from "vitest";
import {
    FeatureMatrix,
    PlanFeaturesEditor,
    PricingTable,
    formatMoney,
    type FeatureDef,
    type Plan,
} from "../../resources/js/components/fancy/catalog-fms";

const ROOT = resolve(__dirname, "../..");
const BLOCK = join(ROOT, "resources/js/components/fancy/catalog-fms");

const PLANS: Plan[] = [
    {
        id: "pro", name: "Pro", description: "For teams", recommended: true, highlights: ["SSO"],
        prices: [
            { id: "m", amount: 123456, currency: "usd", interval: "month" },
            { id: "y", amount: 999900, currency: "usd", interval: "year" },
        ],
        features: {
            sso: { type: "boolean", enabled: true },
            seats: { type: "resource", enabled: true, limit: 12500 },
            storage: { type: "resource", enabled: true, limit: null },
        },
    },
    { id: "free", name: "Free", prices: [] },
];
const FEATURES: FeatureDef[] = [
    { key: "sso", name: "SSO", type: "boolean", description: "Single sign-on" },
    { key: "seats", name: "Seats", type: "resource", unit: "seats", group: "Limits" },
    { key: "storage", name: "Storage", type: "resource", description: "Disk", group: "Limits" },
];

const SCREENS = {
    PricingTable: <PricingTable plans={PLANS} />,
    FeatureMatrix: <FeatureMatrix plans={PLANS} features={FEATURES} />,
    PlanFeaturesEditor: <PlanFeaturesEditor features={FEATURES} value={{}} onChange={() => {}} />,
    "PlanFeaturesEditor, empty": <PlanFeaturesEditor features={[]} value={{}} onChange={() => {}} />,
};

// ── Contrast ────────────────────────────────────────────────────────────────

type Rgb = [number, number, number];

/** Tailwind's own palette, as linear RGB. */
const PALETTE = new Map<string, Rgb>([["white", [1, 1, 1]]]);
const theme = readFileSync(createRequire(import.meta.url).resolve("tailwindcss/theme.css"), "utf8");
for (const [, name, l, c, h] of theme.matchAll(/--color-([a-z]+-[0-9]+): oklch[(]([0-9.]+)% ([0-9.]+) ([0-9.]+|none)[)]/g)) {
    const L = Number(l) / 100;
    const hue = (Number(h === "none" ? 0 : h) * Math.PI) / 180;
    const a = Number(c) * Math.cos(hue);
    const b = Number(c) * Math.sin(hue);
    const x = (L + 0.3963377774 * a + 0.2158037573 * b) ** 3;
    const y = (L - 0.1055613458 * a - 0.0638541728 * b) ** 3;
    const z = (L - 0.0894841775 * a - 1.291485548 * b) ** 3;
    const clamp = (v: number) => Math.min(1, Math.max(0, v));
    PALETTE.set(name!, [
        clamp(4.0767416621 * x - 3.3077115913 * y + 0.2309699292 * z),
        clamp(-1.2684380046 * x + 2.6097574011 * y - 0.3413193965 * z),
        clamp(-0.0041960863 * x - 0.7034186147 * y + 1.707614701 * z),
    ]);
}

const luminance = ([r, g, b]: Rgb) => 0.2126 * r + 0.7152 * g + 0.0722 * b;
function contrast(a: Rgb, b: Rgb): number {
    const [low, high] = [luminance(a), luminance(b)].sort((m, n) => m - n) as [number, number];
    return (high + 0.05) / (low + 0.05);
}

/** The colour an element's own classes give it in a mode, or null to inherit. */
function own(el: Element, kind: "text" | "bg", dark: boolean): string | null {
    const find = (prefix: string) => {
        for (const cls of el.classList) {
            const name = cls.startsWith(prefix) ? cls.slice(prefix.length).split("/")[0]! : "";
            if (PALETTE.has(name)) return name;
        }
        return null;
    };
    return (dark ? find(`dark:${kind}-`) : null) ?? find(`${kind}-`);
}
function resolved(el: Element, kind: "text" | "bg", dark: boolean): string | null {
    for (let node: Element | null = el; node; node = node.parentElement) {
        const color = own(node, kind, dark);
        if (color) return color;
    }
    return null;
}

/** Every text and every labelled icon the block itself colours, below its WCAG AA ratio. */
function tooFaint(html: string, dark: boolean): string[] {
    document.body.innerHTML = html;
    const failures = new Set<string>();
    for (const el of document.body.querySelectorAll("*")) {
        // Badge, Button, Input and Switch own their colours.
        if (el.closest("button:not([role=tab]), [data-react-fancy-badge], [data-react-fancy-input]")) continue;
        const icon = el.tagName === "svg" && el.hasAttribute("aria-label");
        const text = [...el.childNodes].some((n) => n.nodeType === 3 && n.textContent!.trim() !== "");
        if (!icon && !text) continue;

        const color = resolved(el, "text", dark);
        if (!color) continue;
        const background = resolved(el, "bg", dark) ?? (dark ? "zinc-900" : "white");
        const ratio = contrast(PALETTE.get(color)!, PALETTE.get(background)!);
        if (ratio < (icon ? 3 : 4.5)) {
            failures.add(`${icon ? el.getAttribute("aria-label") : el.textContent}: ${color} on ${background} is ${ratio.toFixed(2)}`);
        }
    }
    return [...failures];
}

describe("catalog-fms contrast (WCAG AA)", () => {
    it("measures known pairs correctly", () => {
        expect(contrast(PALETTE.get("zinc-950")!, PALETTE.get("white")!)).toBeGreaterThan(19);
        expect(contrast(PALETTE.get("zinc-400")!, PALETTE.get("white")!)).toBeCloseTo(2.6, 1);
        expect(tooFaint('<p class="text-zinc-400">faint</p>', false)).toHaveLength(1);
    });

    for (const [name, screen] of Object.entries(SCREENS)) {
        it.each([["light", false], ["dark", true]] as const)(`${name} is readable in %s mode`, (_mode, dark) => {
            expect(tooFaint(renderToString(screen), dark)).toEqual([]);
        });
    }
});

// ── Locale ──────────────────────────────────────────────────────────────────

describe("catalog-fms number formatting", () => {
    afterEach(() => vi.restoreAllMocks());

    /** Render as a machine whose own locale is `locale` would. */
    function renderedOn(locale: string, screen: React.ReactElement): string {
        const { NumberFormat } = Intl;
        vi.spyOn(Intl, "NumberFormat").mockImplementation(
            function (asked?: Intl.LocalesArgument, options?: Intl.NumberFormatOptions) {
                return new NumberFormat(asked ?? locale, options);
            } as unknown as typeof Intl.NumberFormat,
        );
        const { toLocaleString } = Number.prototype;
        vi.spyOn(Number.prototype, "toLocaleString").mockImplementation(function (this: number, asked, options) {
            return toLocaleString.call(this, asked ?? locale, options);
        });
        const html = renderToString(screen);
        vi.restoreAllMocks();
        return html;
    }

    it.each(["PricingTable", "FeatureMatrix"] as const)("%s renders the same on a server and a browser with other locales", (name) => {
        expect(renderedOn("de-DE", SCREENS[name])).toBe(renderedOn("en-US", SCREENS[name]));
    });

    it("defaults to en-US and takes the host's locale", () => {
        expect(formatMoney(123456, "usd")).toBe("$1,234.56");
        expect(formatMoney(123456, "eur", "de-DE")).toBe(new Intl.NumberFormat("de-DE", { style: "currency", currency: "EUR" }).format(1234.56));
        expect(renderToString(<PricingTable plans={PLANS} locale="de-DE" />)).toContain("1.234,56");
        expect(renderToString(<FeatureMatrix plans={PLANS} features={FEATURES} locale="de-DE" />)).toContain("12.500");
    });

    it.each(["BHD", "JOD", "KWD", "OMR", "TND", "IQD", "LYD"])("reads a %s amount as thousandths", (currency) => {
        const thousandths = new Intl.NumberFormat("en-US", { style: "currency", currency, minimumFractionDigits: 3 });
        expect(formatMoney(1500, currency.toLowerCase())).toBe(thousandths.format(1.5));
        expect(formatMoney(12345670, currency)).toBe(thousandths.format(12345.67));
    });

    it.each(["UGX", "ISK"])("reads a %s amount as hundredths and shows no decimals, as Stripe counts it", (currency) => {
        const whole = new Intl.NumberFormat("en-US", { style: "currency", currency, minimumFractionDigits: 0, maximumFractionDigits: 0 });
        expect(formatMoney(500, currency.toLowerCase())).toBe(whole.format(5));
        expect(formatMoney(12345600, currency)).toBe(whole.format(123456));
    });

    it.each(["HUF", "IDR", "COP", "PKR", "UGX"])("shows the decimals of a %s amount that has them, because Stripe charges them", (currency) => {
        const exact = new Intl.NumberFormat("en-US", { style: "currency", currency, minimumFractionDigits: 2, maximumFractionDigits: 2 });
        expect(formatMoney(1045, currency)).toBe(exact.format(10.45));
        expect(formatMoney(1050, currency)).toBe(exact.format(10.5));
    });

    it("keeps whole and hundredth amounts as they were", () => {
        expect(formatMoney(80045, "twd")).toBe("NT$800.45");
        expect(formatMoney(100000, "huf")).toContain("1,000");
        expect(formatMoney(1500, "jpy")).toBe("¥1,500");
        expect(formatMoney(1500, "usd")).toBe("$15.00");
    });

    it("accepts an underscore locale, and falls back when a locale or currency is not valid", () => {
        expect(formatMoney(123456, "brl", "pt_BR")).toBe(formatMoney(123456, "brl", "pt-BR"));
        expect(formatMoney(2900, "not-a-code")).toBe("29 NOT-A-CODE");
        expect(formatMoney(2900, "usd", "not_a_locale")).toBe("$29.00");
    });
});

// ── Layout and icons ────────────────────────────────────────────────────────

it("gives the matrix icons an image role, so their label is read aloud", () => {
    const html = renderToString(SCREENS.FeatureMatrix);
    const icons = [...html.matchAll(/<svg[^>]*aria-label="([^"]+)"[^>]*>/g)];
    expect(new Set(icons.map((icon) => icon[1]))).toEqual(new Set(["Included", "Not included"]));
    for (const [tag] of icons) expect(tag).toContain('role="img"');
});

it("lets plan cards wrap on a narrow screen, with at most four in a row", () => {
    const columns = (count: number) =>
        renderToString(<PricingTable plans={Array.from({ length: count }, (_, i) => ({ id: `p${i}`, name: `P${i}`, prices: [] }))} />)
            .match(/grid-template-columns:([^"]+)"/)![1];
    expect(columns(2)).toBe("repeat(auto-fit, minmax(min(100%, max(14rem, (100% - 1.5rem) / 2)), 1fr))");
    expect(columns(4)).toBe("repeat(auto-fit, minmax(min(100%, max(14rem, (100% - 4.5rem) / 4)), 1fr))");
    expect(columns(6)).toBe(columns(4));
    expect(columns(0)).toContain("/ 1)");
});

// ── What consumers vendor ───────────────────────────────────────────────────

it("the compiled registry serves the block's current source", () => {
    const registry = JSON.parse(readFileSync(join(ROOT, "resources/registry/registry.json"), "utf8"));
    const item = registry.items.find((entry: { name: string }) => entry.name === "catalog-fms");
    const served = Object.fromEntries(item.files.map((f: { path: string; content: string }) => [f.path.split("/").pop(), f.content]));
    const source = Object.fromEntries(readdirSync(BLOCK).map((file) => [file, readFileSync(join(BLOCK, file), "utf8")]));

    expect(served).toEqual(source);
});
