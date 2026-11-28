import * as threeModule from "@particle-academy/fancy-3d-three/three";
import type { CosmosMeta, GraphLayer3D, LayerContext3D, LayerFrame3D } from "@particle-academy/fancy-graph/three";
import { BODIES, type OrbitPath } from "@/lib/solar-system";
import { offsetBasis } from "@/lib/solar-system/basis";

/**
 * The solar system's orbit paths, in the cosmos's `orbits` layer: each
 * planet's real path round the Sun, each moon's round its planet, and the
 * comets' long ellipses. fancy-graph's own orbit rings are for bodies the
 * layout orbits, and every body here is pinned where the ephemeris puts it,
 * so this layer takes their place.
 *
 * A path is drawn in offset space and placed with the layout's own offset
 * map (`offsetBasis`) at its parent's LIVE position, so a moon's path rides
 * with its planet while the view flies. The selected, hovered or focused
 * body's own path is lit.
 */

/**
 * The slice of three this file touches. `three` ships no types of its own and
 * the showcase does not install @types/three (see ThreeScene.tsx), so name only
 * what is used. fancy-3d-three/three re-exports the Stage's own copy.
 */
interface Disposable {
    dispose(): void;
}
interface LineMaterial extends Disposable {
    opacity: number;
}
interface LineObject {
    name: string;
    matrixAutoUpdate: boolean;
    matrixWorldNeedsUpdate: boolean;
    frustumCulled: boolean;
    renderOrder: number;
    geometry: Disposable;
    matrix: { set(...elements: number[]): unknown };
    removeFromParent(): unknown;
}
interface ThreeSlice {
    BufferGeometry: new () => Disposable & { setAttribute(name: string, attribute: unknown): unknown };
    Float32BufferAttribute: new (array: number[], itemSize: number) => unknown;
    Color: new (css: string) => unknown;
    LineBasicMaterial: new (options: { color: unknown; transparent: boolean; opacity: number; depthWrite: boolean }) => LineMaterial;
    LineLoop: new (geometry: unknown, material: LineMaterial) => LineObject;
}
const THREE = threeModule as unknown as ThreeSlice;

const BASE_ALPHA: Record<string, number> = { planet: 0.32, "dwarf-planet": 0.24, comet: 0.2, moon: 0.26 };
const LIT_ALPHA = 0.95;

export function solarOrbitPaths(paths: OrbitPath[]): GraphLayer3D {
    let lines: { line: LineObject; material: LineMaterial; index: number; parent: number; base: number }[] = [];
    let basis: number[] | null = null;
    return {
        layer: "orbits",
        mount(ctx: LayerContext3D) {
            const meta = ctx.meta as CosmosMeta | undefined;
            basis = meta?.bodies ? offsetBasis(meta, ctx.graph as never) : null;
            lines = [];
            if (!basis) return;
            for (const path of paths) {
                const index = ctx.graph.index.get(path.id);
                const parent = ctx.graph.index.get(path.parent);
                if (index === undefined || parent === undefined) continue;
                const body = BODIES[path.id];
                const geometry = new THREE.BufferGeometry();
                geometry.setAttribute("position", new THREE.Float32BufferAttribute(path.points, 3));
                const base = BASE_ALPHA[body.kind] ?? 0.25;
                const material = new THREE.LineBasicMaterial({ color: new THREE.Color(body.look.color), transparent: true, opacity: base, depthWrite: false });
                const line = new THREE.LineLoop(geometry, material);
                line.name = `solar-orbit:${path.id}`;
                line.matrixAutoUpdate = false;
                line.frustumCulled = false;
                line.renderOrder = ctx.renderOrder;
                (ctx.group as unknown as { add(o: unknown): void }).add(line);
                lines.push({ line, material, index, parent, base });
            }
        },
        update(f: LayerFrame3D) {
            if (!basis) return;
            const b = basis;
            for (const l of lines) {
                const p = l.parent * 3;
                l.line.matrix.set(b[0], b[1], b[2], f.positions[p], b[3], b[4], b[5], f.positions[p + 1], b[6], b[7], b[8], f.positions[p + 2], 0, 0, 0, 1);
                l.line.matrixWorldNeedsUpdate = true;
                const lit = l.index === f.selected || l.index === f.hovered || l.index === f.focused;
                l.material.opacity = lit ? LIT_ALPHA : l.base;
            }
        },
        dispose() {
            for (const l of lines) {
                l.line.removeFromParent();
                l.line.geometry.dispose();
                l.material.dispose();
            }
            lines = [];
        },
    };
}
