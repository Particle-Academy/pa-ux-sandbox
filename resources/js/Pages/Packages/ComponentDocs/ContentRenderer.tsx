import { useEffect, useRef, useState } from "react";
import type { ComponentDoc } from "./types";
import { Button, CHAT_CONTENT_POLICY, ContentRenderer, Switch, Text } from "@particle-academy/react-fancy";
import type { ContentClipboardPayload, ContentCopyEvent } from "@particle-academy/react-fancy";
import { MermaidFence } from "@particle-academy/fancy-flow";

const MERMAID = `The release path:

\`\`\`mermaid
flowchart LR
    tag[Tag] --> ci{CI green?}
    ci -->|yes| publish[Publish]
    ci -->|no| fix[Fix]
\`\`\`
`;

const COPYABLE = `Install it, then check the version:

\`\`\`bash
npm install @particle-academy/react-fancy
\`\`\`

| Package | Version |
|---|---|
| react-fancy | 5.71.0 |
| agent-integrations | 0.51.0 |
`;

const NESTED_QUOTES = "> A reply\n> > to a reply\n> > > to a reply\n> > > > to the first message";

function MarkdownLimitsDemo() {
    const [low, setLow] = useState(false);

    return (
        <div className="w-full space-y-2">
            <Switch label="Allow only 3 levels" checked={low} onCheckedChange={setLow} />
            <div className="prose prose-sm dark:prose-invert">
                <ContentRenderer
                    value={NESTED_QUOTES}
                    format="markdown"
                    markdownLimits={low ? { maxDepth: 3 } : undefined}
                />
            </div>
        </div>
    );
}

function CopyButtonsDemo() {
    const [tables, setTables] = useState(true);
    const [events, setEvents] = useState<ContentCopyEvent[]>([]);

    return (
        <div className="w-full space-y-2">
            <Switch label="Copy buttons on tables" checked={tables} onCheckedChange={setTables} />
            <div className="prose prose-sm dark:prose-invert">
                <ContentRenderer
                    value={COPYABLE}
                    format="markdown"
                    copyButtons={{ code: true, table: tables }}
                    onCopy={(e) => setEvents((all) => [e, ...all].slice(0, 3))}
                />
            </div>
            <Text size="xs" className="!text-zinc-500">
                {events.length === 0
                    ? "onCopy has not fired yet. Copy the code or the table."
                    : events.map((e) => `onCopy: ${e.kind} #${e.index}, ${e.ok ? "ok" : "failed"}, ${e.text.length} chars`).join(" | ")}
            </Text>
        </div>
    );
}

function ClipboardWriterDemo() {
    const [refuse, setRefuse] = useState(false);
    const [held, setHeld] = useState<ContentClipboardPayload | null>(null);

    return (
        <div className="w-full space-y-2">
            <Switch label="The host clipboard refuses (returns false)" checked={refuse} onCheckedChange={setRefuse} />
            <div className="prose prose-sm dark:prose-invert">
                <ContentRenderer
                    value={COPYABLE}
                    format="markdown"
                    clipboardWriter={(payload) => {
                        if (refuse) return false;
                        setHeld(payload);
                        return true;
                    }}
                />
            </div>
            <Text size="xs" className="!text-zinc-500">
                {held === null ? "The host clipboard is empty." : `Host clipboard (${held.kind}, TSV for tables):`}
            </Text>
            {held !== null && (
                <ContentRenderer value={"```\n" + held.text + "\n```"} format="markdown" copyButtons={false} />
            )}
        </div>
    );
}

const STREAM = [
    "Here is the fix:\n\n",
    "```ts\nconst total = items\n",
    "    .map((i) => i.price)\n",
    "    .reduce((a, b) => a + b, 0);\n",
    "```\n\nThat sums every price.",
];

function StreamingDemo() {
    const [chunks, setChunks] = useState(STREAM.length);
    const timer = useRef<number | null>(null);

    useEffect(() => () => {
        if (timer.current !== null) window.clearInterval(timer.current);
    }, []);

    const start = () => {
        if (timer.current !== null) window.clearInterval(timer.current);
        setChunks(0);
        timer.current = window.setInterval(() => {
            setChunks((n) => {
                if (n + 1 >= STREAM.length && timer.current !== null) {
                    window.clearInterval(timer.current);
                    timer.current = null;
                }
                return Math.min(n + 1, STREAM.length);
            });
        }, 900);
    };

    const value = STREAM.slice(0, chunks).join("");
    const live = chunks < STREAM.length;

    return (
        <div className="w-full space-y-3">
            <Button size="sm" color="zinc" onClick={start} disabled={live}>
                {live ? `Streaming… ${chunks}/${STREAM.length}` : "Stream the reply"}
            </Button>
            <div className="grid gap-3 md:grid-cols-2">
                <div>
                    <Text size="xs" className="mb-1 !text-zinc-500">
                        streaming (true): the open fence is held back
                    </Text>
                    <div className="prose prose-sm min-h-40 dark:prose-invert">
                        <ContentRenderer value={value} format="markdown" streaming={live} />
                    </div>
                </div>
                <div>
                    <Text size="xs" className="mb-1 !text-zinc-500">
                        streaming="progressive": it shows as it fills, no copy button until it closes
                    </Text>
                    <div className="prose prose-sm min-h-40 dark:prose-invert">
                        <ContentRenderer value={value} format="markdown" streaming={live ? "progressive" : false} />
                    </div>
                </div>
            </div>
        </div>
    );
}

