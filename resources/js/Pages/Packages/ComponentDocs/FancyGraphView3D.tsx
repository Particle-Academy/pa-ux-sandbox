import { Skeleton } from "@particle-academy/react-fancy";
import type { GraphPreset3DId } from "@particle-academy/fancy-graph/three";
import { clientOnly } from "../../../lib/clientOnly";
import type { ComponentDoc } from "./types";

/*
 * fancy-graph's 3D <GraphView3D>, from the /three subpath. Client-only and
 * deferred, so three.js loads only when this page is opened.
 */
function GraphFallback() {
    return <Skeleton className="h-[440px] w-full rounded-lg" />;
}

const Live = clientOnly<{ initialPreset?: GraphPreset3DId }>(() => import("../fancyGraph3dDemo"), GraphFallback);

export const fancyGraphView3DDoc: ComponentDoc = {
    intro: (
        <p>
            The 3D view of the same graph. <code>&lt;GraphView3D&gt;</code> mounts a fancy-3d-three <code>&lt;Stage&gt;</code>{" "}
            (renderer, camera, OrbitControls, frame loop) and draws the graph on it, with the same controlled props as{" "}
            <code>GraphView</code>. Already inside your own Stage? Use <code>&lt;GraphScene3D&gt;</code>. fancy-graph never
            declares <code>three</code>: it imports three only through <code>@particle-academy/fancy-3d-three/three</code>, so it
            always shares the Stage&apos;s copy.
        </p>
    ),
    examples: [
        {
            name: "Network preset in 3D",
            description: "Spheres and lines, laid out by the 3D force layout. Drag to orbit, scroll to zoom, click a node to select it and fly to it.",
            render: () => <Live initialPreset="network" />,
            code: `import { GraphView3D } from "@particle-academy/fancy-graph/three";

<GraphView3D
    data={data}
    preset="network"
    theme="dark"
    selected={selected}
    onSelectedChange={(id) => setSelected(id)}
    style={{ height: 440 }}
/>`,
        },
        {
            name: "Cosmos preset",
            description: "Gravity places, light draws. Here a spiral galaxy per catalogue group (pick Feature or language to re-form them), each package a star with its ports and adapters in orbit, language as the colour, dependencies as light for the selection, and a comet tail on every package released in the last two weeks. Switch the orbit rings and a constellation per language from the controls overlay.",
            render: () => <Live initialPreset="cosmos" />,
            code: `<GraphView3D
    data={data}
    preset="cosmos"
    cosmos={{
        systems: { by: { relation: "mirror-of" } },   // ports and adapters orbit their package
        galaxies: { by: { field: "catalogue" } },     // a spiral galaxy per catalogue group
        constellations: { by: { field: "language" } },
        comets: [{ field: "releasedAt", within: "14d" }],
    }}
    style={{ height: 440 }}
/>`,
        },
        {
            name: "Layered preset",
            description: "A plane per type, or per time bucket with `layeredPreset({ layerBy: { field, buckets } })`.",
            render: () => <Live initialPreset="layered" />,
            code: `import { layeredPreset } from "@particle-academy/fancy-graph/three";

<GraphView3D data={data} preset="layered" style={{ height: 440 }} />
<GraphView3D data={data} preset={layeredPreset({ layerBy: { field: "createdAt", buckets: 6 } })} style={{ height: 440 }} />`,
        },
    ],
    props: [
        { name: "data", type: "GraphData", required: true, description: "The same `{ nodes, links }` JSON the 2D view takes." },
        { name: "preset", type: `"network" | "cosmos" | "layered" | GraphPreset3D`, default: `"network"`, description: "A ready-made 3D view; `layout`, `renderers`, `nodeSize` and friends override that piece of it." },
        { name: "theme", type: `"light" | "dark" | "auto" | GraphThemeInput`, default: `"auto"`, description: "Colours for nodes, links and labels; also paints the Stage's clear colour unless `clearColor` is set." },
        { name: "clearColor", type: "string", default: "theme background", description: "Canvas clear colour." },
        { name: "selected / hovered / focused", type: "string | null", default: "—", description: "The same controlled state as GraphView, each with its change callback." },
        { name: "camera", type: "Camera3D", default: "—", description: "Requested camera; when it changes the view flies there. Pair with `onCameraChange`." },
        { name: "cosmos", type: "CosmosLenses", default: "—", description: "The cosmos preset's lenses, plain JSON: `systems`, `galaxies`, `sort`, `constellations`, `comets` and `labels`. Changing one flies the bodies to their new orbits." },
        { name: "selectedConstellation", type: "string | null", default: "—", description: "Controlled constellation selection (cosmos); pair with `onSelectedConstellationChange`." },
        { name: "renderers", type: "GraphRenderers3D", default: "preset's", description: "Layers per slot (`{ mount, update, dispose }`); `createInstancedLayer` takes your GLSL 3 shaders." },
        { name: "nodeSize", type: "(node, index, meta) => number", default: "preset's", description: "World radius per node; picking uses it, so pass the size your layer draws." },
        { name: "controls", type: "ComponentType<GraphControlsProps>", default: "—", description: "`GraphViewControls` from `/controls` renders into the Stage's overlay: clear the selection, switch orbits (cosmos), links and motion." },
        { name: "layers", type: "Partial<Record<string, boolean>>", default: "preset's", description: "Controlled layer visibility, including the cosmos's `orbits` (off by default); pair with `onLayersChange`." },
        { name: "homeYaw / homePitch", type: "number", default: "preset's", description: "Direction of the home view, radians." },
        { name: "ref", type: "Ref<GraphScene3DHandle>", default: "—", description: "The 2D handle plus `orbit`, `flyToCluster`, `flyToPoint`, `follow`, `getBreadcrumbs`, `getConstellations` and `selectConstellation`." },
    ],
    notes: (
        <p className="text-xs text-zinc-600 dark:text-zinc-300">
            <strong>Install:</strong> <code>npm install @particle-academy/fancy-graph @particle-academy/fancy-3d-three @particle-academy/fancy-3d three</code>.
            fancy-3d-three is an <em>optional</em> peer of fancy-graph, needed only for this entry. The root carries{" "}
            <code>data-fancy-graph-renderer=&quot;3d&quot;</code>.
        </p>
    ),
};
