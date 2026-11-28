import { SceneView } from "@particle-academy/fancy-3d-babylon/react";
import { domAdapter } from "@particle-academy/fancy-3d/dom";
import type { EngineSceneProps } from "./engineProps";

/**
 * The demo scene on Babylon.js, through fancy-3d-babylon's `<SceneView>`: the
 * same theme, scale, layout and front-on framing as the DOM view, all from the
 * fancy-3d core (the adapter handles Babylon's left-handed axes itself). The
 * KPI is mounted live (real React on a Monitor); the rest are painted Card3D
 * meshes.
 *
 * Loaded on demand, so @babylonjs/core is only fetched by a visitor who picks
 * this engine.
 */
export default function BabylonScene({ scene, yaw }: EngineSceneProps) {
    return (
        <SceneView
            scene={scene}
            yaw={yaw}
            background="transparent"
            showGrid
            className="threed-stage"
            live={(node) => (node.widget.kind === "kpi" ? domAdapter.render(node.widget, { nodeId: node.id, selected: false }) : null)}
        />
    );
}
