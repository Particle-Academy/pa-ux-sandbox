import {
    SignError,
    type DataCompletion,
    type Envelope,
    type Field,
    type Mark,
    type OtpPurpose,
    type SignClient,
    type SignEvent,
    type SignInput,
    type SignatureRecord,
    type SignerView,
} from "@particle-academy/fancy-sign-ui/client";
import { DATA_CANONICAL_NAME, canonicalData, dataSha256 } from "@particle-academy/fancy-sign-ui/data";

/**
 * An IN-PAGE signing backend for the /features/documents demo: a `SignClient`
 * that lives in this tab, so fancy-sign-ui's real components run a whole
 * ceremony with no server, no email and no stored personal data.
 *
 * It signs the way fancy-sign signs a host's own document: DATA MODE
 * (fancy-sign 0.7, `settings.mode: "data"`). What is signed is the priced quote
 * data, by its fsig-data-1 hash. The signer's browser renders that data with
 * the page's own template and draws it with last-word-ui's DocViewer, the
 * signer's fields placed on the page (`signableQuote`). No PDF is signed,
 * fetched or shown.
 *
 * What it does for real: one-time codes (shown on the page instead of
 * emailed), the fsig-data-1 hash of the data, a SHA-256 hash-chained audit
 * trail, the browser's `document.rendered` claim, a signature record per
 * signer and the v2 completion that binds them.
 *
 * What only the real backend does, and the page says so: email delivery, the
 * Ed25519 seal (here `seal` is "none"), and recording IP addresses and user
 * agents (this demo records neither).
 *
 * Kept free of React so tests/js/features-documents-capabilities.test.ts can
 * drive a whole ceremony in Node.
 */

export const DEMO_TOKEN = "demo-link-token";
export const DEMO_SIGNER_ID = "signer_1";
/** The envelope's fields, in the order they appear on the quote. */
export const SIGN_FIELD_IDS = ["sig_client", "date_client"] as const;

const SESSION = "demo-session";
const CONSENT_VERSION = "2026-11";
const CONSENT_TEXT =
    "I agree to sign this document electronically. My electronic signature has the same effect as a handwritten one. This is a demonstration: nothing I enter here is stored or sent anywhere.";
const ADOPTION_TEXT = "By selecting Sign, I adopt the mark above as my signature on this document.";
const MAX_ATTEMPTS = 5;
const KEY_ID = "none (in-page demo)";

export type DemoSignOptions = {
    /** The data to sign: the priced quote, exactly as the server returned it. */
    data: Record<string, unknown>;
    signerName: string;
    title: string;
    /** The page shows the code here, in place of an email. */
    onCode?: (purpose: OtpPurpose, code: string) => void;
    /** Called after every state change, with the envelope and its trail. */
    onChange?: (envelope: Envelope, events: SignEvent[]) => void;
    /** Codes are random by default; tests pass a fixed one. */
    codeFor?: (purpose: OtpPurpose) => string;
    now?: () => Date;
};

export type DemoSignClient = SignClient & {
    /** The signed data's canonical bytes, once the envelope is complete. */
    signedData(): Blob | null;
    events(): SignEvent[];
    envelope(): Envelope;
};

const ZERO = "0".repeat(64);

export async function sha256Hex(data: ArrayBuffer | Uint8Array | string): Promise<string> {
    const bytes = typeof data === "string" ? new TextEncoder().encode(data) : data instanceof Uint8Array ? data : new Uint8Array(data);
    const digest = await crypto.subtle.digest("SHA-256", bytes.slice().buffer);
    return Array.from(new Uint8Array(digest), (b) => b.toString(16).padStart(2, "0")).join("");
}

/** Sorted-key JSON, so a hash does not depend on key order. */
export function canonical(value: unknown): string {
    if (Array.isArray(value)) return `[${value.map(canonical).join(",")}]`;
    if (value && typeof value === "object") {
        const keys = Object.keys(value as Record<string, unknown>).sort();
        return `{${keys.map((k) => `${JSON.stringify(k)}:${canonical((value as Record<string, unknown>)[k])}`).join(",")}}`;
    }
    return JSON.stringify(value ?? null);
}

/** The hash of one event: its predecessor's hash, then everything but its own hash. */
export async function eventHash(event: Omit<SignEvent, "hash">): Promise<string> {
    return sha256Hex(`${event.prev_hash}\n${canonical(event)}`);
}

/** Every event links to the one before it and hashes to its own `hash`. */
export async function chainIsIntact(events: SignEvent[]): Promise<boolean> {
    let prev = ZERO;
    for (const event of events) {
        const { hash, ...rest } = event;
        if (rest.prev_hash !== prev || (await eventHash(rest)) !== hash) return false;
        prev = hash;
    }
    return true;
}

