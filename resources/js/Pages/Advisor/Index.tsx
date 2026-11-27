import { Head, Link, router } from "@inertiajs/react";
import { Badge, Button, Callout, Card, Heading, Icon, Skeleton, Text } from "@particle-academy/react-fancy";
import { clientOnly } from "@/lib/clientOnly";
import { Layout } from "../Layout";
import type { AdvisorChatProps } from "./AdvisorChat";

/**
 * /advisor: the package advisor, a Fancy chat agent that suggests kit packages
 * for a visitor's project. Owner rulings: .ai/plans/showcase-package-advisor-chat.md.
 *
 * Signed out, the page is a GitHub sign-in prompt and nothing else. Signed in,
 * the left column lists the user's own saved chats and the right column is the
 * open one, on fancy-chat-ui over fancy-chat-php. The chat is client-only: the
 * thread is loaded from the chat API in the browser, never rendered on the server.
 */
type ChatRow = { threadId: string; title: string | null; updatedAt: string | null };

type Props = {
    signedIn: boolean;
    signInUrl: string;
    paused: boolean;
    pausedMessage: string | null;
    chats: ChatRow[];
    activeChat: { threadId: string; title: string | null; turnsUsed: number } | null;
    limits: { messagesPerDay: number; remainingToday: number | null; turnsPerChat: number; messageChars: number };
    chatBaseUrl: string;
};

function ChatFallback() {
    return <Skeleton className="h-[520px] w-full rounded-lg" />;
}

const AdvisorChat = clientOnly<AdvisorChatProps>(() => import("./AdvisorChat"), ChatFallback);

function SignInPrompt({ signInUrl }: { signInUrl: string }) {
    return (
        <Card variant="outlined" padding="lg" className="mx-auto max-w-xl text-center" data-advisor="sign-in">
            <Icon name="github" size="lg" />
            <Heading as="h2" size="md" weight="semibold" className="mt-3">
                Sign in to chat with the advisor
            </Heading>
            <Text as="p" color="muted" className="mt-2">
                The advisor saves your chats to your account, so it needs you signed in. GitHub is the only sign-in on this site.
            </Text>
            <div className="mt-5 flex justify-center">
                <Button href={signInUrl} icon="github" data-advisor-sign-in="">
                    Sign in with GitHub
                </Button>
            </div>
        </Card>
    );
}

function ChatList({ chats, activeId }: { chats: ChatRow[]; activeId: string | null }) {
    return (
        <nav aria-label="Your chats" className="flex flex-col gap-2" data-advisor="chats">
            <Button icon="plus" onClick={() => router.post("/advisor/chats")} data-advisor-new-chat="">
                New chat
            </Button>
            {chats.length === 0 ? (
                <Text as="p" size="sm" color="muted">
                    No chats yet.
                </Text>
            ) : (
                <div className="flex flex-col gap-1">
                    {chats.map((chat) => (
                        <Button
                            key={chat.threadId}
                            as={Link}
                            href={`/advisor/${chat.threadId}`}
                            variant="ghost"
                            size="sm"
                            active={chat.threadId === activeId}
                            aria-current={chat.threadId === activeId ? "page" : undefined}
                            className="w-full justify-start truncate"
                            data-advisor-chat={chat.threadId}
                        >
                            {chat.title ?? "New chat"}
                        </Button>
                    ))}
                </div>
            )}
        </nav>
    );
}

export default function AdvisorIndex(props: Props) {
    const { signedIn, signInUrl, paused, pausedMessage, chats, activeChat, limits, chatBaseUrl } = props;

    return (
        <Layout>
            <Head title="Package advisor" />
            <div className="container py-10" data-advisor-page={signedIn ? "signed-in" : "signed-out"}>
                <div className="mb-6 flex flex-wrap items-center gap-3">
                    <Heading as="h1" size="xl">
                        Package advisor
                    </Heading>
                    <Badge color="violet" variant="soft">
                        Fancy chat agent
                    </Badge>
                </div>
                <Text as="p" color="muted" className="mb-6 max-w-3xl">
                    Describe what you are building and the advisor suggests the {__BRAND_NAME__} packages that fit, with their install commands
                    and links. It looks everything up in the same registry the fancy-ui MCP serves. It does not write code.
                </Text>

                {paused && pausedMessage && (
                    <Callout color="amber" icon={<Icon name="pause" />} className="mb-6" data-advisor-paused="">
                        {pausedMessage}
                    </Callout>
                )}

                {!signedIn ? (
                    <SignInPrompt signInUrl={signInUrl} />
                ) : (
                    <div className="grid gap-6 md:grid-cols-[240px_1fr]">
                        <ChatList chats={chats} activeId={activeChat?.threadId ?? null} />
                        <div>
                            {activeChat ? (
                                <AdvisorChat
                                    key={activeChat.threadId}
                                    threadId={activeChat.threadId}
                                    baseUrl={chatBaseUrl}
                                    paused={paused}
                                    turnsUsed={activeChat.turnsUsed}
                                    turnsPerChat={limits.turnsPerChat}
                                    remainingToday={limits.remainingToday ?? 0}
                                    messageChars={limits.messageChars}
                                />
                            ) : (
                                <Card variant="outlined" padding="lg" data-advisor="empty">
                                    <Heading as="h2" size="md" weight="semibold">
                                        Start a chat
                                    </Heading>
                                    <Text as="p" color="muted" className="mt-2">
                                        Tell the advisor about your project: what it does, and the backend you use. You can send{" "}
                                        {limits.remainingToday ?? 0} more messages today, and each chat takes up to {limits.turnsPerChat}.
                                    </Text>
                                    <div className="mt-4">
                                        <Button icon="plus" onClick={() => router.post("/advisor/chats")} disabled={paused}>
                                            New chat
                                        </Button>
                                    </div>
                                </Card>
                            )}
                        </div>
                    </div>
                )}
            </div>
        </Layout>
    );
}
