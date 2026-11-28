import { useMemo, useState, type ReactNode } from "react";
import { Select } from "@particle-academy/react-fancy";
import { GraphView3D, cosmosPreset, type GraphPreset3D, type GraphPreset3DId } from "@particle-academy/fancy-graph/three";
import {
    GALAXY_OPTIONS,
    KIT_GRAPH_COUNTS,
    LINK_OPTIONS,
    RECENT_RELEASE_DAYS,
    TYPE_OPTIONS,
    kitCosmos,
    kitCosmosData,
    kitGraphData,
    type KitGalaxyField,
    type KitGraphType,
    type KitLinkKind,
} from "./fancyGraphFixtures";
import { GraphSelection, KitGraphControls } from "./fancyGraphDemo";

/**
 * The fancy-graph 3D demo: `<GraphView3D>` from the `/three` subpath, on a
 * fancy-3d-three Stage, over the same dependency map the 2D demo draws. Its own
 * module so three.js loads only when a 3D view is actually opened.
 *
 * It opens as a cosmos (fancy-graph 0.4.0) that reads as a universe: a spiral
 * galaxy per catalogue group (or Feature, or language: the "Galaxies by"
 * picker re-forms them), every package a star with its ports and adapters in
 * orbit, language as the colour, dependencies as light for the selection, and
 * a comet tail on every package released in the last two weeks
 * (`kitCosmos`, `kitCosmosData`). The network and layered presets keep the
 * "Type by" grouping. The 3D view keeps a dark clear colour in every theme.
 */
export const PRESETS_3D: Array<{ value: GraphPreset3DId; label: string }> = [
    { value: "network", label: "Network (spheres and lines)" },
    { value: "cosmos", label: "Cosmos (a galaxy per group)" },
    { value: "layered", label: "Layered (a plane per type)" },
];

/** The cosmos with its orbit rings drawn faintly; the selection's stay bright. */
const COSMOS: GraphPreset3D = cosmosPreset({ orbits: { alpha: { normal: 0.05, active: 0.4, dimmed: 0.015 } } });
const COSMOS_LAYERS = { orbits: true, constellations: false };

/**
 * Where the selection readout renders. fancy-graph 0.5.0 adds GraphView3D's
 * `overlay` prop, and only what renders inside it comes along into full
 * screen. On 0.4.x there is no such prop, so this is false and the readout
 * sits under the view; once 0.5.0 is installed, setting it to true is the one
 * change that moves it in.
 */
const SELECTION_IN_OVERLAY = false;

function overlayProps(content: ReactNode): Record<string, unknown> {
    return SELECTION_IN_OVERLAY ? { overlay: <div className="kit-graph-overlay">{content}</div> } : {};
}

export default function FancyGraph3DDemo({ initialPreset = "cosmos" }: { initialPreset?: GraphPreset3DId }) {
    const [preset, setPreset] = useState<GraphPreset3DId>(initialPreset);
    const [type, setType] = useState<KitGraphType>("group");
    const [galaxies, setGalaxies] = useState<KitGalaxyField>("catalogue");
    const [links, setLinks] = useState<KitLinkKind>("all");
    const [selected, setSelected] = useState<string | null>(null);
    const cosmos = preset === "cosmos";
    const lenses = useMemo(() => kitCosmos(galaxies), [galaxies]);

    return (
        <div className="w-full space-y-3" data-graph-demo="3d" data-graph-demo-galaxies={cosmos ? galaxies : undefined}>
            <div className="grid gap-3 sm:grid-cols-3">
                <Select label="3D preset" list={PRESETS_3D} value={preset} onValueChange={(value) => setPreset(value as GraphPreset3DId)} data-graph-demo-preset="" />
                {cosmos ? (
                    <Select label="Galaxies by" list={GALAXY_OPTIONS} value={galaxies} onValueChange={(value) => setGalaxies(value as KitGalaxyField)} data-graph-demo-type="" />
                ) : (
                    <Select label="Type by" list={TYPE_OPTIONS} value={type} onValueChange={(value) => setType(value as KitGraphType)} data-graph-demo-type="" />
                )}
                <Select label="Links" list={LINK_OPTIONS} value={links} onValueChange={(value) => setLinks(value as KitLinkKind)} data-graph-demo-links="" />
            </div>
            <GraphView3D
                data={cosmos ? kitCosmosData(links) : kitGraphData(type, links)}
                preset={cosmos ? COSMOS : preset}
                cosmos={cosmos ? lenses : undefined}
                defaultLayers={COSMOS_LAYERS}
                theme="dark"
                selected={selected}
                onSelectedChange={(id) => setSelected(id)}
                controls={KitGraphControls}
                {...overlayProps(<GraphSelection selected={selected} matches={null} />)}
                aria-label={`Dependency map of the Fancy Dev Kit in 3D: ${KIT_GRAPH_COUNTS.packages} packages${cosmos ? `, a galaxy per ${GALAXY_OPTIONS.find((o) => o.value === galaxies)?.label.toLowerCase()}, each package a star with its ports in orbit, and a comet for each release in the last ${RECENT_RELEASE_DAYS} days` : ""}`}
                style={{ height: 520, width: "100%", borderRadius: 8 }}
            />
            {!SELECTION_IN_OVERLAY && <GraphSelection selected={selected} matches={null} />}
        </div>
    );
}