function randomHex(bytes: number): string {
    const buf = new Uint8Array(bytes);
    crypto.getRandomValues(buf);
    return Array.from(buf, (b) => b.toString(16).padStart(2, "0")).join("");
}

function randomCode(): string {
    const n = new Uint32Array(1);
    crypto.getRandomValues(n);
    return String(n[0] % 1_000_000).padStart(6, "0");
}

function refused(code: ConstructorParameters<typeof SignError>[0], message: string, status = 422): never {
    throw new SignError(code, message, status);
}

export function createDemoSignClient(options: DemoSignOptions): DemoSignClient {
    const now = options.now ?? (() => new Date());
    const codeFor = options.codeFor ?? randomCode;
    const signerId = DEMO_SIGNER_ID;
    const envelopeId = "env_demo";
    const actor = `signer:${signerId}`;

    const fields: Field[] = [
        { id: "sig_client", signer_id: signerId, kind: "signature", anchor: null, required: true, label: "Client signature", placement: null, completed: false },
        { id: "date_client", signer_id: signerId, kind: "date_signed", anchor: null, required: true, label: "Date signed", placement: null, completed: false },
    ];

    // What is signed, fixed at send: the data's fsig-data-1 bytes and their hash.
    const dataText = canonicalData(options.data);
    const dataBytes = new TextEncoder().encode(dataText).length;
    let dataSha = "";
    let fieldsSha = "";

    let envelope: Envelope = {
        id: envelopeId,
        org_id: null,
        title: options.title,
        status: "sent",
        document: { mode: "data", profile: null, canonical: DATA_CANONICAL_NAME, data_sha256: null, data_bytes: dataBytes, fields_sha256: null, as_sent_sha256: null, final_sha256: null, pages: null },
        settings: { per_page: "none", otp: { view: true, accept: true }, step_up: "none", level: "ses", seal: "none", expires_at: null, mode: "data" },
        signers: [
            { id: signerId, name: options.signerName, email: "signer@example.com", order: 1, status: "pending", consent: null, signed_at: null, declined_at: null, decline_reason: null, signature: null },
        ],
        fields,
        chain_head: ZERO,
        completion: null,
        created_at: now().toISOString(),
        sent_at: now().toISOString(),
        completed_at: null,
    };

    const events: SignEvent[] = [];
    const codes: Partial<Record<OtpPurpose, { code: string; attempts: number }>> = {};
    let session: string | null = null;
    let opened = false;
    let rendered: { seq: number; renderer: string } | null = null;
    let otpSeq = 0;
    let consentSeq = 0;
    let changes = 0;
    let queue: Promise<unknown> = Promise.resolve();

    /** Appends are serialised, so the chain is never forked by two calls at once. */
    const record = (type: string, by: string, data: Record<string, unknown> = {}, source: "server" | "client" = "server") => {
        const next = queue.then(async () => {
            const base: Omit<SignEvent, "hash"> = {
                envelope_id: envelopeId,
                seq: events.length + 1,
                at: now().toISOString(),
                type,
                actor: by,
                source,
                ip: null,
                user_agent: null,
                data,
                prev_hash: events.length > 0 ? events[events.length - 1].hash : ZERO,
            };
            const event: SignEvent = { ...base, hash: await eventHash(base) };
            events.push(event);
            envelope = { ...envelope, chain_head: event.hash };
            options.onChange?.(envelope, [...events]);
            return event;
        });
        queue = next.catch(() => undefined);
        return next;
    };

    // The hashes are WebCrypto, so asynchronous: every call that needs them waits here.
    const ready = (async () => {
        dataSha = await dataSha256(options.data);
        fieldsSha = await sha256Hex(canonical(fields.map(({ id, signer_id, kind, required, label }) => ({ id, signer_id, kind, required, label }))));
        envelope = { ...envelope, document: { ...envelope.document, data_sha256: dataSha, fields_sha256: fieldsSha } };
        // The trail starts with what the sender did.
        await record("envelope.created", "sender", { title: options.title, mode: "data" });
        await record("envelope.sent", "sender", { signers: 1, data_sha256: dataSha, delivery: "in-page demo, no email" });
    })();

    const signer = () => envelope.signers[0];
    const setSigner = (patch: Partial<Envelope["signers"][number]>) => {
        envelope = { ...envelope, signers: [{ ...signer(), ...patch }] };
    };

    const requireToken = (token: string) => {
        if (token !== DEMO_TOKEN) refused("link_invalid", "This signing link is not valid.", 404);
    };
    const requireSession = () => {
        if (session !== SESSION) refused("session_required", "Enter the code first.", 401);
    };

    // A data-mode view: data facts only, never a template, a layout or a page count.
    const view = (): SignerView => ({
        envelope: { id: envelopeId, title: envelope.title, status: envelope.status, mode: "data", data_sha256: dataSha, sent_at: envelope.sent_at },
        signer: {
            id: signerId,
            name: signer().name,
            email: signer().email,
            status: signer().status,
            consent_at: signer().consent?.at ?? null,
            signed_at: signer().signed_at,
            declined_at: signer().declined_at,
            signature: signer().signature ?? null,
        },
        consent: { required: true, text: CONSENT_TEXT, version: CONSENT_VERSION },
        adoption_text: ADOPTION_TEXT,
        fields: envelope.fields,
        changes_requested: changes,
        max_change_requests: 3,
    });

    const checkCode = async (purpose: OtpPurpose, code: string) => {
        const entry = codes[purpose];
        if (!entry) refused("otp_invalid", "Request a code first.");
        if (entry.attempts >= MAX_ATTEMPTS) refused("otp_locked", "Too many wrong codes. Request a new one.", 429);
        if (entry.code !== code) {
            entry.attempts += 1;
            await record("otp.failed", actor, { purpose, attempts: entry.attempts });
            if (entry.attempts >= MAX_ATTEMPTS) {
                delete codes[purpose];
                await record("otp.locked", actor, { purpose });
                refused("otp_locked", "Too many wrong codes. Request a new one.", 429);
            }
            refused("otp_invalid", "That code is not right.");
        }
        delete codes[purpose];
        const event = await record("otp.verified", actor, { purpose });
        if (purpose === "accept") otpSeq = event.seq;
    };

    const notHere = (what: string): never => refused("forbidden", `${what} is a sender action; this demo shows the signer's side.`, 403);
    const noPdf = (): never => refused("invalid_request", "This envelope signs data: there is no PDF in data mode.", 422);

    const client: DemoSignClient = {
        getSession: () => session,
        setSession: (s) => {
            session = s;
        },

        listEnvelopes: async () => [envelope],
        createEnvelope: async () => notHere("Creating an envelope"),
        getEnvelope: async () => envelope,
        updateEnvelope: async () => notHere("Editing an envelope"),
        sendEnvelope: async () => notHere("Sending"),
        voidEnvelope: async () => notHere("Voiding"),
        remindEnvelope: async () => notHere("Reminding"),
        listEvents: async () => [...events],
        getCertificate: async () => ({ envelope, events: [...events] }),
        getCertificatePdf: async () => notHere("The certificate PDF"),
        getDocument: async () => noPdf(),
        certificateUrl: () => "#",
        documentUrl: () => "#",
        getOrgSettings: async () => refused("not_found", "No organisation in this demo.", 404),
        updateOrgSettings: async () => notHere("Organisation settings"),
        inviteSigner: async () => notHere("Inviting a signer"),
        attachFinal: async () => notHere("Registering the final PDF"),
        getSignatures: async () => notHere("Reading the signature records"),

        requestCode: async (token, purpose) => {
            requireToken(token);
            await ready;
            if (purpose === "accept") requireSession();
            const code = codeFor(purpose);
            codes[purpose] = { code, attempts: 0 };
            await record("otp.sent", actor, { purpose, channel: "shown on this page" });
            options.onCode?.(purpose, code);
            return { sent: true, expires_in: 600 };
        },
        verifyViewCode: async (token, code) => {
            requireToken(token);
            await ready;
            await checkCode("view", code);
            session = SESSION;
            if (signer().status === "pending") setSigner({ status: "viewed" });
            await record("link.opened", actor);
            return { session: SESSION, expires_at: new Date(now().getTime() + 3_600_000).toISOString() };
        },
        getSignerView: async (token) => {
            requireToken(token);
            requireSession();
            await ready;
            return view();
        },
        consent: async (token, version) => {
            requireToken(token);
            requireSession();
            await ready;
            if (version !== CONSENT_VERSION) refused("consent_required", "That consent text has changed.");
            const at = now().toISOString();
            setSigner({ consent: { text_sha256: await sha256Hex(CONSENT_TEXT), version, at } });
            consentSeq = (await record("consent.accepted", actor, { version })).seq;
            return view();
        },
        // The server-observed delivery: the signer's session received exactly these bytes.
        signerData: async (token) => {
            requireToken(token);
            requireSession();
            await ready;
            if (!signer().consent) refused("consent_required", "Accept the consent first.");
            if (!opened) {
                opened = true;
                await record("document.opened", actor, { data_sha256: dataSha });
            }
            return { text: dataText, sha256: dataSha };
        },
        signerDocument: async () => noPdf(),
        // The browser's claim of what it rendered, and labelled as a claim (source: client).
        reportRendered: async (token, claim) => {
            requireToken(token);
            requireSession();
            if (!opened) refused("not_viewed", "Open the document first.");
            if (claim.data_sha256 !== dataSha) refused("data_hash_mismatch", "That is not the data this envelope signs.");
            const renderer = String(claim.renderer ?? "").slice(0, 200);
            if (renderer.length === 0 || !Number.isInteger(claim.pages) || claim.pages < 1) refused("invalid_request", "A rendering claim needs a renderer and a page count.");
            const event = await record("document.rendered", actor, { data_sha256: dataSha, renderer, pages: claim.pages }, "client");
            rendered = { seq: event.seq, renderer };
        },
        reportPageView: async (token, page, ms) => {
            requireToken(token);
            requireSession();
            await record("page.viewed", actor, { page, ms }, "client");
        },
        sign: async (token, input: SignInput) => {
            requireToken(token);
            requireSession();
            await ready;
            if (signer().status === "signed") refused("already_signed", "Already signed.", 409);
            if (!signer().consent) refused("consent_required", "Accept the consent first.");
            if (!opened) refused("not_viewed", "Open the document first.");
            // Checked BEFORE the accept code, so a refused attempt does not spend it.
            if (input.data_sha256 !== dataSha) refused("data_hash_mismatch", "That is not the data this envelope signs.");
            const missing = envelope.fields.filter((f) => f.required && !input.fields[f.id]);
            if (missing.length > 0) refused("fields_incomplete", "Complete every required field.");
            if (!validMark(input.mark)) refused("mark_invalid", "Draw or type a signature.");
            await checkCode("accept", input.code);

            const completedIds = envelope.fields.filter((f) => input.fields[f.id]).map((f) => f.id);
            for (const field of envelope.fields.filter((f) => input.fields[f.id])) {
                await record("field.completed", actor, { field: field.id, kind: field.kind });
            }
            await record("mark.adopted", actor, { kind: input.mark.kind });
            const signedAt = now().toISOString();
            const signedEvent = await record("signer.signed", actor, { method: "otp", data_sha256: dataSha });

            // The sealed record of THIS signature (fancy-sign.signature v1). Seal "none": no key here.
            const recordCore: Omit<SignatureRecord, "token" | "seal"> = {
                type: "fancy-sign.signature",
                version: 1,
                envelope_id: envelopeId,
                signer_id: signerId,
                name: signer().name,
                email: signer().email,
                signed_at: signedAt,
                method: "otp",
                otp_seq: otpSeq,
                consent_seq: consentSeq,
                rendered_seq: rendered?.seq ?? null,
                renderer: rendered?.renderer ?? null,
                data_sha256: dataSha,
                data_bytes: dataBytes,
                canonical: DATA_CANONICAL_NAME,
                profile: null,
                fields_sha256: fieldsSha,
                fields: [...completedIds].sort(),
                per_page_pages: null,
                mark_sha256: await sha256Hex(canonical(input.mark)),
                adoption_text_sha256: await sha256Hex(ADOPTION_TEXT),
                consent_text_sha256: signer().consent!.text_sha256,
                step_up_sha256: null,
                chain_head: signedEvent.hash,
                nonce: randomHex(16),
                key_id: KEY_ID,
            };
            const signature: SignatureRecord = { ...recordCore, token: `fsig_sig_v1_${await sha256Hex(canonical(recordCore))}`, seal: "none" };
            setSigner({ status: "signed", signed_at: signedAt, signature });
            await record("signature.sealed", "system", { signer: signerId, token: signature.token });

            // Every signer has signed: the v2 completion binds each signature record.
            const completedEvent = await record("envelope.completed", "system", { mode: "data" });
            const completionCore: Omit<DataCompletion, "token" | "seal"> = {
                type: "fancy-sign.completion",
                version: 2,
                mode: "data",
                envelope_id: envelopeId,
                data_sha256: dataSha,
                data_bytes: dataBytes,
                canonical: DATA_CANONICAL_NAME,
                profile: null,
                fields_sha256: fieldsSha,
                signers: [{ id: signerId, name: signer().name, email: signer().email, signed_at: signedAt, method: "otp", otp_seq: otpSeq, consent_seq: consentSeq, signature: signature.token }],
                chain_head: completedEvent.hash,
                nonce: randomHex(16),
                key_id: KEY_ID,
            };
            const completion: DataCompletion = { ...completionCore, token: `fsig_v2_${await sha256Hex(canonical(completionCore))}`, seal: "none" };
            envelope = {
                ...envelope,
                status: "completed",
                fields: envelope.fields.map((f) => ({ ...f, completed: completedIds.includes(f.id) })),
                completion,
                completed_at: now().toISOString(),
            };
            options.onChange?.(envelope, [...events]);
            return view();
        },
        decline: async (token, reason) => {
            requireToken(token);
            requireSession();
            setSigner({ status: "declined", declined_at: now().toISOString(), decline_reason: null });
            envelope = { ...envelope, status: "declined" };
            // The reason is not recorded: it is signer-written text, and this demo keeps none.
            await record("signer.declined", actor, { reason_length: reason.length });
            return view();
        },
        requestChanges: async (token, text) => {
            requireToken(token);
            requireSession();
            if (changes >= 3) refused("limit_exceeded", "That is the most change requests one signer can send.", 429);
            changes += 1;
            await record("signer.requested_changes", actor, { length: text.length });
            return view();
        },

        // fancy-sign-ui's SignatureVerifier checks the PDF (v1) record; this demo makes a v2 one.
        verify: async () => refused("invalid_request", "Verifying a data-mode record is not part of this demo.", 422),
        publicKey: async () => refused("not_found", "The in-page demo has no sealing key.", 404),

        signedData: () => (envelope.status === "completed" ? new Blob([dataText], { type: "application/json" }) : null),
        events: () => [...events],
        envelope: () => envelope,
    };

    return client;
}

