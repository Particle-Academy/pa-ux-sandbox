import type { ComponentDoc } from "./types";
import { useRef, useState } from "react";
import { Button, Heading, Input, Modal, Text } from "@particle-academy/react-fancy";

function ModalDemo({ size, label }: { size?: "sm" | "md" | "lg" | "xl" | "full"; label: string }) {
    const [open, setOpen] = useState(false);
    return (
        <>
            <Button onClick={() => setOpen(true)} data-modal-demo={size ?? "md"}>{label}</Button>
            <Modal open={open} onClose={() => setOpen(false)} size={size}>
                <Modal.Header>
                    <Heading size="md">Modal · {size ?? "md"}</Heading>
                </Modal.Header>
                <Modal.Body>
                    <Text size="sm">
                        Modals are controlled — bind <code>open</code> + <code>onClose</code> to your own state.
                        Escape and backdrop click both invoke <code>onClose</code>.
                    </Text>
                </Modal.Body>
                <Modal.Footer>
                    <div className="flex justify-end gap-2">
                        <Button variant="ghost" onClick={() => setOpen(false)}>Cancel</Button>
                        <Button color="violet" onClick={() => setOpen(false)}>OK</Button>
                    </div>
                </Modal.Footer>
            </Modal>
        </>
    );
}

/** A translated page: the icon-only close button needs a translated name too. */
function LocalisedCloseDemo() {
    const [open, setOpen] = useState(false);
    return (
        <>
            <Button onClick={() => setOpen(true)}>Ouvrir la fenêtre</Button>
            <Modal open={open} onClose={() => setOpen(false)}>
                <Modal.Header closeLabel="Fermer">
                    <Heading size="md">Confirmer</Heading>
                </Modal.Header>
                <Modal.Body>
                    <Text size="sm">Le bouton de fermeture s&apos;annonce « Fermer », pas « Close ».</Text>
                </Modal.Body>
            </Modal>
        </>
    );
}

/** A form around the body and footer, longer than the window. */
function LongFormDemo() {
    const [open, setOpen] = useState(false);
    const close = () => setOpen(false);
    return (
        <>
            <Button onClick={() => setOpen(true)} data-modal-long-demo="">Open a long form</Button>
            <Modal open={open} onClose={close}>
                <Modal.Header>
                    <Heading size="md">New client</Heading>
                </Modal.Header>
                <form onSubmit={(event) => { event.preventDefault(); close(); }}>
                    <Modal.Body className="flex flex-col gap-4">
                        {["Name", "Company", "Role", "Email", "Phone", "Street", "City", "Postcode", "Country", "Language", "Time zone", "Referred by", "Budget", "Start date", "Goal", "Notes"].map((label) => (
                            <Input key={label} label={label} />
                        ))}
                    </Modal.Body>
                    <Modal.Footer>
                        <Button type="button" variant="ghost" onClick={close}>Cancel</Button>
                        <Button type="submit">Save</Button>
                    </Modal.Footer>
                </form>
            </Modal>
        </>
    );
}

/** keepMounted: a half-filled form survives closing the modal. */
function KeepMountedDemo() {
    const [open, setOpen] = useState(false);
    return (
        <>
            <Button onClick={() => setOpen(true)}>Open the draft</Button>
            <Modal open={open} onClose={() => setOpen(false)} keepMounted>
                <Modal.Header>
                    <Heading size="md">Draft</Heading>
                </Modal.Header>
                <Modal.Body>
                    <Text size="sm">Type something, close, reopen: it is still here.</Text>
                    <Input className="mt-3" aria-label="Draft" placeholder="Anything" />
                </Modal.Body>
            </Modal>
        </>
    );
}

/** The save removes the button that opened the dialog, so the focus goes to the heading. */
function ReturnFocusDemo() {
    const [open, setOpen] = useState(false);
    const [saved, setSaved] = useState(false);
    const headingRef = useRef<HTMLHeadingElement>(null);
    return (
        <div className="flex flex-col items-start gap-3">
            <Heading ref={headingRef} as="h3" size="sm" tabIndex={-1}>
                {saved ? "Address saved" : "No address yet"}
            </Heading>
            {saved ? (
                <Button key="again" size="sm" variant="ghost" onClick={() => setSaved(false)}>Start again</Button>
            ) : (
                <Button key="add" onClick={() => setOpen(true)}>Add an address</Button>
            )}
            <Modal open={open} onClose={() => setOpen(false)} returnFocusTo={() => headingRef.current}>
                <Modal.Header>
                    <Heading size="md">Add an address</Heading>
                </Modal.Header>
                <Modal.Body>
                    <Input aria-label="Address" placeholder="Street and number" />
                </Modal.Body>
                <Modal.Footer>
                    <Button color="violet" onClick={() => { setSaved(true); setOpen(false); }}>Save</Button>
                </Modal.Footer>
            </Modal>
        </div>
    );
}

