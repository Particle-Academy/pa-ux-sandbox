import type { ComponentDoc } from "./types";
import { useState, type FormEvent } from "react";
import { Autocomplete, Button, Text } from "@particle-academy/react-fancy";

const fruits = [
    { value: "apple", label: "Apple" },
    { value: "banana", label: "Banana" },
    { value: "blueberry", label: "Blueberry" },
    { value: "cherry", label: "Cherry" },
    { value: "dragonfruit", label: "Dragonfruit" },
    { value: "grape", label: "Grape" },
    { value: "kiwi", label: "Kiwi" },
    { value: "mango", label: "Mango" },
    { value: "orange", label: "Orange" },
    { value: "papaya", label: "Papaya" },
    { value: "pear", label: "Pear" },
    { value: "strawberry", label: "Strawberry" },
];

function ControlledDemo() {
    const [value, setValue] = useState("kiwi");
    return (
        <div className="w-full max-w-sm space-y-2">
            <Autocomplete aria-label="Fruit" value={value} onChange={setValue} options={fruits} />
            <Button size="sm" variant="ghost" onClick={() => setValue("mango")}>Set to Mango</Button>
        </div>
    );
}

/** `name` submits the option's value, never the text in the field. */
function FormDemo() {
    const [sent, setSent] = useState<string | null>(null);
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setSent(String(new FormData(event.currentTarget).get("fruit") ?? ""));
    };
    return (
        <form onSubmit={submit} className="w-full max-w-sm space-y-3">
            <Autocomplete
                label="Favourite fruit"
                description="Choose one from the list."
                name="fruit"
                required
                options={fruits}
            />
            <Button type="submit" size="sm">Send</Button>
            {sent !== null && (
                <Text size="sm" role="status">{sent === "" ? "Sent an empty value: nothing was chosen." : `Sent: ${sent}`}</Text>
            )}
        </form>
    );
}

