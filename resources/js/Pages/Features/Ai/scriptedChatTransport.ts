import type { ChatEvent, Part } from "@particle-academy/fancy-chat-js";
import type { ChatTransport, SendResult, SubscribeHandlers } from "@particle-academy/fancy-chat-ui";

/**
 * An in-browser ChatTransport for the /features/ai demo: no server, no model.
 *
 * It speaks the real fancy-chat-js wire format (the event shapes in
 * fancy-chat-js's conformance/chat-v1.json), so useAgentThread, AgentThread and
 * AgentComposer run exactly as they do against fancy-chat-php. What is scripted
 * is the AGENT: the opening turn is a fixed recording, and every message sent
 * gets the same canned reply that says so. A decision on the approval is
 * recorded as a human's, the way the server would record it.
 */
type Draft = { type: string; actor: ChatEvent["actor"]; data: Record<string, unknown>; runId?: string };

const THREAD = "t_demo";
const SERVER = { kind: "system", id: "server" } as const;
const AGENT = { kind: "agent", id: "demo-agent" } as const;
const HUMAN = { kind: "human", id: "you" } as const;

function text(id: string, value: string, format: "plain" | "markdown" = "markdown"): Part {
    return { id, kind: "text", format, text: value } as Part;
}

/** The recorded opening: a question, thinking, a tool call, an answer, and an approval waiting on you. */
function opening(): Draft[] {
    return [
        { type: "message.created", actor: HUMAN, data: { turnId: "u_1", message: { id: "m_1", role: "user", parts: [text("p1", "Where does fancy-graph fit in the kit?", "plain")], delivery: "sent" } } },
        { type: "turn.started", actor: SERVER, data: { turnId: "u_1", messageId: "m_1" } },
        { type: "turn.transition", actor: SERVER, data: { turnId: "u_1", action: "start" } },
        { type: "delivery.changed", actor: SERVER, data: { messageId: "m_1", action: "deliver" } },
        { type: "thinking.started", actor: AGENT, runId: "r_1", data: {} },
        { type: "thinking.delta", actor: AGENT, runId: "r_1", data: { text: "Look the package up in the registry, then its feature." } },
        { type: "thinking.completed", actor: AGENT, runId: "r_1", data: {} },
        { type: "tool.called", actor: AGENT, runId: "r_1", data: { toolCallId: "tc_1", name: "search_components", args: { query: "graph" }, startedAt: "2026-11-27T10:00:01.000Z" } },
        { type: "tool.result", actor: AGENT, runId: "r_1", data: { toolCallId: "tc_1", outcome: "ok", durationMs: 312, outputRef: null, truncated: false, output: "fancy-graph: GraphView, GraphView3D", outputLanguage: null } },
        { type: "message.created", actor: AGENT, runId: "r_1", data: { turnId: "u_1", message: { id: "m_2", role: "assistant", parts: [] } } },
        {
            type: "part.started",
            actor: AGENT,
            runId: "r_1",
            data: { messageId: "m_2", part: text("p2", "**fancy-graph** draws a knowledge graph: `GraphView` on a 2D canvas, `GraphView3D` on a fancy-3d-three Stage. It is listed under the **AI** and **3D** features.") },
        },
        { type: "part.completed", actor: AGENT, runId: "r_1", data: { messageId: "m_2", partId: "p2" } },
        { type: "turn.settled", actor: SERVER, data: { turnId: "u_1", action: "finish" } },
        {
            type: "approval.requested",
            actor: SERVER,
            data: {
                approval: {
                    approvalId: "ap_1",
                    runId: "r_1",
                    toolCallId: "tc_2",
                    title: "Pin the graph view to your dashboard?",
                    summary: "The agent proposes it; nothing changes until you decide.",
                    preview: [],
                    options: [
                        { id: "o1", kind: "allow-once", label: "Pin it" },
                        { id: "o2", kind: "reject-once", label: "Not now" },
                    ],
                    state: "pending",
                },
            },
        },
        { type: "suggestions.updated", actor: AGENT, data: { turnId: "u_1", items: [{ id: "s1", text: "What else is in the AI feature?" }, { id: "s2", text: "Show me the 3D view" }] } },
    ];
}

