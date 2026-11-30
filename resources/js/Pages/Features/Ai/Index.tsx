import { Link } from "@inertiajs/react";
import { Badge, Button, Card, Heading, ImageViewer, Skeleton, Text } from "@particle-academy/react-fancy";
import { clientOnly } from "@/lib/clientOnly";
import { DemoFrame } from "../shared/DemoFrame";
import { FeatureCta } from "../shared/FeatureCta";
import { FeatureHero } from "../shared/FeatureHero";
import { FeatureShell } from "../shared/FeatureShell";
import { FeatureTour } from "../shared/FeatureTour";
import { HowItFits } from "../shared/HowItFits";
import { InstallSteps } from "../shared/InstallSteps";
import { PackagesGrid } from "../shared/PackagesGrid";
import { SolarSystemLink } from "../ThreeD/SolarSystemLink";
import type { FeaturePageProps, FeatureRuntimeRow, FeatureSubagent, SubagentShot } from "../shared/types";

/**
 * /features/ai: the UI where people work with agents (owner, 2026-11-27).
 *
 * Members are FeatureSites' `ai` list, resolved through PackageRegistry:
 * published, agent-facing UI only. The subagents section lists the headless
 * agent packages the registry resolves, with what each pairs with. They have no
 * UI, so there is no live demo: a subagent with lab captures shows its best real
 * builds instead (SubagentShowcase on the server), each captioned with its brief,
 * model and date, and one without says so. No internal grading on this page
 * (owner, 2026-11-28). The runtime section lists the published Prism packages
 * the chat is built on (FeatureSites::runtime()), with the registry's own
 * descriptions; Prism owns its docs, so nothing more is said about them here.
 *
 * Every demo is client-only: chat and the proposal diff mount browser-only
 * surfaces, and the graph draws on a canvas.
 */
function DemoFallback() {
    return <Skeleton className="h-[420px] w-full rounded-lg" />;
}

const ChatDemo = clientOnly(() => import("./ChatDemo"), DemoFallback);
const GraphDemo = clientOnly(() => import("../ThreeD/GraphDemo"), DemoFallback);
const ProposalDemo = clientOnly(() => import("./ProposalDemo"), DemoFallback);

/** One real lab capture, captioned with its brief, model and date. */
function SubagentShotCard({ shot }: { shot: SubagentShot }) {
    return (
        <Card variant="outlined" padding="none" className="ai-shot" data-ai-subagent-shot={shot.run}>
            <ImageViewer
                src={shot.src}
                alt={shot.alt}
                fit="cover"
                aspectRatio="16 / 10"
                zoomable={false}
                pannable={false}
                controls={false}
                checkerboard={false}
                className="ai-shot__image"
            />
            <div className="ai-shot__body">
                <Text as="p" size="sm" className="ai-shot__caption">
                    {shot.caption}
                </Text>
                <Button href={shot.full} target="_blank" rel="noopener noreferrer" size="sm" variant="ghost" iconTrailing="external-link">
                    Whole page
                </Button>
            </div>
        </Card>
    );
}

function SubagentCard({ subagent }: { subagent: FeatureSubagent }) {
    const shots = subagent.showcase;

    return (
        <Card
            variant="outlined"
            padding="md"
            className={shots.length > 0 ? "ai-subagent ai-subagent--with-output" : "ai-subagent"}
            data-ai-subagent={subagent.slug}
        >
            <div className="flex flex-wrap items-center gap-2">
                <Heading as="h3" size="sm" weight="semibold">
                    <Link href={subagent.href}>{subagent.name}</Link>
                </Heading>
                <Badge color="zinc" variant="soft" size="sm">
                    {subagent.language} · headless
                </Badge>
            </div>
            <Text as="p" size="sm" color="muted" className="mt-2">
                {subagent.tagline}
            </Text>
            {subagent.pairs.length > 0 && (
                <div className="mt-3 flex flex-wrap items-center gap-2">
                    <Text as="span" size="sm" weight="medium">
                        Pairs with
                    </Text>
                    {subagent.pairs.map((pair) => (
                        <Button key={pair.slug} href={pair.href} size="sm" variant="ghost" iconTrailing="arrow-right">
                            {pair.name}
                        </Button>
                    ))}
                </div>
            )}
            {shots.length > 0 ? (
                <div className="ai-subagent__output" data-ai-subagent-output="lab">
                    <Text as="p" size="sm" color="muted">
                        Real sites {subagent.name} built in our lab from a one-paragraph brief.
                    </Text>
                    <div className="ai-shots">
                        {shots.map((shot) => (
                            <SubagentShotCard key={shot.run} shot={shot} />
                        ))}
                    </div>
                </div>
            ) : (
                <Text as="p" size="sm" color="muted" className="ai-subagent__output" data-ai-subagent-output="none">
                    No showcase output yet: the lab has no capture of this agent&apos;s work.
                </Text>
            )}
        </Card>
    );
}

