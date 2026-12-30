import { fileURLToPath } from 'node:url';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import { tsrxReact } from '@tsrx/vite-plugin-react';
import { readBrand } from './brand.config.mjs';

const withSelectorShim = fileURLToPath(
    new URL('./resources/js/shims/use-sync-external-store-with-selector.js', import.meta.url),
);

const emptyShim = fileURLToPath(new URL('./resources/js/shims/empty.js', import.meta.url));

// Lucide publishes the complete icon namespace as one prebuilt CommonJS file.
// Using it in the client build keeps every by-name icon available while the
// compiler holds one package input instead of the full ESM module graph.
const lucidePrebuilt = createRequire(import.meta.url).resolve('lucide-react');
const prebuiltLucideBuildInput = {
    name: 'prebuilt-lucide-build-input',
    apply: 'build',
    enforce: 'pre',
    resolveId(id, _importer, options) {
        if (id !== 'lucide-react' || options?.ssr) return null;
        return lucidePrebuilt;
    },
};

/**
 * Resolve Node built-ins to an empty module in the BROWSER build only. Isomorphic
 * deps (e.g. @particle-academy/dark-slide) dynamically `import('fs')` in a
 * Node-only branch that never runs in the browser — without this, the client
 * build prints "Module 'fs' has been externalized for browser compatibility".
 * Gated on `!options.ssr` so the SSR build keeps real `fs`.
 */
const nodeBuiltinBrowserShim = {
    name: 'shim-node-builtins-browser',
    enforce: 'pre',
    resolveId(id, _importer, options) {
        if (! options?.ssr && (id === 'fs' || id === 'node:fs')) {
            return emptyShim;
        }
        return null;
    },
};

/**
 * Redirects zustand v4's import of the CJS-only
 * `use-sync-external-store/shim/with-selector.js` to a local ESM polyfill.
 *
 * `resolve.alias` doesn't catch this under rolldown-vite — the deep
 * subpath resolves through the package `exports` map before alias runs.
 * A `resolveId` hook with `enforce: 'pre'` intercepts the bare specifier
 * first. React 19 has useSyncExternalStore natively, so the polyfill only
 * re-implements the selector memoization layer. Without this, the broken
 * `require("react")` lands in the lazy component-preview chunk and throws
 * "Calling require for react" at runtime.
 */
const useSyncExternalStoreShim = {
    name: 'shim-use-sync-external-store-with-selector',
    enforce: 'pre',
    resolveId(id) {
        // Match both the bare specifier (main graph) and the resolved
        // absolute path (dep-optimizer/vendor graph), with Windows
        // backslashes normalized.
        const norm = id.replace(/\\/g, '/');
        if (
            norm.endsWith('use-sync-external-store/shim/with-selector.js') ||
            norm.endsWith('use-sync-external-store/shim/with-selector')
        ) {
            return withSelectorShim;
        }
        return null;
    },
};

// The footer advertises which react-fancy the site is actually running. It was
// hardcoded and drifted twelve minor versions behind before anyone noticed, so
// read it from the installed package instead — it can no longer go stale.
const reactFancyVersion = JSON.parse(
    readFileSync(fileURLToPath(new URL('./node_modules/@particle-academy/react-fancy/package.json', import.meta.url)), 'utf8'),
).version;

// Same reasoning for the /flow page hero, which typed "v0.29" and was still
// saying it at fancy-flow 0.70.0. PackageHeroVersionIsNotTypedTest guards it.
const fancyFlowVersion = JSON.parse(
    readFileSync(fileURLToPath(new URL('./node_modules/@particle-academy/fancy-flow/package.json', import.meta.url)), 'utf8'),
).version;

// How many node kinds ship inside fancy-flow. The /flow page typed "27" and was
// still saying it at fancy-flow 0.81.0, which ships 31 (the terminal kinds were
// never counted). Read from the installed engine: at config time nothing else has
// registered a kind, so listNodeKinds() is exactly the builtins. The page itself
// cannot count them, because the showcase registers its own kind (ui_effect) on
// the client. CoreNodeKindCountIsNotTypedTest guards the typed number coming back.
const fancyFlowCoreKinds = createRequire(import.meta.url)('@particle-academy/fancy-flow/engine').listNodeKinds().length;

