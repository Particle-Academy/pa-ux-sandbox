import { Skeleton } from "@particle-academy/react-fancy";
import type { GraphPreset2DId } from "@particle-academy/fancy-graph";
import { clientOnly } from "../../../lib/clientOnly";
import type { ComponentDoc } from "./types";

/*
 * fancy-graph's 2D <GraphView>. The live examples are client-only: the view
 * draws on a canvas, so the server has nothing true to render, and deferring
 * the import keeps the graph engine out of every other page's bundle.
 */
function GraphFallback() {
    return <Skeleton className="h-[420px] w-full rounded-lg" />;
}

const Live = clientOnly<{ initialPreset?: GraphPreset2DId }>(() => import("../fancyGraphDemo"), GraphFallback);
const Movable = clientOnly(() => import("../fancyGraphMoveDemo"), GraphFallback);

export const fancyGraphViewDoc: ComponentDoc = {
    intro: (
        <p>
            A knowledge-graph map viewer. <code>&lt;GraphView&gt;</code> takes plain JSON nodes and links (only{" "}
            <code>id</code>, <code>source</code> and <code>target</code> are required) and draws them on a 2D canvas, with
            pluggable layout, physics and rendering. Start from a <strong>preset</strong> and override any piece of it. The 2D
            entry never imports three; the 3D view is <code>GraphView3D</code> on the <code>/three</code> subpath.
        </p>
    ),
    examples: [
        {
            name: "Network preset",
            description: "The default: a force-directed (Barnes-Hut) layout. Switch the preset, the theme or search from the controls; every one is a controlled prop. The overlay in the corner is the opt-in `GraphViewControls`: clear the selection (or click the selected node again) and switch layers.",
            render: () => <Live initialPreset="network" />,
            code: `import { GraphView } from "@particle-academy/fancy-graph";

const data = {
    nodes: [{ id: "kit", label: "Fancy Dev Kit", group: "kit" }, { id: "react-fancy", group: "package" }],
    links: [{ source: "kit", target: "react-fancy", kind: "includes" }],
};

const [selected, setSelected] = useState<string | null>(null);

<GraphView
    data={data}
    preset="network"
    theme="auto"
    selected={selected}
    onSelectedChange={(id) => setSelected(id)}
    controls={GraphViewControls} // from "@particle-academy/fancy-graph/controls"
    style={{ height: 420 }}
/>`,
        },
        {
            name: "Clustered preset",
            description: "Nodes pulled together by `group`, with a labelled hull per group. `clusteredPreset({ groupPull })` tunes the pull.",
            render: () => <Live initialPreset="clustered" />,
            code: `import { GraphView, clusteredPreset } from "@particle-academy/fancy-graph";

<GraphView data={data} preset="clustered" style={{ height: 420 }} />

// or configure it
<GraphView data={data} preset={clusteredPreset({ groupPull: 0.5 })} style={{ height: 420 }} />`,
        },
        {
            name: "Hierarchy and radial presets",
            description: "`hierarchy` hangs a directed tree from its roots; `radial` is an ego view in rings around the focus, else the selection.",
            render: () => <Live initialPreset="hierarchy" />,
            code: `<GraphView data={data} preset="hierarchy" style={{ height: 420 }} />
<GraphView data={data} preset={radialPreset({ ringGap: 120 })} selected="kit" style={{ height: 420 }} />`,
        },
        {
            name: "Movable nodes",
            description: "Off by default. Drag a node, or select one and press Alt + an arrow key (add Shift for bigger steps); Escape puts it back. `onNodeMove` is called once, when the move ends. Store the position as `fixed` and nothing else in the graph moves. An agent moves nodes under the same rules with `moveNode`.",
            render: () => <Movable />,
            code: `const [data, setData] = useState(initialData);
const view = useRef<GraphViewHandle>(null);

<GraphView
    ref={view}
    data={data}
    nodesMovable={(node) => node.id !== "release"} // or true for every node
    onNodeMove={(id, { x, y }, { source }) =>
        setData((current) => ({
            ...current,
            nodes: current.nodes.map((node) => (node.id === id ? { ...node, x, y, fixed: true } : node)),
        }))
    }
    style={{ height: 360 }}
/>;

// An agent, under the same rules. Returns false for a node it may not move.
view.current?.moveNode("test", { x: 40, y: -30 }, { source: "agent" });`,
        },
    ],
    props: [
        { name: "data", type: "GraphData", required: true, description: "`{ nodes, links }` as plain JSON. A new object means a new graph (the layout restarts), so memoise it. Storing a finished move is the exception: the layout keeps running." },
        { name: "preset", type: `"network" | "radial" | "hierarchy" | "clustered" | GraphPreset2D`, default: `"network"`, description: "A ready-made view. `layout`, `renderers`, `clusters` and friends override that piece of it." },
        { name: "theme", type: `"light" | "dark" | "auto" | GraphThemeInput`, default: `"auto"`, description: "Base theme or overrides (`typeColors`, `palette`, `background`, …). Auto follows a `.dark` ancestor, else the system." },
        { name: "selected", type: "string | null", default: "—", description: "Controlled selection; pair with `onSelectedChange(id, { source })`. `defaultSelected` for uncontrolled." },
        { name: "hovered", type: "string | null", default: "—", description: "Controlled hover; pair with `onHoveredChange`." },
        { name: "focused", type: "string | null", default: "—", description: "The keyboard / gamepad cursor, distinct from the selection; pair with `onFocusedChange`." },
        { name: "search", type: "string", default: "—", description: "Highlights matching nodes; `onSearchResults(ids)` reports them." },
        { name: "camera", type: "Camera2D", default: "—", description: "Controlled camera; pair with `onCameraChange`." },
        { name: "layout", type: "GraphLayout", default: "preset's", description: "A layout function or stepper: `forceLayout()`, `radialLayout()`, `hierarchyLayout()`, `workerLayout(...)` or your own." },
        { name: "renderers", type: "GraphRenderers2D", default: "preset's", description: "Per-part canvas callbacks: `node`, `link`, `cluster`, `background`." },
        { name: "controls", type: "ComponentType<GraphControlsProps>", default: "—", description: "An overlay in the view's corner. `GraphViewControls` from `/controls` (opt-in, built from react-fancy) clears the selection and switches layers, links and motion." },
        { name: "layers", type: "Partial<Record<string, boolean>>", default: "preset's", description: "Controlled layer visibility (`links`, `labels`, `clusters`, `background`, …); pair with `onLayersChange`. `defaultLayers` for uncontrolled." },
        { name: "neighborhood", type: "boolean", default: "false", description: "Dim everything but the focused node and its neighbours." },
        { name: "linkVisibility", type: `"all" | "focus" | "none"`, default: `"all"`, description: "Which links draw." },
        { name: "nodesMovable", type: "boolean | (node) => boolean", default: "false", description: "Lets people and agents move nodes by drag, Alt + arrow keys or `moveNode`." },
        { name: "onNodeMove", type: "(id, { x, y }, { source }) => void", default: "—", description: "Called once when a move ends, never during it or after Escape. Store the position as `fixed: true, x, y` to keep it." },
        { name: "nodeMoveStep / nodeMoveLargeStep", type: "number", default: "10 / 50", description: "Graph units per Alt + arrow, and per Alt + Shift + arrow." },
        { name: "nodeMoveMargin", type: "number", default: "24", description: "How far a dragged node stays inside the frame, in CSS px." },
        { name: "limits", type: "Partial<GraphLimits>", default: "DEFAULT_LIMITS", description: "Every limit is a prop: maxNodes, maxLinks, maxLabels, pickRadius, minZoom, maxZoom, …" },
        { name: "width / height", type: "number", default: "container", description: "Explicit size; otherwise the view fills its container, which needs a height." },
        { name: "ref", type: "Ref<GraphViewHandle>", default: "—", description: "`select`, `moveNode`, `flyTo`, `fit`, `reset`, `pick`, `getState`, `stepFocus`, `pan`, `zoom`, …" },
    ],
    notes: (
        <p className="text-xs text-zinc-600 dark:text-zinc-300">
            <strong>Stable handles:</strong> the root is <code>[data-fancy-graph]</code> with <code>data-fancy-graph-preset</code>,{" "}
            <code>-theme</code>, <code>-node-count</code>, <code>-selected</code> and <code>-focused</code>; labels are{" "}
            <code>[data-fancy-graph-label=&quot;&lt;id&gt;&quot;]</code>. Labels go in as text and are never parsed as markup. Not
            SSR-rendering: in Inertia, mount it client-only.
        </p>
    ),
};