/** One Prism capability: its lead package, its description, and every language it ships in. */
function RuntimeCard({ row }: { row: FeatureRuntimeRow }) {
    return (
        <Card
            variant="outlined"
            padding="md"
            className={row.core ? "ai-runtime__card ai-runtime__card--core" : "ai-runtime__card"}
            data-ai-runtime={row.slug}
        >
            <div className="flex flex-wrap items-center gap-2">
                <Heading as="h4" size="sm" weight="semibold">
                    {row.label}
                </Heading>
                <Badge color="zinc" variant="soft" size="sm">
                    headless
                </Badge>
            </div>
            <Link href={row.href} className="text-sm font-medium">
                {row.name}
            </Link>
            <Text as="p" size="sm" color="muted">
                {row.tagline}
            </Text>
            <div className="ai-runtime__links">
                {row.packages.map((pkg) => (
                    <Button key={pkg.slug} href={pkg.href} size="sm" variant="ghost" iconTrailing="arrow-right" title={pkg.name}>
                        {pkg.language}
                    </Button>
                ))}
            </div>
            {row.with.length > 0 && (
                <div className="ai-runtime__links ai-runtime__with">
                    <Text as="span" size="sm" weight="medium">
                        {row.withLabel}
                    </Text>
                    {row.with.map((pkg) => (
                        <Button key={pkg.slug} href={pkg.href} size="sm" variant="ghost" iconTrailing="arrow-right">
                            {pkg.name}
                        </Button>
                    ))}
                </div>
            )}
        </Card>
    );
}

