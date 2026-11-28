import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { Badge, Button, Callout, Card, Heading, Skeleton, Text } from "@particle-academy/react-fancy";
import { DocViewer, type Doc, type DocSignField } from "@particle-academy/last-word-ui";
import {
    CompletionCertificate,
    EnvelopeTimeline,
    SignerCeremony,
    type DataRenderContext,
    type Envelope,
    type OtpPurpose,
    type SignEvent,
} from "@particle-academy/fancy-sign-ui";
import { DemoFrame } from "../shared/DemoFrame";
import { quoteUrl, renderInBrowser, type QuoteInput, type QuoteResponse } from "./quote";
import { DEMO_TOKEN, createDemoSignClient, signableQuote, type DemoSignClient } from "./sign";

/**
 * The signer's side of fancy-sign, live, the way fancy-sign signs a host's own
 * document: DATA MODE. The envelope signs the priced quote data (its fsig-data-1
 * hash). fancy-sign-ui's SignerCeremony fetches that data, proves it against
 * the signed hash, and hands it to `renderData`, which renders it with this
 * page's template and draws it with last-word-ui's DocViewer. The client's
 * signature and date fields sit on the quote's acceptance block, and the signer
 * completes each one there (`ctx.renderField`); with no mark adopted yet, the
 * field opens fancy-sign-ui's SignaturePad. The checklist, Show, consent, the
 * email codes and the certificate are all fancy-sign-ui's. No PDF is involved,
 * and no browser PDF plugin is drawn.
 *
 * The backend is in-page (./sign.ts): no email is sent and nothing is stored;
 * the codes appear on this page, and closing the tab discards the envelope.
 */

type Code = { purpose: OtpPurpose; code: string };
type Quote = { data: Record<string, unknown> } | { error: string };

/** What the ceremony posts as `document.rendered`: the template and the app that drew it. */
const RENDERER = "quote.last-word.json + last-word-ui DocViewer @ ui.particle.academy";

function useObjectUrl(blob: Blob | null): string | null {
    const url = useMemo(() => (blob ? URL.createObjectURL(blob) : null), [blob]);
    useEffect(() => () => {
        if (url) URL.revokeObjectURL(url);
    }, [url]);
    return url;
}

/**
 * The host's template, as the ceremony calls it: the signed data, rendered with
 * the page's quote template, drawn by DocViewer, each field's box filled with
 * the ceremony's own control.
 */
function SignableQuote({ data, ctx }: { data: Record<string, unknown>; ctx: DataRenderContext }) {
    const rendered = useMemo(() => {
        try {
            return { doc: signableQuote(renderInBrowser(data)) as unknown as Doc, error: null };
        } catch (error) {
            return { doc: null, error: (error as Error).message };
        }
    }, [data]);
    const [pages, setPages] = useState(0);
    const rootRef = useRef<HTMLDivElement>(null);

    // Tell the ceremony how the template laid out (its `document.rendered` claim), and
    // mark the pages so it can report which ones were on screen.
    useEffect(() => {
        if (pages < 1) return;
        rootRef.current?.querySelectorAll<HTMLElement>("[data-lw-viewer] [data-page]").forEach((page) => {
            page.setAttribute("data-fancy-sign-page", page.dataset.page ?? "");
        });
        ctx.reportLayout({ pages });
    }, [pages, ctx]);

    // The checklist's Show: bring that field on the page into view.
    useEffect(
        () =>
            ctx.onLocate((field) => {
                const slot = rootRef.current?.querySelector<HTMLElement>(`[data-fancy-sign-field-slot="${field.id}"]`);
                if (!slot) return;
                slot.scrollIntoView({ block: "center", behavior: "smooth" });
                slot.closest<HTMLElement>("[data-lw-field]")?.setAttribute("data-documents-sign-located", "");
                window.setTimeout(() => slot.closest<HTMLElement>("[data-lw-field]")?.removeAttribute("data-documents-sign-located"), 1600);
            }),
        [ctx],
    );

    const renderField = useCallback((field: DocSignField) => ctx.renderField(field.id) ?? undefined, [ctx]);

    if (rendered.error || !rendered.doc) {
        return <Callout color="red">{rendered.error ?? "The quote could not be rendered."}</Callout>;
    }
    return (
        <div ref={rootRef} className="docs-sign__document" data-documents-sign-document="">
            <DocViewer
                doc={rendered.doc}
                fit="width"
                maxScale={0.9}
                filename="quote"
                now={ctx.now ?? undefined}
                onLayout={(layout) => setPages(layout.pages)}
                renderField={renderField}
            />
        </div>
    );
}