const PILL_STREAM = [
    "I changed ",
    "[file:src/Button.tsx",
    "|Button.tsx] and ",
    "[file:src/Badge.tsx|Badge",
    ".tsx]. Both now take a color.",
];

/** Cut at an unfinished pill: the last "[" with no "]" after it. */
const holdBackPills = (text: string): number | null => {
    const open = text.lastIndexOf("[");
    return open !== -1 && text.indexOf("]", open) === -1 ? open : null;
};

/** Render each [file:path|label] pill as inline code naming the label. */
const pillsToCode = (text: string): string => text.replace(/\[file:([^|\]]+)\|([^\]]+)\]/g, (_m, _path, label) => `\`${label}\``);

function HoldBackDemo() {
    const [chunks, setChunks] = useState(PILL_STREAM.length);
    const timer = useRef<number | null>(null);

    useEffect(() => () => {
        if (timer.current !== null) window.clearInterval(timer.current);
    }, []);

    const start = () => {
        if (timer.current !== null) window.clearInterval(timer.current);
        setChunks(0);
        timer.current = window.setInterval(() => {
            setChunks((n) => {
                if (n + 1 >= PILL_STREAM.length && timer.current !== null) {
                    window.clearInterval(timer.current);
                    timer.current = null;
                }
                return Math.min(n + 1, PILL_STREAM.length);
            });
        }, 900);
    };

    const value = PILL_STREAM.slice(0, chunks).join("");
    const live = chunks < PILL_STREAM.length;

    return (
        <div className="w-full space-y-3">
            <Button size="sm" color="zinc" onClick={start} disabled={live}>
                {live ? `Streaming… ${chunks}/${PILL_STREAM.length}` : "Stream the reply"}
            </Button>
            <div className="grid gap-3 md:grid-cols-2">
                <div>
                    <Text size="xs" className="mb-1 !text-zinc-500">
                        no hooks: half a pill flashes as raw text
                    </Text>
                    <div className="prose prose-sm min-h-16 dark:prose-invert">
                        <ContentRenderer value={value} format="markdown" streaming={live} />
                    </div>
                </div>
                <div>
                    <Text size="xs" className="mb-1 !text-zinc-500">
                        holdBack + transform: a pill appears only once it is whole
                    </Text>
                    <div className="prose prose-sm min-h-16 dark:prose-invert">
                        <ContentRenderer
                            value={value}
                            format="markdown"
                            streaming={live}
                            holdBack={holdBackPills}
                            transform={(text) => pillsToCode(text)}
                        />
                    </div>
                </div>
            </div>
        </div>
    );
}

const markdown = `# Welcome

This is **markdown** with a [link](#) and \`inline code\`.

- Bullet one
- Bullet two

\`\`\`js
const x = 1;
\`\`\`
`;

const html = `<h1>Welcome</h1>
<p>This is <strong>HTML</strong> with a <a href="#">link</a>.</p>
<ul><li>Bullet one</li><li>Bullet two</li></ul>`;

const UNTRUSTED = "**A reply** with a picture: ![A chart](https://example.com/chart.png)";

