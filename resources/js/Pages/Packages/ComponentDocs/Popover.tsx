import type { ComponentDoc } from "./types";
import { useState } from "react";
import { Button, Heading, Popover, Text } from "@particle-academy/react-fancy";

/** The button does its own work; the popover is only the message beside it. */
function MessageDemo() {
    const [message, setMessage] = useState("");
    return (
        <>
            <Popover open={message !== ""} onOpenChange={(open) => !open && setMessage("")} placement="right">
                <Popover.Anchor>
                    <Button data-popover-anchor-demo="" onClick={() => setMessage("Link copied")}>Copy link</Button>
                </Popover.Anchor>
                <Popover.Content role="presentation" aria-hidden="true" className="px-3 py-2">
                    <Text size="xs">{message}</Text>
                </Popover.Content>
            </Popover>
            <span role="status" className="sr-only">{message}</span>
        </>
    );
}

export const popoverDoc: ComponentDoc = {
    intro: (
        <p>
            A floating panel anchored to a trigger — like a richer cousin of <code>Tooltip</code>
            that can hold any content (forms, lists, actions). Click-to-open by default;
            opt-in <code>hover</code> mode is available. It flips when there is no room, and content
            taller than the window scrolls inside it.
        </p>
    ),
    examples: [
        {
            name: "Click (uncontrolled)",
            description: "The simplest form — Popover manages its own open state.",
            render: () => (
                <Popover>
                    <Popover.Trigger>
                        <Button variant="ghost">Show details</Button>
                    </Popover.Trigger>
                    <Popover.Content className="w-64 p-3">
                        <Heading size="sm">Details</Heading>
                        <Text size="xs" className="mt-1">Floating panel anchored to the trigger. Click outside to dismiss.</Text>
                    </Popover.Content>
                </Popover>
            ),
            code: `<Popover>
    <Popover.Trigger>
        <Button variant="ghost">Show details</Button>
    </Popover.Trigger>
    <Popover.Content className="w-64 p-3">
        <Heading size="sm">Details</Heading>
        <Text size="xs">Floating panel anchored to the trigger.</Text>
    </Popover.Content>
</Popover>`,
        },
        {
            name: "Hover",
            description: "Set `hover` to open on hover. Pair with `hoverDelay` / `hoverCloseDelay` to tune the open/close feel.",
            render: () => (
                <Popover hover hoverDelay={150} hoverCloseDelay={250}>
                    <Popover.Trigger>
                        <Button variant="ghost">Hover me</Button>
                    </Popover.Trigger>
                    <Popover.Content className="w-56 p-2">
                        <Text size="xs">Opens on hover with a short delay.</Text>
                    </Popover.Content>
                </Popover>
            ),
            code: `<Popover hover hoverDelay={150} hoverCloseDelay={250}>
    <Popover.Trigger><Button>Hover me</Button></Popover.Trigger>
    <Popover.Content className="w-56 p-2">
        <Text size="xs">Opens on hover.</Text>
    </Popover.Content>
</Popover>`,
        },
        {
            name: "Placement",
            description: "Hint a preferred placement; it flips automatically if there isn't room.",
            render: () => (
                <Popover placement="right" offset={8}>
                    <Popover.Trigger>
                        <Button variant="ghost">Open to the right</Button>
                    </Popover.Trigger>
                    <Popover.Content className="w-48 p-2">
                        <Text size="xs">Placement: right.</Text>
                    </Popover.Content>
                </Popover>
            ),
            code: `<Popover placement="right" offset={8}>
    <Popover.Trigger>…</Popover.Trigger>
    <Popover.Content>…</Popover.Content>
</Popover>`,
        },
        {
            name: "A popover that is a menu",
            description:
                "The trigger's aria-haspopup is \"dialog\" by default, since 6.23.0 (it was \"true\", which screen readers announce as a menu). When the content really is a menu or a list of options, say so with haspopup=\"menu\" or \"listbox\", and give the content the matching role.",
            render: () => (
                <Popover haspopup="menu">
                    <Popover.Trigger>
                        <Button variant="ghost">Sort by</Button>
                    </Popover.Trigger>
                    <Popover.Content role="menu" className="flex w-44 flex-col p-1">
                        <Button variant="ghost" size="sm" role="menuitem">Newest</Button>
                        <Button variant="ghost" size="sm" role="menuitem">Oldest</Button>
                    </Popover.Content>
                </Popover>
            ),
            code: `<Popover haspopup="menu">
    <Popover.Trigger><Button variant="ghost">Sort by</Button></Popover.Trigger>
    <Popover.Content role="menu">
        <Button variant="ghost" role="menuitem">Newest</Button>
        <Button variant="ghost" role="menuitem">Oldest</Button>
    </Popover.Content>
</Popover>`,
        },
        {
            name: "A message beside a control",
            description:
                "Popover.Anchor (6.38.0) only says where the popover appears. It adds no button and no ARIA, so a control that does its own work stays exactly what it is. Your app opens and closes the popover. For text that only informs, keep one status element on the page for screen readers, as here.",
            render: () => <MessageDemo />,
            code: `const [message, setMessage] = useState("");

<Popover open={message !== ""} onOpenChange={(open) => !open && setMessage("")}>
    <Popover.Anchor>
        <Button onClick={() => setMessage("Link copied")}>Copy link</Button>
    </Popover.Anchor>
    <Popover.Content role="presentation" aria-hidden="true">{message}</Popover.Content>
</Popover>
<span role="status" className="sr-only">{message}</span>`,
        },
        {
            name: "Controlled",
            description: "Bind `open` + `onOpenChange` when other UI needs to drive the popover.",
            render: () => (
                <Popover open onOpenChange={() => {}}>
                    <Popover.Trigger>
                        <Button variant="ghost">Always open</Button>
                    </Popover.Trigger>
                    <Popover.Content className="w-56 p-2">
                        <Text size="xs">Externally controlled.</Text>
                    </Popover.Content>
                </Popover>
            ),
            code: `const [open, setOpen] = useState(false);

<Popover open={open} onOpenChange={setOpen}>
    <Popover.Trigger>…</Popover.Trigger>
    <Popover.Content>…</Popover.Content>
</Popover>`,
        },
    ],
    props: [
        { name: "open", type: `boolean`, default: "—", description: "Controlled open state. Use with `onOpenChange`." },
        { name: "defaultOpen", type: `boolean`, default: `false`, description: "Initial open state when uncontrolled." },
        { name: "onOpenChange", type: `(open: boolean) => void`, default: "—", description: "Called when the open state changes." },
        { name: "placement", type: `Placement`, default: `"bottom"`, description: "Preferred placement (`top`, `bottom`, `left`, `right` + `-start` / `-end`). Auto-flips on collision." },
        { name: "offset", type: `number`, default: `8`, description: "Pixel gap between trigger and floating panel." },
        { name: "hover", type: `boolean`, default: `false`, description: "Open on hover instead of click." },
        { name: "hoverDelay", type: `number`, default: `200`, description: "Milliseconds to wait before opening on hover-in." },
        { name: "hoverCloseDelay", type: `number`, default: `300`, description: "Milliseconds to wait before closing on hover-out — keeps the popover navigable." },
        { name: "haspopup", type: `"dialog" | "menu" | "listbox" | "tree" | "grid"`, default: `"dialog"`, description: "The trigger's `aria-haspopup`. Not set in `hover` mode, where activation opens nothing." },
        { name: "children", type: `ReactNode`, default: "—", description: "Should contain a `Popover.Content` and a `Popover.Trigger`, a `Popover.Anchor`, or both." },
    ],
};