const REPLY = "This demo has no model behind it: every reply is this one, sent as fancy-chat-js events from your browser. Connect `createHttpTransport` to fancy-chat-php to talk to a real agent on Prism Harness.";

export function createScriptedChatTransport(): ChatTransport {
    const log: ChatEvent[] = [];
    const listeners = new Set<SubscribeHandlers>();
    let turn = 1;
    let message = 2;

    const append = (drafts: Draft[]): ChatEvent[] => {
        const added = drafts.map((d) => {
            const event = {
                v: 1,
                seq: log.length + 1,
                threadId: THREAD,
                at: new Date().toISOString(),
                type: d.type,
                actor: d.actor,
                data: d.data,
                ...(d.runId ? { runId: d.runId } : {}),
            } as ChatEvent;
            log.push(event);

            return event;
        });
        // Delivered on a later tick, the way a stream delivers them.
        setTimeout(() => listeners.forEach((l) => l.onEvents(added)), 0);

        return added;
    };

    append(opening());

    return {
        subscribe(handlers) {
            listeners.add(handlers);
            handlers.onConnection?.("live");
            const after = handlers.after();
            const backlog = log.filter((e) => e.seq > after);
            setTimeout(() => {
                if (backlog.length > 0) {
                    handlers.onEvents(backlog);
                }
                handlers.onHealthy?.();
            }, 0);

            return () => {
                listeners.delete(handlers);
            };
        },
        async fetchAfter(after) {
            return { events: log.filter((e) => e.seq > after), next: log.length };
        },
        async send(input): Promise<SendResult> {
            turn += 1;
            const turnId = `u_${turn}`;
            const userId = `m_${++message}`;
            const replyId = `m_${++message}`;
            const run = `r_${turn}`;
            const [created] = append([
                { type: "message.created", actor: HUMAN, data: { turnId, message: { id: userId, role: "user", parts: input.parts, delivery: "sent" } } },
                { type: "turn.started", actor: SERVER, data: { turnId, messageId: userId } },
                { type: "turn.transition", actor: SERVER, data: { turnId, action: "start" } },
                { type: "delivery.changed", actor: SERVER, data: { messageId: userId, action: "deliver" } },
            ]);
            setTimeout(() => {
                append([
                    { type: "message.created", actor: AGENT, runId: run, data: { turnId, message: { id: replyId, role: "assistant", parts: [] } } },
                    { type: "part.started", actor: AGENT, runId: run, data: { messageId: replyId, part: text(`p${message}`, REPLY) } },
                    { type: "part.completed", actor: AGENT, runId: run, data: { messageId: replyId, partId: `p${message}` } },
                    { type: "turn.settled", actor: SERVER, data: { turnId, action: "finish" } },
                ]);
            }, 600);

            return { messageId: userId, seq: created.seq, delivery: "sent" };
        },
        async cancel() {
            return { outcome: "not-running" };
        },
        async unsend() {
            return { ok: false };
        },
        async decide(approvalId, input) {
            const decision = input.optionId === "o1" ? "approve" : "reject";
            append([
                { type: "approval.decided", actor: HUMAN, data: { approvalId, decision, decidedBy: HUMAN, optionId: input.optionId } },
                ...(decision === "approve" ? [{ type: "approval.applied", actor: SERVER, data: { approvalId, ok: true } } as Draft] : []),
            ]);

            return { ok: true };
        },
        async answer() {
            return { ok: true };
        },
        async revertUndo() {
            return { ok: true };
        },
        async capabilities() {
            return { cancel: false, steering: false, approvals: true };
        },
    };
}
