import { useRef, useState } from "react";
import { Button } from "@particle-academy/react-fancy";
import { GraphView, type GraphData, type GraphViewHandle } from "@particle-academy/fancy-graph";

/*
 * Movable nodes. The app keeps each finished move by putting it back in the
 * data as a fixed position; the graph takes that as a confirmation, so nothing
 * else moves. "Move Test as an agent" uses the same handle a bridge would.
 */
const START: GraphData = {
    nodes: [
        { id: "plan", label: "Plan", group: "phase", size: 9 },
        { id: "design", label: "Design", group: "phase", size: 9 },
        { id: "build", label: "Build", group: "phase", size: 9 },
        { id: "test", label: "Test", group: "phase", size: 9 },
        { id: "release", label: "Release (locked)", group: "goal", size: 11 },
    ],
    links: [
        { source: "plan", target: "design" },
        { source: "plan", target: "build" },
        { source: "design", target: "build" },
        { source: "build", target: "test" },
        { source: "test", target: "release" },
    ],
};

const movable = (node: { id: string }) => node.id !== "release";

export default function FancyGraphMoveDemo() {
    const [data, setData] = useState(START);
    const [selected, setSelected] = useState<string | null>(null);
    const [last, setLast] = useState("Nothing has moved yet.");
    const view = useRef<GraphViewHandle>(null);

    const moveAsAgent = () => {
        const from = view.current?.positionOf("test");
        if (from) {
            view.current?.moveNode("test", { x: from[0] + 40, y: from[1] - 30 }, { source: "agent" });
        }
    };

    return (
        <div className="space-y-3" data-graph-move-demo>
            <div className="flex flex-wrap items-center gap-2">
                <Button size="sm" onClick={moveAsAgent}>
                    Move Test as an agent
                </Button>
                <span role="status" className="text-sm text-zinc-600 dark:text-zinc-300">
                    {last}
                </span>
            </div>
            <GraphView
                ref={view}
                data={data}
                preset="hierarchy"
                selected={selected}
                onSelectedChange={(id) => setSelected(id)}
                nodesMovable={movable}
                onNodeMove={(id, { x, y }, { source }) => {
                    setData((current) => ({
                        ...current,
                        nodes: current.nodes.map((node) => (node.id === id ? { ...node, x, y, fixed: true } : node)),
                    }));
                    setLast(`${id} moved to ${Math.round(x)}, ${Math.round(y)} by ${source}.`);
                }}
                style={{ height: 360 }}
            />
        </div>
    );
}
