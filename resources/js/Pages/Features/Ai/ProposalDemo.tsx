import { useMemo, useState } from "react";
import { CodeBlock } from "@particle-academy/react-fancy";
import { AgentPanel } from "@particle-academy/agent-integrations";
import { FancyDiff, computeDiff, mergeResult, type AcceptanceState } from "@particle-academy/fancy-diff";

/**
 * An agent PROPOSES, a person decides: fancy-diff shows the agent's edit as
 * hunks the person accepts or rejects one by one, or all at once from its own
 * toolbar (controlled `value`), and
 * agent-integrations' AgentPanel shows what the agent did. The merged text is
 * folded from the acceptance map, so nothing lands that was not accepted.
 * The agent here is a fixture; the components are the real ones.
 */
const BEFORE = `# Release notes

fancy-graph draws a graph.
It has a 2D view.
`;

const AFTER = `# Release notes

fancy-graph draws a knowledge graph of plain JSON nodes and links.
It has a 2D canvas view and a 3D view on fancy-3d-three.
Pick a preset: network, radial, hierarchy or clustered.
`;

export default function ProposalDemo() {
    const diff = useMemo(() => computeDiff(BEFORE, AFTER), []);
    const [value, setValue] = useState<AcceptanceState>({});
    const merged = useMemo(() => mergeResult(diff, value, { defaultStatus: "pending" }), [diff, value]);
    // Stable for the page's life, so the panel's relative times do not churn.
    const [now] = useState(() => Date.now());

    return (
        <div className="ai-proposal" data-ai-demo="proposal">
            <div className="ai-proposal__diff">
                <FancyDiff source={{ before: BEFORE, after: AFTER, label: "RELEASE.md" }} mode="split" value={value} onChange={setValue} />
                <CodeBlock code={merged} language="markdown" title="What lands" wrap copyable={false} />
            </div>
            <AgentPanel
                agent={{ name: "Release agent", color: "#7e22ce" }}
                activity={[
                    { id: "a1", at: now - 2000, kind: "tool", source: "Release agent", text: "Proposed 3 changes to RELEASE.md" },
                    { id: "a2", at: now - 21000, kind: "message", source: "Release agent", text: "Read the fancy-graph changelog" },
                    { id: "a3", at: now - 64000, kind: "info", source: "Release agent", text: "Joined the document" },
                ]}
            />
        </div>
    );
}