export const modalDoc: ComponentDoc = {
    intro: (
        <p>
            Centered overlay dialog. Always controlled — bind <code>open</code> and
            <code>onClose</code> to your component state. Compound: <code>Modal.Header</code>,
            <code>Modal.Body</code>, <code>Modal.Footer</code>. Escape, backdrop click, and the
            close button all call <code>onClose</code>.
        </p>
    ),
    examples: [
        {
            name: "Default (md)",
            render: () => <ModalDemo label="Open default modal" />,
            code: `const [open, setOpen] = useState(false);

<Button onClick={() => setOpen(true)}>Open modal</Button>
<Modal open={open} onClose={() => setOpen(false)}>
    <Modal.Header>
        <Heading size="md">Title</Heading>
    </Modal.Header>
    <Modal.Body>
        <Text size="sm">Body content.</Text>
    </Modal.Body>
    <Modal.Footer>
        <div className="flex justify-end gap-2">
            <Button variant="ghost" onClick={() => setOpen(false)}>Cancel</Button>
            <Button color="violet" onClick={() => setOpen(false)}>OK</Button>
        </div>
    </Modal.Footer>
</Modal>`,
        },
        {
            name: "Sizes",
            description: "Five preset widths — sm (~24rem), md (~32rem), lg (~48rem), xl (~64rem), full (viewport).",
            render: () => (
                <div className="flex flex-wrap gap-2">
                    <ModalDemo size="sm" label="sm" />
                    <ModalDemo size="md" label="md" />
                    <ModalDemo size="lg" label="lg" />
                    <ModalDemo size="xl" label="xl" />
                    <ModalDemo size="full" label="full" />
                </div>
            ),
            code: `<Modal size="sm" open={open} onClose={onClose}>…</Modal>
<Modal size="md" open={open} onClose={onClose}>…</Modal>
<Modal size="lg" open={open} onClose={onClose}>…</Modal>
<Modal size="xl" open={open} onClose={onClose}>…</Modal>
<Modal size="full" open={open} onClose={onClose}>…</Modal>`,
        },
        {
            name: "Modal.Header — closeLabel",
            description:
                "The close button is an icon, so its accessible name is a string: \"Close\" by default. Pass your locale's word with closeLabel, or a screen reader announces English in the middle of a translated page.",
            render: () => <LocalisedCloseDemo />,
            code: `<Modal open={open} onClose={() => setOpen(false)}>
    <Modal.Header closeLabel="Fermer">
        <Heading size="md">Confirmer</Heading>
    </Modal.Header>
    <Modal.Body>…</Modal.Body>
</Modal>`,
        },
        {
            name: "Long content",
            description:
                "A modal is never taller than the window. The body scrolls and the header and footer stay in view, also when a form wraps the body and footer (6.37.0). You add no max-height or scroll wrapper.",
            render: () => <LongFormDemo />,
            code: `<Modal open={open} onClose={close}>
    <Modal.Header>New client</Modal.Header>
    <form onSubmit={save}>
        <Modal.Body>{/* any number of fields */}</Modal.Body>
        <Modal.Footer><Button type="submit">Save</Button></Modal.Footer>
    </form>
</Modal>`,
        },
        {
            name: "keepMounted",
            description:
                "By default a Modal unmounts its children when it closes. keepMounted keeps them in the tree, hidden, inert and aria-hidden, so a half-filled form or a playing <audio> survives close and reopen. Focus trap, scroll lock and Escape still apply only while open.",
            render: () => <KeepMountedDemo />,
            code: `<Modal open={open} onClose={() => setOpen(false)} keepMounted>
    <Modal.Header>
        <Heading size="md">Draft</Heading>
    </Modal.Header>
    <Modal.Body>
        <Input aria-label="Draft" />
    </Modal.Body>
</Modal>`,
        },
        {
            name: "returnFocusTo",
            description:
                "Closing gives the focus back to the button that opened the dialog. When the save removes that button, returnFocusTo names the element to focus instead. A heading is a safe choice (give it tabIndex={-1}); avoid a button that approves, pays or deletes.",
            render: () => <ReturnFocusDemo />,
            code: `const headingRef = useRef<HTMLHeadingElement>(null);

<Heading ref={headingRef} tabIndex={-1}>Address saved</Heading>

<Modal open={open} onClose={close} returnFocusTo={() => headingRef.current}>
    …
</Modal>`,
        },
    ],
    props: [
        { name: "open", type: `boolean`, default: "—", description: "Controlled open state. Required." },
        { name: "onClose", type: `() => void`, default: "—", description: "Called when Escape, the backdrop, or the close button is pressed. Required." },
        { name: "size", type: `"sm" | "md" | "lg" | "xl" | "full"`, default: `"md"`, description: "Modal width preset. `full` fills the viewport (good for app-like flows)." },
        { name: "keepMounted", type: `boolean`, default: `false`, description: "Keep the children mounted while closed (hidden, inert, aria-hidden), so their state and DOM identity survive close and reopen." },
        { name: "returnFocusTo", type: `() => HTMLElement | null`, default: "—", description: "Where the focus goes on close when the element that opened the dialog cannot take it back." },
        { name: "children", type: `ReactNode`, default: "—", description: "Compound parts: `Modal.Header`, `Modal.Body`, `Modal.Footer`." },
        { name: "className", type: `string`, default: "—", description: "Extra classes on the modal panel." },
        { name: "Modal.Header — closeLabel", type: `string`, default: `"Close"`, description: "Accessible name of the close button. Pass your locale's word." },
    ],
    notes: (
        <p className="text-xs text-zinc-600 dark:text-zinc-300">
            <strong>Accessibility:</strong> the panel traps focus while open, returns focus to
            the trigger on close, and labels itself via the <code>Modal.Header</code> content.
            Mount only one modal at a time — opening another while one is open will stack.
        </p>
    ),
};