if (!Number.isInteger(fancyFlowCoreKinds) || fancyFlowCoreKinds < 1) {
    throw new Error(`fancy-flow reported ${fancyFlowCoreKinds} core node kinds; refusing to build a page that says so.`);
}

// The KIT version — the set of package releases that shipped together, which no
// single package's version can tell you. Same file `config/kit.php` reads, so
// the number the chrome shows and the number the server serves cannot disagree.
const kitVersion = JSON.parse(
    readFileSync(fileURLToPath(new URL('./kit.json', import.meta.url)), 'utf8'),
).version;

// The kit's display name + tagline, extracted from `app/Support/Brand.php` --
// the one place they are typed -- so the header, the page titles and the OG
// cards cannot name the kit differently.
const brand = readBrand(fileURLToPath(new URL('./app/Support/Brand.php', import.meta.url)));

export default defineConfig({
    define: {
        __BRAND_NAME__: JSON.stringify(brand.name),
        __BRAND_TAGLINE__: JSON.stringify(brand.tagline),
        __REACT_FANCY_VERSION__: JSON.stringify(reactFancyVersion),
        __FANCY_FLOW_VERSION__: JSON.stringify(fancyFlowVersion),
        __FANCY_FLOW_CORE_KINDS__: JSON.stringify(fancyFlowCoreKinds),
        __KIT_VERSION__: JSON.stringify(kitVersion),
    },
    plugins: [
        // Opt-in build-mass report: `BUILD_MASS=1 npm run build`.
        //
        // Peak build memory scales with the whole MODULE GRAPH, not with any
        // one chunk, and the cost is paid even when tree-shaking keeps the
        // emitted bundle small -- a barrel import of @babylonjs/core was once
        // 49% of every byte transformed while its chunk looked healthy, and it
        // OOM-killed the Forge deploy. The bundle report cannot show that; this
        // can. CI prints it beside the peak RSS so a budget failure names the
        // package that grew instead of just going red.
        ...(process.env.BUILD_MASS
            ? [
                  (() => {
                      const mods = new Map();
                      return {
                          name: "build-mass-report",
                          apply: "build",
                          transform(code, id) {
                              const norm = id.split("\\").join("/");
                              const i = norm.lastIndexOf("node_modules/");
                              let key = "(app source)";
                              if (i >= 0) {
                                  const parts = norm.slice(i + "node_modules/".length).split("/");
                                  key = parts[0].startsWith("@") ? parts[0] + "/" + parts[1] : parts[0];
                              }
                              const cur = mods.get(key) || { n: 0, bytes: 0 };
                              cur.n += 1;
                              cur.bytes += code.length;
                              mods.set(key, cur);
                              return null;
                          },
                          buildEnd() {
                              const rows = [...mods.entries()].sort((a, b) => b[1].bytes - a[1].bytes);
                              const tn = rows.reduce((a, r) => a + r[1].n, 0);
                              const tb = rows.reduce((a, r) => a + r[1].bytes, 0);
                              console.log("BUILD-MASS total modules=" + tn + " source=" + (tb / 1048576).toFixed(1) + "MB");
                              for (const [k, v] of rows.slice(0, 12)) {
                                  console.log("BUILD-MASS   " + k + " " + v.n + " modules " + (v.bytes / 1048576).toFixed(2) + "MB " + ((v.bytes / tb) * 100).toFixed(1) + "%");
                              }
                          },
                      };
                  })(),
              ]
            : []),
        prebuiltLucideBuildInput,
        useSyncExternalStoreShim,
        nodeBuiltinBrowserShim,
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/showcase.css',
                'resources/js/showcase-app.tsx',
            ],
            // SSR entry — `vite build --ssr` bundles this to bootstrap/ssr so the
            // Inertia SSR node process (createFancyServer) renders the showcase's
            // content into the first byte. See resources/js/ssr.tsx.
            ssr: 'resources/js/ssr.tsx',
            refresh: true,
        }),
        tsrxReact(),
        react(),
        tailwindcss(),
    ],
    resolve: {
        alias: {
            // Standard Laravel+Inertia `@` → resources/js. Lets vendored blocks
            // (e.g. fancy-ui `catalog-fms`) import `@/components/fancy/...`.
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
        // Dedupe React so every dep tree (some `@particle-academy/*` packages
        // ship their own React in devDependencies for standalone builds) lands
        // on the sandbox's single React instance. Without this, hooks called
        // from inside an installed package would return null.
        dedupe: ['react', 'react-dom', 'react/jsx-runtime', 'react/jsx-dev-runtime'],
    },
    optimizeDeps: {
        // Exclude the zustand consumers from dep pre-bundling so their
        // transitive import of `use-sync-external-store/shim/with-selector.js`
        // flows through the main resolve pipeline — where the
        // `shim-use-sync-external-store` plugin above redirects it to the ESM
        // polyfill. Pre-bundled, the optimizer resolves that import
        // internally and the broken CJS `require("react")` survives into a
        // lazy chunk. (@xyflow/react hard-pins zustand ^4.4, which still uses
        // the CJS shim on its createWithEqualityFn path.)
        exclude: ['zustand', '@xyflow/react'],
    },
    build: {
        // Keep peak build memory down so the production build isn't OOM-killed
        // on the RAM-limited Forge box.
        // `reportCompressedSize` gzip/brotli-compresses every emitted chunk just
        // to print sizes — for the ~13MB Babylon barrel that's a large transient
        // buffer we don't need. Sourcemaps roughly double the in-memory output.
        //
        // MEASURED 2026-09-05, and it corrects what this comment used to claim.
        // It said the kill happens "during rendering chunks", which is where the
        // log stops but NOT what drives the memory:
        //
        //   default (oxc minify) ... 1,571 MB peak      client build
        //   minify: 'esbuild' ...... 1,408 MB
        //   minify: false .......... 1,479 MB   <- minification is NOT the cost
        //   --max-old-space-size ... ~1,330 MB, and 768MB vs 384MB is identical
        //   ssr build .............. 405 MB
        //
        // Minifying nothing at all saves ~90MB of 1,571, and capping V8's heap
        // plateaus at ~1.3GB — so most of the peak is rolldown's NATIVE (Rust)
        // memory holding the whole 6,890-module graph through the emit phase.
        // It scales with how much is in the build, not with any one chunk.
        //
        // So chunking changes and minifier swaps are measured dead ends here.
        // ~1.3GB is the floor; the box needs to be able to spare it. See
        // ../../.ai/knowledge/sandbox-deploy-memory.md.
        reportCompressedSize: false,
        sourcemap: false,
        // No manual codeSplitting `groups`. They were COUNTERPRODUCTIVE: a
        // rolldown group hoists every matching module into one named chunk that
        // the entry statically imports — so Babylon (~1.6MB) and the lucide
        // barrel (~560KB) were being downloaded EAGERLY on the home page even
        // though only lazy routes use them. Letting rolldown split at the
        // natural dynamic-import boundaries instead keeps them in their own lazy
        // chunks: the 3D demos pull Babylon only when visited, and react-fancy's
        // <Icon name> auto-fallback dynamic-imports lucide only on pages that
        // use it (e.g. admin). ECharts stays eager — showcase-app calls
        // registerEChartsAll() synchronously for first-frame hero previews — so
        // it lands in the shared entry chunk by design.
        //
        // Babylon also gets granular @babylonjs/core imports (in the
        // fancy-3d-babylon package + the sandbox demos) so the lazy 3D chunk is
        // ~1.6MB, not the whole ~6MB engine barrel.
        chunkSizeWarningLimit: 3000,
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
