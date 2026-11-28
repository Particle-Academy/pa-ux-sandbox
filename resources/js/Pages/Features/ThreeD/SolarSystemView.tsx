import { useEffect, useMemo, useRef, useState, type ReactNode } from "react";
import { Badge, Breadcrumbs, Button, Card, Heading, Select, Slider, Text } from "@particle-academy/react-fancy";
import { GraphViewControls } from "@particle-academy/fancy-graph/controls";
import { GraphView3D, cosmosPreset, cosmosRenderers, type GraphBreadcrumb, type GraphControlsProps, type GraphPreset3D } from "@particle-academy/fancy-graph/three";
import { BODIES, BODY_IDS, SOURCES, orbitPaths, skyAt, type Body, type BodyId, type OrbitPath, type Sky, type SolarSystemLenses, type Sourced, type SourceId } from "@/lib/solar-system";
import { withSunwardTails } from "@/lib/solar-system/tails";
import { solarOrbitPaths } from "./solarOrbits";
import { sourceNumber } from "./solarSources";

/**
 * The solar system as a fancy-graph cosmos (0.4.0), at any instant.
 *
 * `skyAt(instant)` gives every body pinned where the published elements put
 * it, with gravity (`orbits`) placing moons round planets and planets round
 * the Sun, and each body's look from its data. It carries NO light links: in
 * a solar system an arc between two planets reads as a path between them.
 * Families are constellations instead, off until switched on in the overlay. The time scrubber rebuilds the sky for the
 * instant shown; the view flies each body from where it was to where it is.
 *
 * The preset is the stock cosmos with three changes, all through fancy-graph's
 * own extension points: the universe does not turn (every position is the
 * ephemeris's), comet tails point away from the Sun (`withSunwardTails`), and
 * the `orbits` layer draws each body's real orbit path (`solarOrbitPaths`),
 * on by default, the focused body's own path lit.
 */

const DAY_MS = 86_400_000;
/** The scrubber reaches a century either side of the moment the page opened. */
const RANGE_DAYS = 36_525;
/** How often playback advances the sky, ms. */
const TICK_MS = 200;

const RATES = [
    { value: "1", label: "1 day per second" },
    { value: "7", label: "1 week per second" },
    { value: "30", label: "1 month per second" },
    { value: "365", label: "1 year per second" },
];

const KIND_LABEL: Record<Body["kind"], string> = { star: "Star", planet: "Planet", "dwarf-planet": "Dwarf planet", moon: "Moon", comet: "Comet" };

const BODY_OPTIONS = BODY_IDS.map((id) => ({ value: id, label: BODIES[id].name }));

/** Name a body once it is a pixel across: the planets are small at the full-system view, and overlap handling keeps the names apart. */
const LIMITS = { labelMinPx: 1 };

const SolarControls = (props: GraphControlsProps) => <GraphViewControls {...props} color="amber" />;

/**
 * The cosmos for this sky: the stock preset, a still universe, sunward tails
 * drawn with the most particles the layer takes, and every name competing by
 * its size on screen, so the planets are named from the first view.
 */
function solarPreset(lenses: SolarSystemLenses, transition: number, paths: OrbitPath[]): GraphPreset3D {
    const options = { ...lenses, galaxyOrbitSpeed: 0, labels: "size" as const, tails: { particles: 128 } };
    const renderers = () => {
        const r = withSunwardTails(cosmosRenderers(options));
        const cluster = r.cluster === undefined ? [] : Array.isArray(r.cluster) ? r.cluster : [r.cluster];
        return { ...r, cluster: [...cluster.filter((layer) => layer.layer !== "orbits"), solarOrbitPaths(paths)] };
    };
    return { ...cosmosPreset(options), transition, renderers };
}

/**
 * Where the breadcrumbs, Fly to and the fact card render. fancy-graph 0.5.0
 * adds GraphView3D's `overlay` prop, and only what renders inside it comes
 * along into full screen. With it true, all three render in the view; false
 * puts them back beside it (the layout fancy-graph 0.4.x needed).
 */
const CHROME_IN_OVERLAY = true;

/** The `overlay` prop when the chrome rides in the view, else nothing. */
function overlayProps(content: ReactNode): Record<string, unknown> {
    return CHROME_IN_OVERLAY ? { overlay: content } : {};
}

/** Orbit paths on, constellations (the families) off until switched on. */
const DEFAULT_LAYERS = { orbits: true, constellations: false };

