import type { ChartSpec, KpiSpec, ProfileSpec, Scene, SceneNode } from "@particle-academy/fancy-3d";

/**
 * The 3D demo's one scene: plain fancy-3d `Scene` JSON, owned by the page and
 * handed to whichever renderer is selected. Every edit goes through a pure
 * function here, so the renderers only ever read.
 */

export type Engine = "dom" | "babylon" | "three";

export const SEED_SCENE: Scene = {
    nodes: [
        {
            id: "revenue",
            position: { x: 0, y: 40 },
            size: { w: 240, h: 150 },
            widget: { kind: "kpi", label: "Revenue", value: "$48.2k", delta: "+12.4%", trend: "up" },
        },
        {
            id: "signups",
            position: { x: 300, y: 0 },
            size: { w: 300, h: 220 },
            widget: { kind: "chart", title: "Signups", variant: "area", series: [3, 7, 5, 9, 12, 10, 15, 14, 18], color: "#8b5cf6" },
        },
        {
            id: "owner",
            position: { x: 660, y: 40 },
            size: { w: 240, h: 150 },
            widget: { kind: "profile", name: "Ava Wu", role: "Admin", initials: "AW", status: "online" },
        },
    ],
    edges: [],
};

function updateWidget<K extends SceneNode["widget"]["kind"]>(
    scene: Scene,
    kind: K,
    patch: (widget: Extract<SceneNode["widget"], { kind: K }>) => Extract<SceneNode["widget"], { kind: K }>,
): Scene {
    return {
        ...scene,
        nodes: scene.nodes.map((node) =>
            node.widget.kind === kind ? { ...node, widget: patch(node.widget as Extract<SceneNode["widget"], { kind: K }>) } : node,
        ),
    };
}

export function setKpiValue(scene: Scene, value: string): Scene {
    return updateWidget(scene, "kpi", (w: KpiSpec) => ({ ...w, value }));
}

export function setChartVariant(scene: Scene, variant: ChartSpec["variant"]): Scene {
    return updateWidget(scene, "chart", (w: ChartSpec) => ({ ...w, variant }));
}

export function setProfileStatus(scene: Scene, status: NonNullable<ProfileSpec["status"]>): Scene {
    return updateWidget(scene, "profile", (w: ProfileSpec) => ({ ...w, status }));
}

export function moveNode(scene: Scene, id: string, x: number, y: number): Scene {
    return {
        ...scene,
        nodes: scene.nodes.map((node) => (node.id === id ? { ...node, position: { ...node.position, x: Math.round(x), y: Math.round(y) } } : node)),
    };
}

/** A node with no `size` takes the same box fancy-3d's core gives it. */
const DEFAULT_BOX = { w: 240, h: 150 };

/**
 * The box a node occupies, from its Scene `size`. The DOM view sizes each node
 * with this, so it lays out exactly the boxes the WebGL renderers place, instead
 * of a CSS width plus whatever height its content happens to take.
 */
export function nodeBox(node: Pick<SceneNode, "size">): { width: number; height: number } {
    const { w, h } = node.size ?? DEFAULT_BOX;
    return { width: w, height: h };
}

/**
 * Can this browser give us a WebGL context? Asked once, by creating a
 * throwaway canvas: a GPU-less machine, a blocklisted driver or a privacy
 * setting all answer "no" here, and the demo stays on the DOM renderer.
 */
export function hasWebGL(doc: Document | undefined = typeof document === "undefined" ? undefined : document): boolean {
    if (!doc) return false;
    try {
        const canvas = doc.createElement("canvas");
        const gl = canvas.getContext("webgl2") ?? canvas.getContext("webgl");
        return gl !== null && gl !== undefined;
    } catch {
        return false;
    }
}

/** The engine to show: a WebGL engine without WebGL is never chosen. */
export function resolveEngine(requested: Engine, webgl: boolean): Engine {
    return requested !== "dom" && !webgl ? "dom" : requested;
}
