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
import type { FeaturePageProps, FeatureSubagent, SubagentShot } from "../shared/types";

/**
 * /features/ai: the UI where people work with agents (owner, 2026-11-27).
 *
 * Members are FeatureSites' `ai` list, resolved through PackageRegistry:
 * published, agent-facing UI only. The subagents section lists the headless
 * agent packages the registry resolves, with what each pairs with. They have no
 * UI, so there is no live demo: a subagent with lab captures shows its best real
 * builds instead (SubagentShowcase on the server), each with the reviewer's own
 * verdict, and one without says so.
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

/** One real lab capture, captioned with its run, model, date and the reviewer's verdict. */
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
                <div className="flex flex-wrap items-center gap-2">
                    <Text as="span" size="sm" weight="semibold">
                        {shot.brief}
                    </Text>
                    <Badge color="zinc" variant="soft" size="sm">
                        Run {shot.run}
                    </Badge>
                </div>
                <Text as="p" size="sm" color="muted">
                    {shot.model} · {shot.date}
                </Text>
                <Text as="p" size="sm" className="ai-shot__verdict">
                    {shot.verdict}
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
                        Real pages {subagent.name} built in our lab: the highest-scoring builds by the newest models. None has passed
                        the reviewer&apos;s professional-grade bar yet, and each caption gives the reviewer&apos;s own verdict.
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

export default function AiFeature({ feature, versions }: FeaturePageProps) {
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
