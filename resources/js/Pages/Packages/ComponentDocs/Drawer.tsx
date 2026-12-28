import type { ComponentDoc } from "./types";
import { useState } from "react";
import { Button, Drawer, Heading, Input, Text } from "@particle-academy/react-fancy";
import type { DrawerSide, DrawerSize } from "@particle-academy/react-fancy";

function SideDemo({ side }: { side: DrawerSide }) {
    const [open, setOpen] = useState(false);
    return (
        <>
            <Button onClick={() => setOpen(true)}>{side}</Button>
            <Drawer open={open} onClose={() => setOpen(false)} side={side}>
                <Drawer.Header>
                    <Heading size="md">Drawer · {side}</Heading>
                </Drawer.Header>
                <Drawer.Body>
                    <Text size="sm">
                        Slides in from the <code>{side}</code> edge. Escape, the backdrop, and the
                        close button all call <code>onClose</code>.
                    </Text>
                </Drawer.Body>
                <Drawer.Footer>
                    <Button variant="ghost" onClick={() => setOpen(false)}>Cancel</Button>
                    <Button color="violet" onClick={() => setOpen(false)}>Save</Button>
                </Drawer.Footer>
            </Drawer>
        </>
    );
}

function SizeDemo({ side, size }: { side: DrawerSide; size: DrawerSize }) {
    const [open, setOpen] = useState(false);
    return (
        <>
            <Button onClick={() => setOpen(true)}>{size}</Button>
            <Drawer open={open} onClose={() => setOpen(false)} side={side} size={size}>
                <Drawer.Header>
                    <Heading size="md">{side} · {size}</Heading>
                </Drawer.Header>
                <Drawer.Body>
                    <Text size="sm">
                        On a {side === "top" || side === "bottom" ? "vertical" : "horizontal"} edge,
                        <code> size</code> sets the {side === "top" || side === "bottom" ? "height" : "width"}.
                    </Text>
                </Drawer.Body>
            </Drawer>
        </>
    );
}

/** A drawer with no close button, so something inside it must close it. */
function UnclosableDemo() {
    const [open, setOpen] = useState(true);
    return (
        <Drawer.Container className="h-56 w-full rounded-lg border border-zinc-200 dark:border-zinc-800">
            <div className="p-4">
                <Button size="sm" onClick={() => setOpen(true)} disabled={open}>
                    Reopen
                </Button>
            </div>
            <Drawer open={open} onClose={() => setOpen(false)} attach="container" side="bottom" size="sm">
                <Drawer.Header closable={false}>
                    <Heading as="h3" size="md">Finish setting up</Heading>
                </Drawer.Header>
                <Drawer.Body>
                    <Text size="sm">No close button — so give the user another way out.</Text>
                    <Button className="mt-3" size="sm" onClick={() => setOpen(false)}>
                        Save and close
                    </Button>
                </Drawer.Body>
            </Drawer>
        </Drawer.Container>
    );
}

/** A translated page: the icon-only close button needs a translated name too. */
function LocalisedCloseDemo() {
    const [open, setOpen] = useState(false);
    return (
        <>
            <Button onClick={() => setOpen(true)}>Ouvrir les filtres</Button>
            <Drawer open={open} onClose={() => setOpen(false)}>
                <Drawer.Header closeLabel="Fermer">
                    <Heading size="md">Filtres</Heading>
                </Drawer.Header>
                <Drawer.Body>
                    <Text size="sm">
                        Le bouton de fermeture s&apos;annonce « Fermer », pas « Close ».
                    </Text>
                </Drawer.Body>
            </Drawer>
        </>
    );
}

/** The attached form — a drawer that stays inside its own box rather than the viewport. */
function AttachedDemo() {
    const [open, setOpen] = useState(false);
    return (
        <Drawer.Container className="h-64 rounded-xl border border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900/40">
            <div className="flex h-full flex-col items-start gap-3 p-4">
                <Heading size="sm">A card, a layout pane, a prompt-input shell</Heading>
                <Text size="sm">
                    This drawer is scoped to the bordered box, not the page. No portal, no body
                    scroll lock, no focus trap — it is a panel, not a dialog.
                </Text>
                <Button onClick={() => setOpen(true)}>Open filters</Button>
            </div>

            <Drawer open={open} onClose={() => setOpen(false)} attach="container" side="bottom" size="sm">
                <Drawer.Header>Filters</Drawer.Header>
                <Drawer.Body>
                    <Text size="sm">Scoped to the container it was rendered in.</Text>
                </Drawer.Body>
            </Drawer>
        </Drawer.Container>
    );
}