export function SignDemo({ input }: { input: QuoteInput }) {
    const [run, setRun] = useState(0);
    const [quote, setQuote] = useState<Quote | null>(null);
    const [code, setCode] = useState<Code | null>(null);
    const [envelope, setEnvelope] = useState<Envelope | null>(null);
    const [events, setEvents] = useState<SignEvent[]>([]);

    // The data is fixed when the envelope is sent: this run's quote, priced by the server.
    // A changed quote is a new envelope (Start a new envelope), as in fancy-sign.
    useEffect(() => {
        let live = true;
        setQuote(null);
        fetch(quoteUrl(input, "json"), { headers: { Accept: "application/json" } })
            .then(async (res) => {
                if (!res.ok) throw new Error(`The quote did not load (${res.status}).`);
                return (await res.json()) as QuoteResponse;
            })
            .then((res) => live && setQuote({ data: res.data }))
            .catch((error: Error) => live && setQuote({ error: error.message }));
        return () => {
            live = false;
        };
        // One envelope per run; `input` is read when it is sent.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [run]);

    const client: DemoSignClient | null = useMemo(
        () =>
            quote && "data" in quote
                ? createDemoSignClient({
                      title: `Quote Q-2026-0142 for ${input.company || "your company"}`,
                      signerName: input.contact || "Signer",
                      data: quote.data,
                      onCode: (purpose, value) => setCode({ purpose, code: value }),
                      onChange: (env, evs) => {
                          setEnvelope(env);
                          setEvents(evs);
                      },
                  })
                : null,
        // One client per sent envelope.
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [quote],
    );

    const renderData = useCallback((data: Record<string, unknown>, ctx: DataRenderContext) => <SignableQuote data={data} ctx={ctx} />, []);

    const completion = envelope?.status === "completed" ? envelope.completion : null;
    const signedData = useObjectUrl(completion && client ? client.signedData() : null);
    const completionJson = useObjectUrl(completion ? new Blob([JSON.stringify(completion, null, 2)], { type: "application/json" }) : null);
    const eventsJson = useObjectUrl(completion ? new Blob([JSON.stringify(events, null, 2)], { type: "application/json" }) : null);

    const actorNames = { [`signer:signer_1`]: input.contact || "Signer", sender: "Fieldwork Studio", system: "fancy-sign" };

    const restart = () => {
        setCode(null);
        setEnvelope(null);
        setEvents([]);
        setRun((n) => n + 1);
    };

    return (
        <DemoFrame
            id="documents-sign"
            label="fancy-sign-ui: the signer's ceremony"
            status="Live · in-page backend"
            caption="Request a code (it appears here instead of in an email), accept the consent, then sign the quote where it asks: press Sign here on the signature line to draw or type your signature, and Date it on the date line. Sign with a second code. Everything happens in this tab and is gone when you leave."
        >
            <div className="docs-sign" key={run}>
                <div className="docs-sign__ceremony">
                    {client ? (
                        <SignerCeremony
                            token={DEMO_TOKEN}
                            client={client}
                            renderData={renderData}
                            renderer={RENDERER}
                            surfaceId="documents-signer-ceremony"
                        />
                    ) : quote && "error" in quote ? (
                        <Callout color="red">{quote.error}</Callout>
                    ) : (
                        <Skeleton className="h-64 w-full" />
                    )}
                </div>

                <div className="docs-sign__side">
                    <Card variant="outlined" padding="sm" className="docs-sign__inbox" data-documents-sign-inbox="">
                        <div className="docs-demo__label">
                            <Text as="span" size="sm" weight="semibold">
                                The signer's inbox
                            </Text>
                            <Badge color="zinc" variant="soft">
                                no email is sent
                            </Badge>
                        </div>
                        {code ? (
                            <Text as="p" size="sm">
                                Your {code.purpose === "view" ? "code to view the document" : "code to sign"} is{" "}
                                <strong className="docs-sign__code" data-documents-sign-code={code.purpose}>
                                    {code.code}
                                </strong>
                            </Text>
                        ) : (
                            <Text as="p" size="sm" color="muted">
                                Codes show up here. fancy-sign emails them.
                            </Text>
                        )}
                    </Card>

                    <div>
                        <Heading as="h3" size="sm" weight="semibold">
                            Audit trail
                        </Heading>
                        <Text as="p" size="sm" color="muted">
                            Every event is hash-chained to the one before it. This demo records no IP address or browser.
                        </Text>
                        <div className="docs-sign__trail">
                            <EnvelopeTimeline events={events} actorNames={actorNames} showNetwork={false} surfaceId="documents-envelope-timeline" />
                        </div>
                    </div>
                </div>

                {completion && envelope && (
                    <div className="docs-sign__record">
                        <CompletionCertificate completion={completion} events={events} title={envelope.title} surfaceId="documents-completion-certificate" />
                        <div className="docs-bridge__actions">
                            {signedData && (
                                <Button href={signedData} download="signed-quote-data.json" icon="download" size="sm">
                                    Signed data
                                </Button>
                            )}
                            {completionJson && (
                                <Button href={completionJson} download="completion.json" icon="download" size="sm">
                                    completion.json
                                </Button>
                            )}
                            {eventsJson && (
                                <Button href={eventsJson} download="events.json" icon="download" size="sm">
                                    events.json
                                </Button>
                            )}
                        </div>
                    </div>
                )}

                <div className="docs-sign__footer">
                    <Callout color="blue" icon={null}>
                        This ceremony runs against an in-page backend so it is safe to try here. The real one is the{" "}
                        <code className="feature-code">particle-academy/fancy-sign</code> Laravel package, which also emails the codes,
                        seals each signature record and the completion with an Ed25519 key (here the seal is "none") and records IP
                        addresses and user agents. In this mode it signs the quote's data, never a PDF: the page renders the document
                        from that data with its own template, and an app that keeps a PDF can register that file's hash after
                        completion. It is designed to support simple electronic signatures (SES); have a lawyer review your use.
                    </Callout>
                    <Button variant="ghost" icon="rotate-ccw" onClick={restart} data-documents-sign-restart="">
                        Start a new envelope
                    </Button>
                </div>
            </div>
        </DemoFrame>
    );
}
