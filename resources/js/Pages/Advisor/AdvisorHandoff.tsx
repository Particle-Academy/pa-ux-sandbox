import { useState } from "react";
import { Button, Card, Heading, Text } from "@particle-academy/react-fancy";

/** Server-authored registry metadata, displayed and copied as plain text. */
export default function AdvisorHandoff({ prompt }: { prompt: string }) {
    const [status, setStatus] = useState<"idle" | "copied" | "failed">("idle");
    return (
        <Card variant="outlined" padding="md" data-advisor-handoff="">
            <Heading as="h3" size="sm">Hand off to your coding agent</Heading>
            <Text as="p" className="my-3 whitespace-pre-wrap select-text" data-advisor-prompt="">{prompt}</Text>
            <Button size="sm" variant="ghost" onClick={async () => {
                try { await navigator.clipboard.writeText(prompt); setStatus("copied"); }
                catch { setStatus("failed"); }
            }}>{status === "copied" ? "Copied" : "Copy prompt"}</Button>
            <Text as="p" size="xs" color="muted" role="status">
                {status === "failed" ? "Select the prompt to copy it." : status === "copied" ? "Copied to clipboard." : ""}
            </Text>
        </Card>
    );
}
