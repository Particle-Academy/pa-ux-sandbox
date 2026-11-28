import { SceneView } from "@particle-academy/fancy-3d-three/react";
import { domAdapter } from "@particle-academy/fancy-3d/dom";
import type { EngineSceneProps } from "./engineProps";

/**
 * The demo scene on three.js, through fancy-3d-three's `<SceneView>`: the same
 * theme, scale, layout and front-on framing as the DOM view, all from the
 * fancy-3d core. The KPI is mounted live (real React on a Monitor); the rest
 * are painted Card3D meshes. Mirrors BabylonScene.tsx with the import swapped.
 *
 * Loaded on demand, so `three` is only fetched by a visitor who picks it.
 */
export default function ThreeScene({ scene, yaw }: EngineSceneProps) {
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