function validMark(mark: Mark | null | undefined): boolean {
    if (!mark) return false;
    if (mark.kind === "typed") return mark.text.trim().length > 0 && mark.text.length <= 128;
    return mark.strokes.length > 0 && mark.strokes.length <= 64 && mark.strokes.every((s) => s.every(([x, y]) => x >= 0 && x <= 1 && y >= 0 && y <= 1));
}

// --- The quote, as the signer sees it --------------------------------------

type DocNode = Record<string, unknown>;
type DocCell = { blocks?: DocNode[]; padding?: Record<string, number>; borders?: unknown; [key: string]: unknown };
type DocTable = { type: "table"; rows: Array<{ cells: DocCell[] }> };

const runsText = (cell: DocCell | undefined): string =>
    (cell?.blocks ?? [])
        .flatMap((b) => (Array.isArray(b.runs) ? (b.runs as Array<{ text?: unknown }>) : []))
        .map((r) => (typeof r.text === "string" ? r.text : ""))
        .join("")
        .trim();

/**
 * The rendered quote with the client's fields placed where they print: the
 * acceptance block's client column, on the signature line above "Signature" and
 * on the date line above "Date", as fine-print's signing field nodes
 * (`signatureField`, `dateSignedField`). DocViewer draws each as a box and
 * the ceremony's control fills it. The ids are the envelope's fields; the
 * seller's column is left as printed (the seller is not a signer here).
 *
 * Returns a copy; throws when the template has no acceptance block, so a
 * template change cannot quietly leave the signer's fields off the page.
 */
