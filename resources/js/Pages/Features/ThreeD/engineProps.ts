import type { Scene } from "@particle-academy/fancy-3d";

/** What both WebGL renderers take: the scene, read-only, and a camera swing. */
export type EngineSceneProps = {
    scene: Scene;
    /** Swing the camera around the scene, in radians; positive moves it to the viewer's right. */
    yaw?: number;
};