export const contentRendererDoc: ComponentDoc = {
    intro: (
        <p>
            Render markdown or HTML to the page with the Fancy aesthetic. By default it
            sanitizes the input (strips <code>&lt;script&gt;</code>,
            <code>&lt;iframe&gt;</code>, <code>javascript:</code> hrefs, event handlers). For
            text from users or a model, also pass{" "}
            <code>sanitize={"{CHAT_CONTENT_POLICY}"}</code>: images become links instead of
            loading by themselves. Extensions plug in custom renderers for shortcodes and
            embeds.
        </p>
    ),
    examples: [
        {
            name: "Markdown",
            description: "`format=\"markdown\"` parses CommonMark.",
            render: () => (
                <div className="prose prose-sm dark:prose-invert">
                    <ContentRenderer value={markdown} format="markdown" />
                </div>
            ),
            code: `const markdown = \`# Welcome
This is **markdown** with a [link](/) and \\\`inline code\\\`.\`;

<ContentRenderer value={markdown} format="markdown" />`,
        },
        {
            name: "HTML",
            description: "`format=\"html\"` renders pre-parsed HTML — still sanitized.",
            render: () => (
                <div className="prose prose-sm dark:prose-invert">
                    <ContentRenderer value={html} format="html" />
                </div>
            ),
            code: `const html = "<h1>Welcome</h1><p>This is <strong>HTML</strong>.</p>";

<ContentRenderer value={html} format="html" />`,
        },
        {
            name: "Auto-detect",
            description: "`format=\"auto\"` sniffs the content — markdown if it has heading / list markers, HTML otherwise.",
            render: () => (
                <div className="prose prose-sm dark:prose-invert">
                    <ContentRenderer value="**Auto-detected** as markdown." format="auto" />
                </div>
            ),
            code: `<ContentRenderer value={content} format="auto" />`,
        },
        {
            name: "sanitize: text you did not write",
            description:
                "Pass the exported CHAT_CONTENT_POLICY for text from users or a model. It keeps prose, lists, tables and code, turns images into links, and drops inline styles, media, ids and other classes. ChatMessage and ChatThread use it by default.",
            render: () => (
                <div className="prose prose-sm dark:prose-invert">
                    <ContentRenderer
                        value={UNTRUSTED}
                        format="markdown"
                        sanitize={CHAT_CONTENT_POLICY}
                    />
                </div>
            ),
            code: `import { CHAT_CONTENT_POLICY, ContentRenderer } from "@particle-academy/react-fancy";

<ContentRenderer value={userInput} format="markdown" sanitize={CHAT_CONTENT_POLICY} />`,
        },
        {
            name: "Custom line spacing",
            description: "Tune paragraph spacing to match your typography.",
            render: () => (
                <div className="prose prose-sm dark:prose-invert">
                    <ContentRenderer value={markdown} format="markdown" lineSpacing={1.8} />
                </div>
            ),
            code: `<ContentRenderer value={markdown} format="markdown" lineSpacing={1.8} />`,
        },
        {
            name: "Copy buttons, and onCopy",
            description:
                "Every code block and table gets a copy button by default. Code copies exactly what is between the fences; a table copies as TSV. copyButtons={false} turns them off, or per kind with { table: false }. onCopy reports each copy: kind, index, text, html and ok. Turn table buttons off with the switch, then copy something.",
            render: () => <CopyButtonsDemo />,
            code: `<ContentRenderer
    value={markdown}
    format="markdown"
    copyButtons={{ code: true, table: false }}
    onCopy={(e) => analytics.track("copy", { kind: e.kind, ok: e.ok })}
/>`,
        },
        {
            name: "clipboardWriter: route the copy yourself",
            description:
                "For a sandboxed window where navigator.clipboard can fail silently, hand the renderer your own writer. It gets { kind, text, html }. Throwing, rejecting, returning false or not settling within 5 s is a failure, and the button says so: a failure is never silent. This writer copies into the panel below; flip the switch and it refuses.",
            render: () => <ClipboardWriterDemo />,
            code: `<ContentRenderer
    value={markdown}
    format="markdown"
    clipboardWriter={(payload) => window.electron.clipboard.write(payload)}
/>`,
        },
        {
            name: "streaming: render a reply while it arrives",
            description:
                "While a reply streams, half of a code fence or a custom tag would flash as raw text. streaming={true} holds an open fence or a registered tag back until it closes; streaming=\"progressive\" shows it as it fills, with no copy button until it closes. Turn streaming off when the stream ends and everything renders.",
            render: () => <StreamingDemo />,
            code: `<ContentRenderer value={soFar} format="markdown" streaming={isStreaming} />

// Show an open block as it fills:
<ContentRenderer value={soFar} format="markdown" streaming={isStreaming ? "progressive" : false} />`,
        },
        {
            name: "holdBack and transform: your own grammar, streamed",
            description:
                "The renderer knows fences and registered tags, not your pills. holdBack(text) returns where to cut a streaming value (or null); the renderer cuts there first, then applies its own fence and tag hold-back, so nothing past either cut shows. transform(text, { streaming }) rewrites the text before it renders, here turning [file:path|label] into inline code; its output is still sanitised unless unsafe.",
            render: () => <HoldBackDemo />,
            code: `<ContentRenderer
    value={soFar}
    format="markdown"
    streaming={isStreaming}
    // Cut at an unfinished pill: the last "[" with no "]" after it.
    holdBack={(text) => {
        const open = text.lastIndexOf("[");
        return open !== -1 && text.indexOf("]", open) === -1 ? open : null;
    }}
    transform={(text, { streaming }) => resolvePills(text)}
/>`,
        },
        {
            name: "fences: render a code fence with your own component",
            description:
                "fences maps a fence language to a component, which receives { code, language, info } in place of the code block. Here fancy-flow's MermaidFence draws each mermaid fence as a diagram. While streaming, a fence reaches its renderer only once it has closed.",
            render: () => (
                <div className="prose prose-sm w-full dark:prose-invert">
                    <ContentRenderer value={MERMAID} format="markdown" fences={{ mermaid: MermaidFence }} />
                </div>
            ),
            code: `import { MermaidFence } from "@particle-academy/fancy-flow";

<ContentRenderer value={markdown} format="markdown" fences={{ mermaid: MermaidFence }} />`,
        },
        {
            name: "markdownLimits: how deep Markdown may nest",
            description:
                "Quotes inside quotes and lists inside lists cost work at every level. maxDepth is how many levels are read, 64 unless you set it. The document and the text inside count too, so these four quotes need 6. Text that nests deeper is shown as plain text, so nothing is lost.",
            render: () => <MarkdownLimitsDemo />,
            code: `<ContentRenderer
    value={message}
    format="markdown"
    markdownLimits={{ maxDepth: 32 }}
/>`,
        },
    ],
    props: [
        { name: "value", type: `string`, default: "—", description: "Raw markdown / HTML to render. Required." },
        { name: "format", type: `"html" | "markdown" | "auto"`, default: `"auto"`, description: "How to parse `value`. `auto` sniffs for markdown markers." },
        { name: "markdownLimits", type: `{ maxDepth?: number }`, default: `{ maxDepth: 64 }`, description: "How many levels of nesting are read. Markdown that nests deeper is shown as plain text." },
        { name: "lineSpacing", type: `number`, default: `1.5`, description: "Multiplier on paragraph line height." },
        { name: "extensions", type: `RenderExtension[]`, default: "—", description: "Per-instance render extensions. Merged with globally-registered extensions via `registerExtension`." },
        { name: "unsafe", type: `boolean`, default: `false`, description: "Skip sanitization. Only set this for content you fully trust (your own server-rendered markdown)." },
        { name: "sanitize", type: `SanitizeHtmlOptions | false`, default: "—", description: "The content policy. Pass `CHAT_CONTENT_POLICY` for untrusted text, or your own allowlist. `false` keeps the default blocklist, for trusted content." },
        { name: "copyButtons", type: `boolean | { code?: boolean; table?: boolean }`, default: `true`, description: "Copy buttons on code blocks and tables. `false` restores the old markup." },
        { name: "onCopy", type: `(event: ContentCopyEvent) => void`, default: "—", description: "After every copy attempt: `{ kind, index, text, html, ok }`." },
        { name: "clipboardWriter", type: `(payload) => void | boolean | Promise<void | boolean>`, default: "ClipboardItem, then writeText", description: "Your own clipboard write. Throw, reject, return `false` or take over 5 s and the copy reports a failure." },
        { name: "streaming", type: `boolean | "progressive"`, default: `false`, description: "`true` holds back an unfinished trailing fence or registered tag; `\"progressive\"` shows it as it fills. The root carries `data-streaming`." },
        { name: "holdBack", type: `(text: string) => number | null`, default: "—", description: "While `streaming`, where to cut for a grammar the renderer does not know (pills). Cut first, then the renderer's own hold-back; a cut outside `0..length-1` is ignored." },
        { name: "transform", type: `(text: string, ctx: { streaming: boolean }) => string`, default: "—", description: "Rewrites the text before it renders, after `holdBack`. Output is still sanitised unless `unsafe`." },
        { name: "fences", type: `Record<string, ContentFenceRenderer>`, default: "—", description: "Fence language to component, which gets `{ code, language, info }` instead of the code block. Keys match any case; markdown only." },
        { name: "className", type: `string`, default: "—", description: "Extra classes on the root wrapper." },
    ],
    notes: (
        <p className="text-xs text-zinc-600 dark:text-zinc-300">
            <strong>Security:</strong> sanitization runs unconditionally unless <code>unsafe</code>
            is true. It strips <code>&lt;script&gt;</code>, <code>&lt;iframe&gt;</code>, event handler
            attributes, and <code>javascript:</code>-URL hrefs. Never enable
            <code>unsafe</code> on untrusted input.
        </p>
    ),
};