export function signableQuote(doc: Record<string, unknown>): Record<string, unknown> {
    const copy = structuredClone(doc) as { blocks?: DocNode[] };
    const table = (copy.blocks ?? []).find((b) => b.type === "table" && JSON.stringify(b).includes("ACCEPTED FOR")) as DocTable | undefined;
    if (!table) throw new Error("The quote template has no acceptance block to place the signer's fields in.");

    const place = (labelBelow: string, node: DocNode) => {
        const at = table.rows.findIndex((row) => runsText(row.cells[0]) === labelBelow);
        if (at < 1) throw new Error(`The quote's acceptance block has no "${labelBelow}" line for the client.`);
        const line = table.rows[at - 1]!.cells[0]!;
        // The field box draws its own rule, so the cell's line and its top padding go.
        const { borders: _borders, ...rest } = line;
        table.rows[at - 1]!.cells[0] = { ...rest, padding: { ...(line.padding ?? {}), top: 0, bottom: 0 }, blocks: [node] };
    };
    place("Signature", { type: "signatureField", id: "sig_client", signer: DEMO_SIGNER_ID, required: true, label: "" });
    place("Date", { type: "dateSignedField", id: "date_client", signer: DEMO_SIGNER_ID, required: true, label: "" });
    return copy as Record<string, unknown>;
}
