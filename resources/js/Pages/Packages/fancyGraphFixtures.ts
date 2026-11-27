import type { GraphData } from "@particle-academy/fancy-graph";

/**
 * The fancy-graph demos' fixture: a small knowledge graph of this kit itself.
 *
 * Plain JSON, the shape a consumer passes: `group` is the node's type (it picks
 * the colour, the clusters and the 3D layers), `kind` is the link's predicate.
 * The links point from the kit down to its families, packages and engines, so
 * the hierarchy preset has one root to hang the tree from.
 *
 * Module-level and never rebuilt: a new `data` object restarts the layout.
 */
const NODES: Array<[id: string, label: string, group: string]> = [
    ["kit", "Fancy Dev Kit", "kit"],
    ["core", "Fancy Core", "family"],
    ["surfaces", "Human+ surfaces", "family"],
    ["documents", "Documents", "family"],
    ["threed", "3D", "family"],
    ["react-fancy", "react-fancy", "package"],
    ["fancy-inertia", "fancy-inertia", "package"],
    ["fancy-query", "fancy-query", "package"],
    ["agent-integrations", "agent-integrations", "package"],
    ["fancy-flow", "fancy-flow", "package"],
    ["fancy-sheets", "fancy-sheets", "package"],
    ["fancy-whiteboard", "fancy-whiteboard", "package"],
    ["fancy-code", "fancy-code", "package"],
    ["holy-sheet", "holy-sheet", "package"],
    ["dark-slide", "dark-slide", "package"],
    ["last-word", "last-word", "package"],
    ["fancy-3d", "fancy-3d", "package"],
    ["fancy-3d-three", "fancy-3d-three", "package"],
    ["fancy-3d-babylon", "fancy-3d-babylon", "package"],
    ["fancy-graph", "fancy-graph", "package"],
    ["three", "three.js", "engine"],
    ["babylon", "Babylon.js", "engine"],
    ["mcp", "MCP bridges", "concept"],
    ["presence", "Agent presence", "concept"],
    ["xlsx", "xlsx", "format"],
    ["pptx", "pptx", "format"],
    ["docx", "docx", "format"],
];

const LINKS: Array<[source: string, target: string, kind: string]> = [
    ["kit", "core", "has family"],
    ["kit", "surfaces", "has family"],
    ["kit", "documents", "has family"],
    ["kit", "threed", "has family"],
    ["core", "react-fancy", "includes"],
    ["core", "fancy-inertia", "includes"],
    ["core", "fancy-query", "includes"],
    ["core", "agent-integrations", "includes"],
    ["surfaces", "fancy-flow", "includes"],
    ["surfaces", "fancy-sheets", "includes"],
    ["surfaces", "fancy-whiteboard", "includes"],
    ["surfaces", "fancy-code", "includes"],
    ["documents", "holy-sheet", "includes"],
    ["documents", "dark-slide", "includes"],
    ["documents", "last-word", "includes"],
    ["threed", "fancy-3d", "includes"],
    ["threed", "fancy-3d-three", "includes"],
    ["threed", "fancy-3d-babylon", "includes"],
    ["threed", "fancy-graph", "includes"],
    ["fancy-3d-three", "three", "renders with"],
    ["fancy-3d-babylon", "babylon", "renders with"],
    ["agent-integrations", "mcp", "provides"],
    ["agent-integrations", "presence", "provides"],
    ["holy-sheet", "xlsx", "writes"],
    ["dark-slide", "pptx", "writes"],
    ["last-word", "docx", "writes"],
    // Cross-links: what makes it a graph rather than a tree.
    ["fancy-graph", "fancy-3d-three", "3D view on"],
    ["fancy-sheets", "react-fancy", "built on"],
    ["fancy-flow", "react-fancy", "built on"],
    ["fancy-whiteboard", "mcp", "bridged by"],
    ["fancy-flow", "mcp", "bridged by"],
    ["fancy-sheets", "mcp", "bridged by"],
    ["fancy-code", "mcp", "bridged by"],
    ["fancy-3d", "mcp", "bridged by"],
    ["fancy-sheets", "xlsx", "exports"],
];

export const KIT_GRAPH: GraphData = {
    nodes: NODES.map(([id, label, group]) => ({ id, label, group })),
    links: LINKS.map(([source, target, kind]) => ({ source, target, kind })),
};

/** A node's label, for the "selected" readout. */
export function kitGraphLabel(id: string | null): string | null {
    if (id === null) {
        return null;
    }

    return NODES.find(([nodeId]) => nodeId === id)?.[1] ?? id;
}
