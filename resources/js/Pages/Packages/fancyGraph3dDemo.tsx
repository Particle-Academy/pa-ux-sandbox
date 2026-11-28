import { useState } from "react";
import { Select } from "@particle-academy/react-fancy";
import { GraphView3D, type GraphPreset3DId } from "@particle-academy/fancy-graph/three";
import { KIT_GRAPH_COUNTS, LINK_OPTIONS, TYPE_OPTIONS, kitGraphData, type KitGraphType, type KitLinkKind } from "./fancyGraphFixtures";
import { GraphSelection, KitGraphControls } from "./fancyGraphDemo";

/**
 * The fancy-graph 3D demo: `<GraphView3D>` from the `/three` subpath, on a
 * fancy-3d-three Stage, over the same dependency map the 2D demo draws. Its own
 * module so three.js loads only when a 3D view is actually opened.
 *
 * It opens as a cosmos (fancy-graph 0.3.0: a galaxy per type, each with a core,
 * its shape derived from its members and their links), so the map's groups or
 * languages read as galaxies. The 3D view keeps a dark clear colour in every
 * theme: the cosmos preset is light on black, and the other two read the same
 * way.
 */
export const PRESETS_3D: Array<{ value: GraphPreset3DId; label: string }> = [
    { value: "network", label: "Network (spheres and lines)" },
    { value: "cosmos", label: "Cosmos (a galaxy per type)" },
    { value: "layered", label: "Layered (a plane per type)" },
];

export default function FancyGraph3DDemo({ initialPreset = "cosmos" }: { initialPreset?: GraphPreset3DId }) {
    const [preset, setPreset] = useState<GraphPreset3DId>(initialPreset);
    const [type, setType] = useState<KitGraphType>("group");
    const [links, setLinks] = useState<KitLinkKind>("all");
    const [selected, setSelected] = useState<string | null>("fancy-graph");

    return (
        <div className="w-full space-y-3" data-graph-demo="3d">
            <div className="grid gap-3 sm:grid-cols-3">
                <Select
                    label="3D preset"
                    list={PRESETS_3D}
                    value={preset}
                    onValueChange={(value) => setPreset(value as GraphPreset3DId)}
                    data-graph-demo-preset=""
                />
                <Select
                    label="Type by"
                    list={TYPE_OPTIONS}
                    value={type}
                    onValueChange={(value) => setType(value as KitGraphType)}
                    data-graph-demo-type=""
                />
                <Select
                    label="Links"
                    list={LINK_OPTIONS}
                    value={links}
                    onValueChange={(value) => setLinks(value as KitLinkKind)}
                    data-graph-demo-links=""
                />
            </div>
            <GraphView3D
                data={kitGraphData(type, links)}
                preset={preset}
                theme="dark"
                selected={selected}
                onSelectedChange={(id) => setSelected(id)}
                controls={KitGraphControls}
                aria-label={`Dependency map of the Fancy Dev Kit in 3D: ${KIT_GRAPH_COUNTS.packages} packages`}
                style={{ height: 480, width: "100%", borderRadius: 8 }}
            />
            <GraphSelection selected={selected} matches={null} />
        </div>
    );
}
