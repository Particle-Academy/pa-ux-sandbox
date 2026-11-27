import { useState } from "react";
import { Select } from "@particle-academy/react-fancy";
import { GraphView3D, type GraphPreset3DId } from "@particle-academy/fancy-graph/three";
import { KIT_GRAPH } from "./fancyGraphFixtures";
import { GraphSelection, KitGraphControls } from "./fancyGraphDemo";

/**
 * The fancy-graph 3D demo: `<GraphView3D>` from the `/three` subpath, on a
 * fancy-3d-three Stage, over the same graph the 2D demo draws. Its own module
 * so three.js loads only when a 3D view is actually opened.
 *
 * The 3D view keeps a dark clear colour in every theme: the cosmos preset is
 * light on black, and the other two read the same way.
 */
export const PRESETS_3D: Array<{ value: GraphPreset3DId; label: string }> = [
    { value: "network", label: "Network (spheres and lines)" },
    { value: "cosmos", label: "Cosmos (a galaxy per type)" },
    { value: "layered", label: "Layered (a plane per type)" },
];

export default function FancyGraph3DDemo({ initialPreset = "network" }: { initialPreset?: GraphPreset3DId }) {
    const [preset, setPreset] = useState<GraphPreset3DId>(initialPreset);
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
            </div>
            {/*
              Keyed on the preset: fancy-graph 0.1.0 to 0.2.1 swap a 3D preset's
              renderers before its layout has produced the meta they read, so
              switching network -> cosmos in place throws ("reading 'bodies'").
              A fresh mount per preset avoids it until the package fixes it.
            */}
            <GraphView3D
                key={preset}
                data={KIT_GRAPH}
                preset={preset}
                theme="dark"
                selected={selected}
                onSelectedChange={(id) => setSelected(id)}
                controls={KitGraphControls}
                aria-label="Knowledge graph of the Fancy Dev Kit, in 3D"
                style={{ height: 440, width: "100%", borderRadius: 8 }}
            />
            <GraphSelection selected={selected} matches={null} />
        </div>
    );
}