const dateFormat = new Intl.DateTimeFormat("en-GB", { year: "numeric", month: "long", day: "numeric", hour: "2-digit", minute: "2-digit", timeZone: "UTC", timeZoneName: "short" });
const shortDate = new Intl.DateTimeFormat("en-GB", { year: "numeric", month: "short", day: "numeric", timeZone: "UTC" });

function sci(value: number, unit: string): ReactNode {
    const exp = Math.floor(Math.log10(Math.abs(value)));
    if (exp >= -2 && exp < 6) return `${value.toLocaleString("en-US", { maximumSignificantDigits: 6 })} ${unit}`;
    const mantissa = value / 10 ** exp;
    return (
        <>
            {mantissa.toLocaleString("en-US", { maximumFractionDigits: 3 })} × 10<sup>{exp}</sup> {unit}
        </>
    );
}

const plain = (value: number, unit: string, digits = 4) => `${value.toLocaleString("en-US", { maximumSignificantDigits: digits })} ${unit}`;

function Cite({ source }: { source: SourceId | null }) {
    if (source === null) return null;
    return (
        <sup className="solar-cite">
            <a href={`#source-${source}`} title={SOURCES[source].title}>
                [{sourceNumber(source)}]
            </a>
        </sup>
    );
}

function FactRow({ label, children, source, note }: { label: string; children: ReactNode; source?: SourceId | null; note?: string }) {
    return (
        <div className="solar-fact" data-solar-fact={label}>
            <dt>
                <Text as="span" size="xs" color="muted">
                    {label}
                </Text>
            </dt>
            <dd>
                <Text as="span" size="sm" weight="semibold">
                    {children}
                </Text>
                {source !== undefined && <Cite source={source} />}
                {note && (
                    <Text as="span" size="xs" color="muted" className="solar-fact__note">
                        {note}
                    </Text>
                )}
            </dd>
        </div>
    );
}

function sourced(label: string, fact: Sourced | null, render: (v: number) => ReactNode) {
    return fact === null ? null : (
        <FactRow key={label} label={label} source={fact.source} note={fact.note}>
            {render(fact.value)}
        </FactRow>
    );
}

