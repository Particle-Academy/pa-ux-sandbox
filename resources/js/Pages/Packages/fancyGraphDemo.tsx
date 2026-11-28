import { useState } from "react";
import { Badge, Button, Input, Select, Text } from "@particle-academy/react-fancy";
import { GraphView, type GraphControlsProps, type GraphPreset2DId, type GraphThemeInput } from "@particle-academy/fancy-graph";
import { GraphViewControls } from "@particle-academy/fancy-graph/controls";
import { KIT_GRAPH_COUNTS, LINK_OPTIONS, TYPE_OPTIONS, kitGraphData, kitGraphNode, type KitGraphType, type KitLinkKind } from "./fancyGraphFixtures";

/**
 * The fancy-graph 2D demo: one `<GraphView>` over the kit's own dependency map
 * (every catalogue package, every dependency between two of them, from the
 * published manifests), with its preset, type, link kind, theme, search and
 * selection driven from react-fancy controls. Everything here is a controlled
 * prop, which is the point: an agent's bridge would drive the same props. The
 * overlay in the corner is fancy-graph's own opt-in `GraphViewControls`
 * (0.2.0+, `/controls`): clear the selection, switch layers, links and motion.
 *
 * Browser-only (it draws on a canvas), so ComponentDemo loads it through
 * `clientOnly`.
 */
export const PRESETS_2D: Array<{ value: GraphPreset2DId; label: string }> = [
    { value: "network", label: "Network (force-directed)" },
    { value: "radial", label: "Radial (ego view)" },
    { value: "hierarchy", label: "Hierarchy (tree)" },
    { value: "clustered", label: "Clustered (by type)" },
];

export const THEMES: Array<{ value: "auto" | "light" | "dark"; label: string }> = [
    { value: "auto", label: "Auto (follow the site)" },
    { value: "light", label: "Light" },
    { value: "dark", label: "Dark" },
];

/**
 * fancy-graph's overlay in the site's violet (0.2.1 `color`, react-fancy's own
 * accent prop). Module-level, so the `controls` slot gets one stable component.
 */
export function KitGraphControls(props: GraphControlsProps) {
    return <GraphViewControls {...props} color="violet" />;
}

/** The selected package: its name, version, and a link to its page. */
export function GraphSelection({ selected, matches }: { selected: string | null; matches: number | null }) {
    const node = kitGraphNode(selected);

    return (
        <div className="flex flex-wrap items-center gap-2" data-graph-demo-readout="">
            <Text size="sm" color="muted">
                Selected:
            </Text>
            <Badge color={node ? "violet" : "zinc"} data-graph-demo-selected={node?.id ?? ""}>
                {node ? node.label : "nothing (click a node)"}
            </Badge>
            {node?.version && (
                <Text size="sm" color="muted">
                    {node.version}
                </Text>
            )}
            {node && (
                <Button href={`/packages/${node.id}`} size="sm" variant="ghost" iconTrailing="arrow-right" data-graph-demo-package-link="">
                    Open {node.label}
                </Button>
            )}
            {matches !== null && (
                <Badge color="amber" variant="outline">
                    {matches} match{matches === 1 ? "" : "es"}
                </Badge>
            )}
        </div>
    );
}

export default function FancyGraph2DDemo({ initialPreset = "network" }: { initialPreset?: GraphPreset2DId }) {
    const [preset, setPreset] = useState<GraphPreset2DId>(initialPreset);
    const [type, setType] = useState<KitGraphType>("group");
    const [links, setLinks] = useState<KitLinkKind>("all");
    const [theme, setTheme] = useState<"auto" | "light" | "dark">("auto");
    const [selected, setSelected] = useState<string | null>("fancy-graph");
    const [search, setSearch] = useState("");
    const [matches, setMatches] = useState<string[]>([]);

    return (
        <div className="w-full space-y-3" data-graph-demo="2d">
            <div className="grid gap-3 sm:grid-cols-3 lg:grid-cols-5">
                <Select
                    label="Preset"
                    list={PRESETS_2D}
                    value={preset}
                    onValueChange={(value) => setPreset(value as GraphPreset2DId)}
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
                <Select
                    label="Theme"
                    list={THEMES}
                    value={theme}
                    onValueChange={(value) => setTheme(value as "auto" | "light" | "dark")}
                />
                <Input label="Search" placeholder="e.g. sheet" value={search} onValueChange={setSearch} />
            </div>
            <GraphView
                data={kitGraphData(type, links)}
                preset={preset}
                theme={theme as GraphThemeInput}
                selected={selected}
                onSelectedChange={(id) => setSelected(id)}
                search={search}
                onSearchResults={setMatches}
                controls={KitGraphControls}
                aria-label={`Dependency map of the Fancy Dev Kit: ${KIT_GRAPH_COUNTS.packages} packages`}
                style={{ height: 480, width: "100%", borderRadius: 8, overflow: "hidden" }}
            />
            <GraphSelection selected={selected} matches={search === "" ? null : matches.length} />
        </div>
    );
}