export default function AiFeature({ feature, versions }: FeaturePageProps) {
    const core = feature.runtime.filter((row) => row.core);
    const further = feature.runtime.filter((row) => !row.core);

    return (
        <FeatureShell feature={feature}>
            <FeatureHero
                feature={feature}
                eyebrow="Feature · People and agents, one interface"
                title="The UI for working with agents"
                lede="Streamed agent chat with approvals and questions, knowledge-graph maps, agent presence, and edits an agent proposes and a person accepts. Every surface is controlled by your app, and every decision stays with a person."
                languages={feature.languages}
                actions={
                    <>
                        <Button href="#chat" icon="message-square">
                            Try the chat
                        </Button>
                        <Button href="#subagents" variant="ghost" iconTrailing="arrow-down">
                            The subagents
                        </Button>
                    </>
                }
            />

            <div id="chat" className="ai-anchor" />
            <DemoFrame
                label="Agent chat with fancy-chat-ui"
                id="chat"
                caption="AgentThread and AgentComposer over the fancy-chat-js thread log. The opening turn is a recording; decide the approval, tap a suggestion or send a message. No model runs here: every reply is the same canned one, and it says so."
            >
                <ChatDemo />
            </DemoFrame>

            <DemoFrame
                label="Knowledge graphs with fancy-graph"
                id="graph"
                caption="This kit's own dependency map: every package is a node, and every runtime, peer or dev dependency between two of them, read from what each one last published, is a link. Clustered on a 2D canvas, then as a cosmos in 3D on fancy-3d-three. Type the nodes by group or language and filter the links by kind; click a node to see the package and open its page. The overlay in the corner switches layers, and in 3D the cosmos's orbits."
            >
                <GraphDemo />
            </DemoFrame>

            <SolarSystemLink lede="A knowledge graph of the real solar system: the Sun, planets, moons and comets as nodes, orbits as the relation that places them, and shared families, discoverers and missions as light. Click any body for its facts, each citing its source." />

            <DemoFrame
                label="Agents propose, people decide"
                id="proposal"
                caption="An agent's edit as fancy-diff hunks you accept or reject one by one, beside agent-integrations' AgentPanel showing what the agent did. Only accepted hunks land."
            >
                <ProposalDemo />
            </DemoFrame>

            <section id="subagents" className="feature-section ai-anchor" aria-label="Subagents">
                <Heading as="h2" size="lg" weight="semibold" className="feature-display">
                    Subagents
                </Heading>
                <Text as="p" color="muted" className="feature-section__intro">
                    Headless agent packages: they run on the server and have no UI of their own, so there is no live demo. Each one
                    names the UI it works with, and shows what it has built in our lab where there is a capture.
                </Text>
                {feature.subagents.length === 0 ? (
                    <Text as="p" color="muted">
                        No subagent package is published yet.
                    </Text>
                ) : (
                    <div className="ai-subagents">
                        {feature.subagents.map((subagent) => (
                            <SubagentCard key={subagent.slug} subagent={subagent} />
                        ))}
                    </div>
                )}
            </section>

            {feature.runtime.length > 0 && (
                <section id="runtime" className="feature-section ai-anchor" aria-label="The agent runtime">
                    <Heading as="h2" size="lg" weight="semibold" className="feature-display">
                        The agent runtime underneath
                    </Heading>
                    <Text as="p" color="muted" className="feature-section__intro">
                        The surfaces on this page run on Prism, the kit&apos;s agent runtime.
                        fancy-chat-ui and fancy-chat-php run on the Prism harness: fancy-chat-php runs every chat turn on a
                        prism-harness session, and fancy-chat-ui renders the thread it serves. Each package below is headless and links to its own page, in every language it ships in.
                    </Text>
                    <div className="ai-runtime__group" data-ai-runtime-group="core">
                        <Heading as="h3" size="md" weight="semibold">
                            What the chat runs on
                        </Heading>
                        <div className="ai-runtime__cards">
                            {core.map((row) => (
                                <RuntimeCard key={row.slug} row={row} />
                            ))}
                        </div>
                    </div>
                    {further.length > 0 && (
                        <div className="ai-runtime__group" data-ai-runtime-group="further">
                            <Heading as="h3" size="md" weight="semibold">
                                Further pieces
                            </Heading>
                            <div className="ai-runtime__cards">
                                {further.map((row) => (
                                    <RuntimeCard key={row.slug} row={row} />
                                ))}
                            </div>
                        </div>
                    )}
                </section>
            )}

            <FeatureTour
                title="What it does"
                items={[
                    {
                        icon: "message-square",
                        title: "Chat that survives a reload",
                        body: "useAgentThread reads an append-only thread log with a gapless seq over SSE, falling back to long-poll, and replays from where it left off. AgentThread renders thinking, tool calls, plans and messages; AgentComposer keeps a draft per thread.",
                    },
                    {
                        icon: "shield-check",
                        title: "Decisions stay with a person",
                        body: "ApprovalCard and QuestionForm send a decision without an actor; the server resolves who decided. The agent-chat bridge has no decide, answer or send tool, so a co-driving agent cannot approve its own request.",
                    },
                    {
                        icon: "waypoints",
                        title: "Maps of what an agent knows",
                        body: "fancy-graph draws knowledge graphs of plain JSON nodes and links in 2D or 3D, with controlled selection, focus, search and camera, so an app can point at what an agent is talking about.",
                    },
                    {
                        icon: "git-pull-request",
                        title: "Proposals, not writes",
                        body: "fancy-diff turns an agent's edit into hunks a person accepts or rejects, with a controlled acceptance map. agent-integrations adds presence: an agent's cursor, its activity panel and per-agent undo.",
                    },
                    {
                        icon: "monitor",
                        title: "Across screens",
                        body: "fancy-screens registers each screen of a multi-screen app and carries an agent's activity across them, so presence shows on whichever screen the agent is working in.",
                    },
                ]}
            />

            <HowItFits
                members={feature.members}
                bridges={feature.bridges}
                intro="The chat UI speaks the fancy-chat-js contract; fancy-chat-php serves it on Prism Harness. The cowork backends (fancy-cowork, fancy-cowork-js) are headless, and their browser side ships in agent-integrations."
            />
            <InstallSteps members={feature.members} versions={versions} intro="Install only the surfaces you use; each one stands alone." />
            <PackagesGrid members={feature.members} versions={versions} />

            <FeatureCta
                title="Put an agent in your interface"
                body="Each package page runs its components live; the Human+ feature covers the bridges agents drive them through."
                primary={{ label: "The Human+ feature", href: "/features/human-plus" }}
                secondary={{ label: "fancy-graph", href: "/packages/fancy-graph/graph-view" }}
            />
        </FeatureShell>
    );
}