/** The card for one body: its facts, each citing its source, and where it is at the instant shown. */
export function FactCard({ id, sky }: { id: BodyId; sky: Sky }) {
    const body = BODIES[id];
    const f = body.facts;
    const state = sky.positions[id];
    const node = sky.graph.nodes.find((n) => n.id === id);
    const parent = body.parent ? BODIES[body.parent] : null;
    const perihelion = node?.data.nextPerihelion as string | undefined;
    const lastPerihelion = node?.data.lastPerihelion as string | undefined;
    const cited = [
        ...new Set<SourceId>([
            ...f.summarySources,
            ...[f.massKg, f.radiusKm, f.orbitalPeriodDays, f.rotationHours, f.dayHours].flatMap((x) => (x ? [x.source] : [])),
            ...(f.discovery.source ? [f.discovery.source] : []),
            ...f.missions.map((m) => m.source),
        ]),
    ];

    return (
        <Card variant="outlined" className="solar-card" data-solar-card={id}>
            <Card.Header>
                <div className="solar-card__title">
                    <span className="solar-card__swatch" style={{ background: body.look.color }} aria-hidden />
                    <Heading as="h3" size="xl" weight="bold">
                        {body.name}
                    </Heading>
                    <Badge variant="soft" color="amber">
                        {KIND_LABEL[body.kind]}
                    </Badge>
                </div>
                {parent && (
                    <Text as="p" size="xs" color="muted">
                        Orbits {parent.name}
                    </Text>
                )}
            </Card.Header>
            <Card.Body>
                <Text as="p" size="sm" className="solar-card__summary">
                    {f.summary}
                    {f.summarySources.map((s) => (
                        <Cite key={s} source={s} />
                    ))}
                </Text>
                <dl className="solar-facts">
                    {body.id !== "sun" &&
                        (body.parent === "sun" ? (
                            <FactRow label="From the Sun now">{plain(state.distanceFromSunAu, "au")}</FactRow>
                        ) : (
                            <FactRow label={`From ${parent?.name ?? "its planet"} now`}>{plain(state.distanceFromParentKm, "km", 6)}</FactRow>
                        ))}
                    {sourced("Mass", f.massKg, (v) => sci(v, "kg"))}
                    {sourced("Radius", f.radiusKm, (v) => plain(v, "km", 6))}
                    {sourced("Orbital period", f.orbitalPeriodDays, (v) => (v > 1000 ? `${plain(v / 365.25, "years")} (${plain(v, "days", 6)})` : plain(v, "days", 6)))}
                    {sourced("Rotation", f.rotationHours, (v) => `${plain(v, "hours", 5)}${f.retrogradeRotation ? ", retrograde" : ""}`)}
                    {sourced("Solar day", f.dayHours, (v) => plain(v, "hours", 5))}
                    {lastPerihelion && <FactRow label="Last perihelion">{shortDate.format(new Date(lastPerihelion))}</FactRow>}
                    {perihelion && <FactRow label="Next perihelion">{shortDate.format(new Date(perihelion))}</FactRow>}
                    <FactRow label="Discovery" source={f.discovery.source} note={f.discovery.note}>
                        {f.discovery.by ? `${f.discovery.by}${f.discovery.date ? `, ${f.discovery.date}` : ""}` : "Known since prehistory"}
                    </FactRow>
                </dl>
                {f.missions.length > 0 && (
                    <div className="solar-missions">
                        <Text as="div" size="xs" weight="semibold" color="muted">
                            Missions
                        </Text>
                        <ul>
                            {f.missions.map((m) => (
                                <li key={`${m.name}-${m.date}`}>
                                    <Text as="span" size="sm">
                                        <strong>{m.name}</strong>
                                        {m.date ? ` (${m.date})` : ""}: {m.what}
                                    </Text>
                                    <Cite source={m.source} />
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </Card.Body>
            <Card.Footer>
                <Text as="p" size="xs" color="muted">
                    Sources:{" "}
                    {cited.map((s, i) => (
                        <span key={s}>
                            {i > 0 && "; "}
                            <a href={SOURCES[s].url} target="_blank" rel="noopener noreferrer">
                                [{sourceNumber(s)}] {SOURCES[s].publisher}
                            </a>
                        </span>
                    ))}
                </Text>
            </Card.Footer>
        </Card>
    );
}

export default function SolarSystemView() {
    const origin = useRef(Date.now()).current;
    const [instant, setInstant] = useState(origin);
    const [playing, setPlaying] = useState(false);
    const [rate, setRate] = useState("7");
    const [selected, setSelected] = useState<string | null>(null);
    const [crumbs, setCrumbs] = useState<GraphBreadcrumb[]>([{ id: null, label: "Universe" }]);

    const sky = useMemo(() => skyAt(instant, { light: false }), [instant]);
    const paths = useMemo(() => orbitPaths(instant), [instant]);
    const lensKey = JSON.stringify(sky.lenses);
    // eslint-disable-next-line react-hooks/exhaustive-deps
    const preset = useMemo(() => solarPreset(sky.lenses, playing ? TICK_MS / 1000 : 1.2, paths), [lensKey, playing, paths]);

    useEffect(() => {
        if (!playing) return;
        const step = Number(rate) * DAY_MS * (TICK_MS / 1000);
        const timer = window.setInterval(() => {
            setInstant((t) => {
                const next = t + step;
                if (next > origin + RANGE_DAYS * DAY_MS) {
                    setPlaying(false);
                    return origin + RANGE_DAYS * DAY_MS;
                }
                return next;
            });
        }, TICK_MS);
        return () => window.clearInterval(timer);
    }, [playing, rate, origin]);

    const offsetDays = Math.round((instant - origin) / DAY_MS);
    const selectedId = selected !== null && selected in BODIES ? (selected as BodyId) : null;

    const crumbsBar = (
        <nav className="solar__crumbs" aria-label="Where you are" data-solar-breadcrumbs="">
            <Breadcrumbs>
                {crumbs.map((crumb, i) =>
                    i === crumbs.length - 1 ? (
                        <Breadcrumbs.Item key={crumb.id ?? "universe"} active>
                            {crumb.id === null ? "Solar system" : crumb.label}
                        </Breadcrumbs.Item>
                    ) : (
                        <Breadcrumbs.Item key={crumb.id ?? "universe"} onClick={() => setSelected(crumb.id)}>
                            {crumb.id === null ? "Solar system" : crumb.label}
                        </Breadcrumbs.Item>
                    ),
                )}
            </Breadcrumbs>
        </nav>
    );
    const goTo = (
        <div className="solar__goto">
            <Select label="Fly to" labelHidden list={BODY_OPTIONS} value={selectedId ?? ""} placeholder="Fly to a body" onValueChange={(v) => setSelected(v || null)} data-solar-goto="" />
        </div>
    );
    const card = selectedId ? (
        <FactCard id={selectedId} sky={sky} />
    ) : (
        <Card variant="outlined" className="solar-card" data-solar-card="">
            <Card.Body>
                <Heading as="h3" size="lg" weight="bold">
                    Pick a body
                </Heading>
                <Text as="p" size="sm" color="muted">
                    Click the Sun, a planet, a moon or a comet to fly to it and open its card, or choose one from Fly to. Drag to orbit the view and scroll to zoom.
                </Text>
            </Card.Body>
        </Card>
    );

    return (
        <div className="solar" data-solar-system="" data-solar-instant={sky.now} data-solar-chrome={CHROME_IN_OVERLAY ? "overlay" : "page"}>
            {!CHROME_IN_OVERLAY && (
                <div className="solar__bar">
                    {crumbsBar}
                    {goTo}
                </div>
            )}

            <div className={CHROME_IN_OVERLAY ? "solar__main solar__main--overlay" : "solar__main"}>
                <div className="solar__sky">
                    <GraphView3D
                        data={sky.graph}
                        preset={preset}
                        theme="dark"
                        selected={selected}
                        onSelectedChange={(id) => setSelected(id)}
                        onBreadcrumbsChange={setCrumbs}
                        controls={SolarControls}
                        defaultLayers={DEFAULT_LAYERS}
                        limits={LIMITS}
                        {...overlayProps(
                            <div className="solar-overlay">
                                {/* `dark`: the breadcrumbs and Fly to sit on the night sky, so they take the kit's dark styling. */}
                                <div className="solar-overlay__top dark">
                                    {crumbsBar}
                                    {goTo}
                                </div>
                                <aside className="solar-overlay__side" aria-live="polite">
                                    {card}
                                </aside>
                            </div>,
                        )}
                        aria-label={`The solar system on ${dateFormat.format(new Date(instant))}: the Sun, eight planets, Pluto, Ceres, ${BODY_IDS.filter((id) => BODIES[id].kind === "moon").length} moons and ${BODY_IDS.filter((id) => BODIES[id].kind === "comet").length} comets`}
                        style={{ height: 640, width: "100%", borderRadius: 8 }}
                    />
                </div>
                {!CHROME_IN_OVERLAY && (
                    <aside className="solar__side" aria-live="polite">
                        {card}
                    </aside>
                )}
            </div>

            <Card variant="outlined" className="solar-time" data-solar-time="">
                <Card.Body>
                    <div className="solar-time__row">
                        <div className="solar-time__date">
                            <Text as="div" size="xs" color="muted">
                                The sky on
                            </Text>
                            <Text as="div" size="lg" weight="semibold" data-solar-date="">
                                {dateFormat.format(new Date(instant))}
                            </Text>
                        </div>
                        <div className="solar-time__buttons">
                            <Button size="sm" color="amber" onClick={() => setPlaying((p) => !p)} data-solar-play="">
                                {playing ? "Pause" : "Play"}
                            </Button>
                            <Button
                                size="sm"
                                variant="default"
                                onClick={() => {
                                    setPlaying(false);
                                    setInstant(Date.now());
                                }}
                                data-solar-now=""
                            >
                                Now
                            </Button>
                            <Select label="Speed" labelHidden list={RATES} value={rate} onValueChange={(v) => setRate(v)} data-solar-rate="" />
                        </div>
                    </div>
                    <Slider
                        label="Date"
                        labelHidden
                        min={-RANGE_DAYS}
                        max={RANGE_DAYS}
                        step={1}
                        value={offsetDays}
                        onValueChange={(days) => {
                            setPlaying(false);
                            setInstant(origin + days * DAY_MS);
                        }}
                        marks={[
                            { value: -RANGE_DAYS, label: String(new Date(origin - RANGE_DAYS * DAY_MS).getUTCFullYear()) },
                            { value: 0, label: "Today" },
                            { value: RANGE_DAYS, label: String(new Date(origin + RANGE_DAYS * DAY_MS).getUTCFullYear()) },
                        ]}
                        data-solar-scrubber=""
                    />
                </Card.Body>
            </Card>
        </div>
    );
}
