import { router, usePage } from "@inertiajs/react";
import { useEffect, useMemo, useState } from "react";
import { Callout, Icon, Text, type PromptDraft } from "@particle-academy/react-fancy";
import { AgentComposer, AgentThread, createHttpTransport, useAgentThread } from "@particle-academy/fancy-chat-ui";
import AdvisorHandoff from "./AdvisorHandoff";

/**
 * One advisor chat: fancy-chat-ui's AgentThread and AgentComposer over the
 * real fancy-chat-php routes, wired the way its README wires them.
 *
 * - `interval` transport: short polls while a turn runs, nothing while idle, so
 *   a chat never holds a PHP worker open the way SSE or a long-poll would.
 * - `attachments={false}`: no Attach button, no drop target, no file paste.
 *   The server refuses an attachment part anyway.
 * - A refused send (paused, a limit, too long) comes back as the server's own
 *   sentence and stays in the composer as an error, with the draft kept.
 */
export type AdvisorChatProps = {
    threadId: string;
    baseUrl: string;
    paused: boolean;
    turnsUsed: number;
    turnsPerChat: number;
    remainingToday: number;
    messageChars: number;
};

type SendError = Error & { status?: number; body?: { error?: string; message?: string } };

export default function AdvisorChat({ threadId, baseUrl, paused, turnsUsed, turnsPerChat, remainingToday, messageChars }: AdvisorChatProps) {
    const { csrfToken } = usePage<{ csrfToken: string }>().props;
    const transport = useMemo(
        () =>
            createHttpTransport({
                baseUrl,
                threadId,
                mode: "interval",
                headers: () => ({ "X-CSRF-TOKEN": csrfToken, "X-Requested-With": "XMLHttpRequest" }),
            }),
        [baseUrl, threadId, csrfToken],
    );
    const chat = useAgentThread({ transport });
    const [follow, setFollow] = useState(true);
    const [drafts, setDrafts] = useState<Record<string, PromptDraft>>({});
    const [error, setError] = useState<string | null>(null);
    const [sent, setSent] = useState(0);
    const settledTurn = chat.state.turns.filter((turn) => turn.state === "settled").slice(-1)[0]?.turnId;
    useEffect(() => {
        if (settledTurn) router.reload({ only: ["chats"] });
    }, [settledTurn]);

    const turnsLeft = Math.max(0, turnsPerChat - turnsUsed - sent);
    const todayLeft = Math.max(0, remainingToday - sent);

    return (
        <div className="flex flex-col gap-3" data-advisor-chat-surface={threadId}>
            <AgentThread
                rows={chat.rows}
                state={chat.state}
                follow={follow}
                onFollowChange={setFollow}
                onDecide={chat.decide}
                onAnswer={chat.answer}
                height={480}
                renderRow={(row) => {
                    if (row.kind !== "message" || row.role !== "assistant" || !row.id.startsWith("advisor_handoff_")) return undefined;
                    const prompt = row.parts.filter((part) => part.kind === "text" && part.format === "plain")
                        .map((part) => typeof part.text === "string" ? part.text : "").join("");
                    return prompt ? <AdvisorHandoff prompt={prompt} /> : undefined;
                }}
            />
            {error && (
                <Callout color="amber" icon={<Icon name="circle-alert" />} dismissible onDismiss={() => setError(null)} data-advisor-error="">
                    {error}
                </Callout>
            )}
            <AgentComposer
                threadId={threadId}
                drafts={drafts}
                onDraftsChange={setDrafts}
                running={!!chat.activeTurn}
                onStop={() => chat.cancel("stop")}
                canStop={chat.capabilities?.cancel === true}
                outcome={chat.outcome}
                attachments={false}
                onSend={async ({ text }) => {
                    if (text.trim() === "") {
                        return;
                    }
                    if (text.length > messageChars) {
                        const message = `Keep a message under ${messageChars} characters.`;
                        setError(message);

                        return { ok: false, error: message };
                    }
                    try {
                        await chat.send({ parts: [{ id: "p1", kind: "text", format: "plain", text }] });
                        setError(null);
                        setSent((n) => n + 1);
                        router.reload({ only: ["chats"] });
                    } catch (e) {
                        const message = (e as SendError).body?.message ?? "The message could not be sent. Try again in a moment.";
                        setError(message);

                        return { ok: false, error: message };
                    }
                }}
            />
            <Text as="p" size="xs" color="muted" data-advisor-limits="">
                {paused
                    ? "Paused for this month."
                    : `${turnsLeft} of ${turnsPerChat} messages left in this chat, ${todayLeft} left today. No uploads, and no code: it suggests packages and install commands.`}
            </Text>
        </div>
    );
}