export const autocompleteDoc: ComponentDoc = {
    intro: (
        <p>
            A type-to-filter combobox. Pass a static <code>options</code> list (filtering is
            handled internally), or pair with <code>onSearch</code> to fetch from a server.
            Controlled (<code>value</code> + <code>onChange</code>) or uncontrolled
            (<code>defaultValue</code>).
        </p>
    ),
    examples: [
        {
            name: "Default",
            description: "Static list — internal filter matches on the option `label`.",
            render: () => (
                <div className="w-full max-w-sm">
                    <Autocomplete options={fruits} placeholder="Pick a fruit…" />
                </div>
            ),
            code: `const fruits = [
    { value: "apple", label: "Apple" },
    { value: "banana", label: "Banana" },
    …
];

<Autocomplete options={fruits} placeholder="Pick a fruit…" />`,
        },
        {
            name: "Controlled",
            description: "Bind `value` + `onChange` to your own state. The field shows the label of the selected option and follows changes your app makes.",
            render: () => <ControlledDemo />,
            code: `const [value, setValue] = useState("kiwi");

<Autocomplete value={value} onChange={setValue} options={fruits} />`,
        },
        {
            name: "In a form",
            description:
                "`label`, `description`, `error` and `required` wrap the input in a Field, and `name` submits the selected option's value. Typed text that was never chosen submits an empty value, so check it on the server.",
            render: () => <FormDemo />,
            code: `<Autocomplete
    label="Favourite fruit"
    description="Choose one from the list."
    name="fruit"
    required
    options={fruits}
/>`,
        },
        {
            name: "Server-side search",
            description: "Use `onSearch` to debounce-fetch options on each keystroke.",
            render: () => (
                <div className="w-full max-w-sm">
                    <Autocomplete options={fruits.slice(0, 4)} onSearch={() => {}} placeholder="Type to search…" />
                </div>
            ),
            code: `const [options, setOptions] = useState<AutocompleteOption[]>([]);
const [loading, setLoading] = useState(false);

const onSearch = useDebounce(async (query) => {
    setLoading(true);
    const res = await fetch(\`/api/search?q=\${encodeURIComponent(query)}\`);
    setOptions(await res.json());
    setLoading(false);
}, 200);

<Autocomplete options={options} loading={loading} onSearch={onSearch} />`,
        },
        {
            name: "Empty message",
            description: "Override the no-results message with a string or any ReactNode.",
            render: () => (
                <div className="w-full max-w-sm">
                    <Autocomplete options={[]} emptyMessage="Nothing matches — try a different word." />
                </div>
            ),
            code: `<Autocomplete options={[]} emptyMessage="Nothing matches." />`,
        },
        {
            name: "Disabled",
            render: () => (
                <div className="w-full max-w-sm">
                    <Autocomplete options={fruits} disabled placeholder="Disabled" />
                </div>
            ),
            code: `<Autocomplete options={fruits} disabled />`,
        },
        {
            name: "mode — edit against view",
            description:
                "\"edit\" (the default) renders the control; \"view\" renders the value as plain text. One prop turns a form into its own read-only summary, so a detail page and its edit form are the same markup rather than two that drift. Inside a <Form> the mode comes from context, and an explicit prop here wins.",
            render: () => (
                <div className="grid w-full gap-4 sm:grid-cols-2">
                    <div>
                        <p className="mb-1 text-xs font-medium text-zinc-500">mode="edit"</p>
                        <Autocomplete aria-label="City" defaultValue="Berlin" options={[{ value: "Berlin", label: "Berlin" }, { value: "Bern", label: "Bern" }, { value: "Bergen", label: "Bergen" }]} mode="edit" />
                    </div>
                    <div>
                        <p className="mb-1 text-xs font-medium text-zinc-500">mode="view"</p>
                        <Autocomplete value="Berlin" options={[{ value: "Berlin", label: "Berlin" }, { value: "Bern", label: "Bern" }, { value: "Bergen", label: "Bergen" }]} mode="view" />
                    </div>
                </div>
            ),
            code: `{/* The same markup reads as a form or as a summary. */}
<Autocomplete value={value} onChange={setValue} mode={editing ? "edit" : "view"} />`,
        },
    ],
    props: [
        { name: "options", type: `AutocompleteOption[]`, default: "—", description: "Options list — `{ value, label, disabled? }`." },
        { name: "value", type: `string`, default: "—", description: "Controlled selected `value`. Use with `onChange`." },
        { name: "defaultValue", type: `string`, default: "—", description: "Initial selected `value` (uncontrolled)." },
        { name: "onChange", type: `(value: string) => void`, default: "—", description: "Called when a user picks an option." },
        { name: "onSearch", type: `(query: string) => void`, default: "—", description: "Called as the user types. Use for server-side search." },
        { name: "placeholder", type: `string`, default: "—", description: "Input placeholder." },
        { name: "label", type: `string`, default: "—", description: "Field label, tied to the input." },
        { name: "labelHidden", type: `boolean`, default: `false`, description: "Hide the label visually and keep it for assistive tech." },
        { name: "description", type: `string`, default: "—", description: "Help text for the field. Hidden while there is an error." },
        { name: "error", type: `string`, default: "—", description: "Error text. Marks the input invalid." },
        { name: "required", type: `boolean`, default: `false`, description: "The browser refuses an empty field. Text typed without choosing an option still passes." },
        { name: "name", type: `string`, default: "—", description: "Submit the selected `value` under this name. Edited text that was not chosen submits an empty value." },
        { name: "id", type: `string`, default: "—", description: "Id of the input." },
        { name: "aria-label / aria-labelledby", type: `string`, default: "—", description: "Name the input and its open list when there is no `label`." },
        { name: "aria-describedby", type: `string`, default: "—", description: "Ids of extra descriptions, added to the field's own." },
        { name: "loading", type: `boolean`, default: `false`, description: "Show a loading spinner in the popover." },
        { name: "emptyMessage", type: `ReactNode`, default: `"No results"`, description: "Message when there are no matching options." },
        { name: "disabled", type: `boolean`, default: `false`, description: "Disable the input." },
        { name: "className", type: `string`, default: "—", description: "Extra classes on the input wrapper." },
        { name: "mode", type: `"edit" | "view"`, default: `"edit"`, description: "`edit` renders the control, `view` renders the value as text. Falls back to `<Form>` context." },
    ],
};
