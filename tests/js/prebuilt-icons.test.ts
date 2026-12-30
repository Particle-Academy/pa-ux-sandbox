import { spawnSync } from "node:child_process";
import { mkdirSync, mkdtempSync, realpathSync, rmSync, writeFileSync } from "node:fs";
import path from "node:path";
import { fileURLToPath, pathToFileURL } from "node:url";
import { describe, expect, it } from "vitest";
import { build } from "vite";
import production from "../../vite.config.js";

const root = fileURLToPath(new URL("../../", import.meta.url));
const pluginName = "prebuilt-lucide-build-input";
const productionPlugins = production.plugins.filter((plugin: any) => plugin?.name === pluginName);

function privateFolder() {
    const cache = path.join(root, "node_modules", ".cache", "showcase-icon-tests");
    mkdirSync(cache, { recursive: true });
    const folder = realpathSync(mkdtempSync(path.join(cache, "probe-")));
    expect(folder.startsWith(realpathSync(cache) + path.sep)).toBe(true);
    return {
        folder,
        remove() {
            if (!folder.startsWith(realpathSync(cache) + path.sep)) throw new Error("Refuse cleanup outside the private test cache");
            rmSync(folder, { recursive: true, force: true });
        },
    };
}

async function probe(plugins: any[]) {
    const ids = new Set<string>();
    const temporary = privateFolder();
    const input = path.join(temporary.folder, "entry.mjs");
    writeFileSync(input, `
        import * as Icons from 'lucide-react';
        import { createElement } from 'react';
        import { renderToStaticMarkup } from 'react-dom/server';
        export function snapshot() {
            const names = Object.keys(Icons).filter(name => name !== 'default').sort();
            const svg = {};
            const groups = new Map();
            for (const name of names) {
                const icon = Icons[name];
                if (icon && typeof icon === 'object' && icon.$$typeof) {
                    const props = { size: 24, color: '#123456', strokeWidth: 1.5 };
                    // Generic Icon is a helper; named glyphs keep their own nodes.
                    if (name === 'Icon') props.iconNode = [['path', { d: 'M2 2L22 22', key: 'probe' }]];
                    svg[name] = renderToStaticMarkup(createElement(icon, props));
                    if (!groups.has(icon)) groups.set(icon, []);
                    groups.get(icon).push(name);
                }
            }
            const aliases = [...groups.values()].map(names => names.sort()).sort((a, b) => a[0].localeCompare(b[0]));
            const custom = Icons.createLucideIcon('Probe', [['path', { d: 'M2 2L22 22', key: 'probe' }]]);
            const customSvg = renderToStaticMarkup(createElement(custom, { size: 32, strokeWidth: 2 }));
            return { names, svg, aliases, customSvg };
        }
    `);
    try {
        const built: any = await build({
            root,
            configFile: false,
            logLevel: "silent",
            plugins: [
                ...plugins,
                {
                    name: "icon-namespace-probe",
                    transform(_code, id) {
                        const normalized = id.replaceAll("\\", "/");
                        if (!id.startsWith("\0") && normalized.includes("/node_modules/lucide-react/")) {
                            ids.add(normalized.split("?")[0]);
                        }
                        return null;
                    },
                },
            ],
            build: {
                write: false,
                minify: false,
                lib: { entry: input, formats: ["es"] },
            },
        });
        const outputs = (Array.isArray(built) ? built : [built]).flatMap((result) => result.output);
        const entry = outputs.find((output: any) => output.type === "chunk" && output.isEntry);
        expect(entry).toBeDefined();
        return { code: entry.code, ids: [...ids] };
    } finally {
        temporary.remove();
    }
}

function inspect(code: string) {
    const temporary = privateFolder();
    try {
        const entry = path.join(temporary.folder, "icons.mjs");
        writeFileSync(entry, code);
        const checker = `
            const { snapshot } = await import(process.argv[1]);
            process.stdout.write(JSON.stringify(snapshot()), () => process.exit(0));
        `;
        const result = spawnSync(process.execPath, ["--input-type=module", "-e", checker, pathToFileURL(entry).href], {
            cwd: root,
            encoding: "utf8",
            maxBuffer: 32 * 1024 * 1024,
            timeout: 20_000,
        });
        expect(result.status, result.stderr).toBe(0);
        return JSON.parse(result.stdout);
    } finally {
        temporary.remove();
    }
}

describe("the prebuilt Lucide build input", () => {
    it("keeps every public name and icon's rendered SVG while replacing the full ESM graph", async () => {
        const original = await probe([]);
        const candidate = await probe(productionPlugins);
        expect(original.ids.length).toBeGreaterThan(1_000);
        expect(candidate.ids).toHaveLength(1);
        expect(candidate.ids[0]).toMatch(/\/lucide-react\/dist\/cjs\/lucide-react\.js$/);
        const before = inspect(original.code);
        const after = inspect(candidate.code);
        expect(after.names).toEqual(before.names);
        expect(Object.keys(before.svg).length).toBeGreaterThan(1_000);
        expect(Object.keys(after.svg).sort()).toEqual(Object.keys(before.svg).sort());
        for (const name of Object.keys(before.svg)) expect(after.svg[name], name).toBe(before.svg[name]);
        expect(after.aliases).toEqual(before.aliases);
        expect(after.customSvg).toBe(before.customSvg);
        console.info("ICONS_BUILD_PROOF " + JSON.stringify({
            originalModules: original.ids.length,
            prebuiltModules: candidate.ids.length,
            publicNames: before.names.length,
            renderedComponents: Object.keys(before.svg).length,
            identicalAliases: before.aliases.length,
        }));
    }, 30_000);

    it("leaves SSR and unrelated or deep imports alone, and applies only to builds", () => {
        const plugin: any = productionPlugins[0];
        expect(plugin).toBeDefined();
        expect(plugin.apply).toBe("build");
        expect(plugin.resolveId("lucide-react", undefined, { ssr: true })).toBeNull();
        expect(plugin.resolveId("react", undefined, { ssr: false })).toBeNull();
        expect(plugin.resolveId("lucide-react/dist/esm/icons/arrow-up.js", undefined, { ssr: false })).toBeNull();
    });
});