/** keepMounted: what was typed (or an <audio> that is playing) survives close and reopen. */
function KeepMountedDemo() {
    const [open, setOpen] = useState(false);
    return (
        <Drawer.Container className="h-64 rounded-xl border border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900/40">
            <div className="flex h-full flex-col items-start gap-3 p-4">
                <Text size="sm">
                    Type a note, close the drawer, open it again: the note is still there, because the
                    drawer's children never unmounted.
                </Text>
                <Button onClick={() => setOpen((o) => !o)}>{open ? "Close the note" : "Open the note"}</Button>
            </div>

            <Drawer open={open} onClose={() => setOpen(false)} attach="container" side="bottom" size="sm" keepMounted>
                <Drawer.Header>Note</Drawer.Header>
                <Drawer.Body>
                    <Input aria-label="Note" placeholder="Anything" />
                </Drawer.Body>
            </Drawer>
        </Drawer.Container>
    );
}

export const drawerDoc: ComponentDoc = {
    intro: (
        <p>
            A panel that slides in from any edge. Always controlled — bind <code>open</code> and
            <code>onClose</code> to your own state. Compound: <code>Drawer.Header</code>,
            <code>Drawer.Body</code>, <code>Drawer.Footer</code>. Where <code>Modal</code> is
            always centered over the page, a Drawer anchors to an edge and can be scoped to a
            container instead of the viewport.
        </p>
    ),
    examples: [
        {
            name: "Sides",
            description:
                "side takes start, end, left, right, top, or bottom. Default is end. start and end are logical: end is the right edge in a left-to-right page and the left edge under dir=\"rtl\". left and right stay physical.",
            render: () => (
                <div className="flex flex-wrap gap-2">
                    <SideDemo side="start" />
                    <SideDemo side="end" />
                    <SideDemo side="left" />
                    <SideDemo side="right" />
                    <SideDemo side="top" />
                    <SideDemo side="bottom" />
                </div>
            ),
            code: `const [open, setOpen] = useState(false);

<Button onClick={() => setOpen(true)}>Open</Button>
<Drawer open={open} onClose={() => setOpen(false)} side="right">
    <Drawer.Header>
        <Heading size="md">Title</Heading>
    </Drawer.Header>
    <Drawer.Body>
        <Text size="sm">Body content.</Text>
    </Drawer.Body>
    <Drawer.Footer>
        <Button variant="ghost" onClick={() => setOpen(false)}>Cancel</Button>
        <Button color="violet" onClick={() => setOpen(false)}>Save</Button>
    </Drawer.Footer>
</Drawer>`,
        },
        {
            name: "Size follows the drawer's own axis",
            description:
                "size sets WIDTH on the left/right edges and HEIGHT on top/bottom — one scale, so it reads the same whichever edge you attach to.",
            render: () => (
                <div className="space-y-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="w-28 text-xs text-zinc-500">right (width)</span>
                        <SizeDemo side="right" size="sm" />
                        <SizeDemo side="right" size="md" />
                        <SizeDemo side="right" size="lg" />
                        <SizeDemo side="right" size="xl" />
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="w-28 text-xs text-zinc-500">bottom (height)</span>
                        <SizeDemo side="bottom" size="sm" />
                        <SizeDemo side="bottom" size="md" />
                        <SizeDemo side="bottom" size="lg" />
                        <SizeDemo side="bottom" size="xl" />
                    </div>
                </div>
            ),
            code: `// width, because the edge is horizontal
<Drawer side="right" size="lg" open={open} onClose={onClose}>…</Drawer>

// height, because the edge is vertical
<Drawer side="bottom" size="lg" open={open} onClose={onClose}>…</Drawer>`,
        },
        {
            name: "Attached to a container",
            description:
                "attach=\"container\" keeps the drawer inside its own box — a Card, a layout pane, or the shell around a prompt input.",
            render: () => <AttachedDemo />,
            code: `<Drawer.Container className="h-64 rounded-xl border">
    <YourContent />

    <Drawer open={open} onClose={close} attach="container" side="bottom" size="sm">
        <Drawer.Header>Filters</Drawer.Header>
        <Drawer.Body>Scoped to the container.</Drawer.Body>
    </Drawer>
</Drawer.Container>`,
        },
        {
            name: "keepMounted",
            description:
                "By default a Drawer unmounts its children when it closes. keepMounted keeps them in the tree, hidden, inert and aria-hidden, so their state and DOM identity survive: a half-typed form, or an <audio> element that keeps playing (the showcase radio in the header is one). Focus trap, scroll lock and Escape still apply only while open.",
            render: () => <KeepMountedDemo />,
            code: `<Drawer open={open} onClose={close} keepMounted>
    <Drawer.Header>Radio</Drawer.Header>
    <Drawer.Body>
        {/* Closing hides this; it does not stop it. */}
        <StreamingAudio stations={stations} value={value} onChange={setValue} />
    </Drawer.Body>
</Drawer>`,
        },
        {
            name: "Drawer.Header — closable",
            description:
                "The close button is on by default. Turn it off for a drawer the user must resolve rather than dismiss — an unsaved-changes prompt, a required step. Do that only when something else in the drawer closes it, or you have built a trap.",
            // Inside a real (attached) Drawer: since react-fancy 6.11.0 the
            // compound parts read the Drawer's context and throw outside one,
            // which took the whole Examples tab down with this demo.
            render: () => <UnclosableDemo />,
            code: `<Drawer.Header closable={false}>
    <Heading as="h3">Finish setting up</Heading>
</Drawer.Header>

{/* Something else MUST close it. */}
<Button onClick={close}>Save and close</Button>`,
        },
        {
            name: "Drawer.Header — closeLabel",
            description:
                "The close button is an icon, so its accessible name is a string: \"Close\" by default. Pass your locale's word with closeLabel, or a screen reader announces English in the middle of a translated page.",
            render: () => <LocalisedCloseDemo />,
            code: `<Drawer open={open} onClose={() => setOpen(false)}>
    <Drawer.Header closeLabel="Fermer">
        <Heading size="md">Filtres</Heading>
    </Drawer.Header>
    <Drawer.Body>…</Drawer.Body>
</Drawer>`,
        },
    ],
    props: [
        { name: "open", type: `boolean`, default: "—", description: "Controlled open state.", required: true },
        { name: "onClose", type: `() => void`, default: "—", description: "Called on Escape, backdrop click, or the close button.", required: true },
        { name: "side", type: `"start" | "end" | "left" | "right" | "top" | "bottom"`, default: `"end"`, description: "Edge the drawer anchors to and slides in from. start / end follow the writing direction; left / right are physical." },
        { name: "size", type: `"sm" | "md" | "lg" | "xl" | "full"`, default: `"md"`, description: "Extent along the drawer's own axis — width on left/right, height on top/bottom." },
        { name: "attach", type: `"viewport" | "container"`, default: `"viewport"`, description: "`viewport` portals and fixes to the screen; `container` stays inside the nearest positioned ancestor." },
        { name: "backdrop", type: `boolean`, default: `true`, description: "Render the scrim behind the panel." },
        { name: "dismissOnBackdrop", type: `boolean`, default: `true`, description: "Clicking the scrim calls `onClose`." },
        { name: "dismissOnEscape", type: `boolean`, default: `true`, description: "Escape calls `onClose`." },
        { name: "keepMounted", type: `boolean`, default: `false`, description: "Keep the children mounted while closed (hidden, inert, aria-hidden), so their state and DOM identity survive close and reopen." },
        { name: "returnFocusTo", type: `() => HTMLElement | null`, default: "—", description: "Viewport form: where the focus goes on close when the element that opened the drawer cannot take it back. See the Modal example." },
        { name: "children", type: `ReactNode`, default: "—", description: "Compound parts: `Drawer.Header`, `Drawer.Body`, `Drawer.Footer`." },
        { name: "className", type: `string`, default: "—", description: "Extra classes on the drawer panel." },
        { name: "Drawer.Header — closable", type: `boolean`, default: `true`, description: "Show the close button. Turn it off only when something else in the drawer closes it." },
        { name: "Drawer.Header — closeLabel", type: `string`, default: `"Close"`, description: "Accessible name of the close button. Pass your locale's word." },
    ],
    notes: (
        <div className="space-y-2 text-xs text-zinc-600 dark:text-zinc-300">
            <p>
                <strong>Viewport vs container.</strong> Only the viewport form is a dialog: it
                portals, locks body scroll, traps focus, and sets <code>aria-modal</code>. The
                container form does none of those on purpose — trapping focus inside a card would
                strand keyboard users there.
            </p>
            <p>
                <strong>Container needs a positioned ancestor.</strong> An absolute drawer resolves
                against the nearest positioned parent, so without one it escapes to the viewport and
                looks like <code>attach</code> was ignored. <code>Drawer.Container</code> supplies
                the <code>relative overflow-hidden</code> anchor; any element with those classes
                works just as well.
            </p>
            <p>
                <strong>Reduced motion.</strong> The slide collapses to ~0 duration rather than being
                disabled, because unmount is driven by <code>animationend</code>.
            </p>
        </div>
    ),
};
