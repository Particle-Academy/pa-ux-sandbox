import { Link } from "@inertiajs/react";
import { Badge, Button, Card, Heading, Skeleton, Text } from "@particle-academy/react-fancy";
import { clientOnly } from "@/lib/clientOnly";
import { DemoFrame } from "../shared/DemoFrame";
import { FeatureCta } from "../shared/FeatureCta";
import { FeatureHero } from "../shared/FeatureHero";
import { FeatureShell } from "../shared/FeatureShell";
import { FeatureTour } from "../shared/FeatureTour";
import { HowItFits } from "../shared/HowItFits";
import { InstallSteps } from "../shared/InstallSteps";
import { PackagesGrid } from "../shared/PackagesGrid";
import type { FeaturePageProps, FeatureSubagent } from "../shared/types";

/**
 * /features/ai: the UI where people work with agents (owner, 2026-11-27).
 *
 * Members are FeatureSites' `ai` list, resolved through PackageRegistry:
 * published, agent-facing UI only. The subagents section lists the headless
 * agent packages the registry resolves, with what each pairs with; there are
 * no demos of them, because they have no UI.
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

function SubagentCard({ subagent }: { subagent: FeatureSubagent }) {
    return (
        <Card variant="outlined" padding="md" className="ai-subagent" data-ai-subagent={subagent.slug}>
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
            <Text as="p" size="sm" color="muted" className="ai-subagent__output" data-ai-subagent-output="none">
                No showcase output yet: no passing lab run of this agent has a capture to show.
            </Text>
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
                caption="One graph of plain JSON nodes and links: clustered on a 2D canvas, then as a cosmos in 3D on fancy-3d-three. Click a node to select it and again to clear it; the overlay in the corner switches layers, and in 3D the cosmos's orbits. The same component is on the 3D feature page."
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
                    Headless agent packages: they run on the server and have no UI of their own, so there is nothing to demo here.
                    Each one names the UI it works with.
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
