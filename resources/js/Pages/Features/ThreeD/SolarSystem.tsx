import { Card, Heading, Skeleton, Table, Text } from "@particle-academy/react-fancy";
import { clientOnly } from "@/lib/clientOnly";
import { ACCESSED, BODIES, BODY_IDS, PROVENANCE, SOURCES } from "@/lib/solar-system";
import { DemoFrame } from "../shared/DemoFrame";
import { FeatureCta } from "../shared/FeatureCta";
import { FeatureHero } from "../shared/FeatureHero";
import { FeatureShell } from "../shared/FeatureShell";
import { FeatureTour } from "../shared/FeatureTour";
import type { FeaturePageProps } from "../shared/types";
import { SOURCE_IDS, sourceNumber } from "./solarSources";

/**
 * /features/3d/solar-system: the real solar system as a fancy-graph cosmos,
 * a knowledge graph you can fly through. Listed under the 3D Feature and, as
 * its knowledge-graph example, the AI Feature.
 *
 * The sky is client-only (WebGL). Everything else, the sources included, is
 * plain markup from the data module, so it renders on the server too.
 */
const SolarSystemView = clientOnly(() => import("./SolarSystemView"), SkyFallback);

function SkyFallback() {
    return <Skeleton className="h-[640px] w-full rounded-lg" />;
}

const COUNT = (kind: string) => BODY_IDS.filter((id) => BODIES[id].kind === kind).length;

export default function SolarSystemPage({ feature }: FeaturePageProps) {
    const moons = COUNT("moon");
    const comets = COUNT("comet");

    return (
        <FeatureShell feature={feature} current="Solar system">
            <FeatureHero
                feature={feature}
                eyebrow="A knowledge graph you can fly through"
                title="The solar system, right now"
                lede={`The Sun, the eight planets, Pluto, Ceres, ${moons} major moons and ${comets} periodic comets, each where it is at this moment, computed in your browser from published orbital elements. Every body is a node, every orbit a relation, and every fact on a card names its source.`}
                languages={["TypeScript"]}
            />

            <DemoFrame
                label="The sky right now"
                id="solar-system"
                caption="Click a body to fly to it, light its orbit and open its card. Play time forward, drag the scrubber a century either way, or press Now to come back. The overlay in the corner switches the orbit paths, the comet tails, and the families as constellations: the terrestrial planets, the gas giants, the ice giants, the dwarf planets and more."
            >
                <SolarSystemView />
            </DemoFrame>

            <FeatureTour
                title="How it is built"
                items={[
                    {
                        icon: "orbit",
                        title: "Positions from the elements",
                        body: "Each planet's place comes from JPL's Keplerian elements, Kepler's equation solved locally; Ceres, Pluto and the comets from JPL Small-Body Database orbits; the moons from JPL mean elements anchored to Horizons. No request leaves the page.",
                    },
                    {
                        icon: "waypoints",
                        title: "Orbits place everything",
                        body: "The cosmos preset reads one relation, orbits, as gravity: moons round their planet, everything else round the Sun. Each body's real orbit path is drawn, and lights up when you select it. Families are constellations you switch on from the overlay.",
                    },
                    {
                        icon: "palette",
                        title: "Every look is data",
                        body: "Skins, atmospheres and rings are fields on each node (cosmos.skin, atmosphere, rings), drawn by fancy-graph's procedural shaders. No image is bundled.",
                    },
                    {
                        icon: "ruler",
                        title: "Real directions, compressed lengths",
                        body: "Distance from the Sun is drawn as its square root and each radius as its 0.35 power, so a 1.7 km comet nucleus and the Sun fit one view. Every direction is the real one.",
                    },
                    {
                        icon: "sparkles",
                        title: "Tails that point away from the Sun",
                        body: "A comet is an arrival in the cosmos comet lens: its tail grows as it nears the Sun and fades past 5 au, and it streams away from the Sun, as a real tail does.",
                    },
                    {
                        icon: "clock",
                        title: "Any instant, the same sky",
                        body: "skyAt(instant) is pure: the same moment always gives the same sky, so scrubbing back to a date shows exactly what it showed before.",
                    },
                ]}
            />

            <section className="feature-section solar-provenance" aria-labelledby="solar-provenance" data-solar-provenance="">
                <Heading as="h2" size="2xl" weight="bold" id="solar-provenance">
                    Where the data comes from
                </Heading>
                <Text as="p" size="sm" color="muted">
                    Every source below was read on {ACCESSED}. NASA and JPL data are published for public use; the IAU rotation values are as NASA NAIF distributes them.
                </Text>

                <Card variant="outlined" className="solar-provenance__card">
                    <Card.Body>
                        <ol className="solar-sources">
                            {SOURCE_IDS.map((id) => (
                                <li key={id} id={`source-${id}`} value={sourceNumber(id)} data-solar-source={id}>
                                    <Text as="span" size="sm">
                                        <a href={SOURCES[id].url} target="_blank" rel="noopener noreferrer">
                                            {SOURCES[id].title}
                                        </a>
                                        . {SOURCES[id].publisher}.{" "}
                                        <Text as="span" size="sm" color="muted">
                                            Supplies {SOURCES[id].supplies}.
                                        </Text>
                                    </Text>
                                </li>
                            ))}
                        </ol>
                    </Card.Body>
                </Card>

                <Heading as="h3" size="lg" weight="semibold">
                    Each body&apos;s orbit
                </Heading>
                <div className="solar-provenance__table">
                    <Table>
                        <Table.Head>
                            <Table.Row>
                                <Table.Cell header>Body</Table.Cell>
                                <Table.Cell header>Orbit from</Table.Cell>
                                <Table.Cell header>Epoch</Table.Cell>
                                <Table.Cell header>Method</Table.Cell>
                            </Table.Row>
                        </Table.Head>
                        <Table.Body>
                            {PROVENANCE.map((row) => (
                                <Table.Row key={row.body} data-solar-provenance-row={row.body}>
                                    <Table.Cell>{BODIES[row.body].name}</Table.Cell>
                                    <Table.Cell>
                                        {row.orbitSource ? (
                                            <a href={`#source-${row.orbitSource}`}>
                                                [{sourceNumber(row.orbitSource)}] {SOURCES[row.orbitSource].publisher}
                                            </a>
                                        ) : (
                                            "The origin"
                                        )}
                                    </Table.Cell>
                                    <Table.Cell>{row.epoch}</Table.Cell>
                                    <Table.Cell>{row.method}</Table.Cell>
                                </Table.Row>
                            ))}
                        </Table.Body>
                    </Table>
                </div>
            </section>

            <FeatureCta
                title="Map your own knowledge the same way"
                body="The solar system is one graph. The cosmos preset takes any nodes and links: say which relation is gravity, and the rest is light."
                primary={{ label: "GraphView3D", href: "/packages/fancy-graph/graph-view-3d" }}
                secondary={{ label: "The 3D Feature", href: "/features/3d" }}
            />
        </FeatureShell>
    );
}
