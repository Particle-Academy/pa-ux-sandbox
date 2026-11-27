import { useMemo, useState } from "react";
import type { PromptDraft } from "@particle-academy/react-fancy";
import { AgentComposer, AgentThread, useAgentThread } from "@particle-academy/fancy-chat-ui";
import { createScriptedChatTransport } from "./scriptedChatTransport";

/**
 * fancy-chat-ui's AgentThread and AgentComposer, wired exactly as its README
 * wires them, over an in-browser transport that replays a recorded turn and
 * answers with one canned reply (scriptedChatTransport.ts). The approval card
 * is live: deciding it records a human decision in the thread.
 */
const THREAD_ID = "t_demo";

export default function ChatDemo() {
    const transport = useMemo(() => createScriptedChatTransport(), []);
    const chat = useAgentThread({ transport });
    const [follow, setFollow] = useState(true);
    const [drafts, setDrafts] = useState<Record<string, PromptDraft>>({});

    return (
        <div className="ai-chat" data-ai-demo="chat">
            <AgentThread
                rows={chat.rows}
                state={chat.state}
                follow={follow}
                onFollowChange={setFollow}
                onDecide={chat.decide}
                onAnswer={chat.answer}
                suggestions={chat.suggestions}
                onSuggest={chat.sendSuggestion}
                height={380}
            />
            <AgentComposer
                threadId={THREAD_ID}
                drafts={drafts}
                onDraftsChange={setDrafts}
                running={!!chat.activeTurn}
                onStop={() => chat.cancel("stop")}
                canStop={chat.capabilities?.cancel !== false}
                outcome={chat.outcome}
                attachments={false}
                onSend={({ text }) => {
                    void chat.send({ parts: [{ id: "p1", kind: "text", format: "plain", text }] });
                }}
            />
        </div>
    );
}
