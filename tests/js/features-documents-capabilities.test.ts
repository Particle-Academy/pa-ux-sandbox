import { readFileSync } from "node:fs";
import { join } from "node:path";
import { describe, expect, it } from "vitest";
import * as lucide from "lucide-react";
import { DOCUMENTS_CAPABILITIES } from "../../resources/js/Pages/Features/Documents/content";
import { inspectTemplate, quoteQuery, quoteUrl, renderInBrowser, sameJson, QUOTE_DEFAULTS } from "../../resources/js/Pages/Features/Documents/quote";
import { dataSha256, parseCanonicalData } from "@particle-academy/fancy-sign-ui/data";
import type { DataCompletion } from "@particle-academy/fancy-sign-ui/client";
import {
    DEMO_SIGNER_ID,
    DEMO_TOKEN,
    SIGN_FIELD_IDS,
    chainIsIntact,
    createDemoSignClient,
    signableQuote,
} from "../../resources/js/Pages/Features/Documents/sign";

/**
 * The /features/documents capability demos, in Node.
 *
 * The quote fixture is written by PHP (DocumentsFeatureSiteTest keeps it equal
 * to what QuoteDemo renders today), so "TypeScript render == PHP render" here
 * is a real cross-language check of fancy-template on the page's own template.
 */

const fixture = JSON.parse(readFileSync(join(process.cwd(), "tests/js/fixtures/documents-quote.json"), "utf8")) as {
    data: Record<string, unknown>;
    document: Record<string, unknown>;
};

describe("the quote template", () => {
    it.each(["last-word", "holy-sheet"] as const)("%s passes the TypeScript leg's inspect()", (writer) => {
        expect(inspectTemplate(writer)).toEqual({ ok: true, issues: [] });
    });

    it("renders in the browser exactly as PHP renders it", () => {
        const doc = renderInBrowser(fixture.data);
        expect(sameJson(doc, fixture.document)).toBe(true);
    });

    it("refuses data that does not fit the template", () => {
        expect(() => renderInBrowser({ ...fixture.data, models: "nope" })).toThrow(/models/);
    });

    it("builds bounded query strings for the server", () => {
        const query = new URLSearchParams(quoteQuery({ ...QUOTE_DEFAULTS, seats: 99999, months: 0, company: "x".repeat(200) }));
        expect(query.get("seats")).toBe("5000");
        expect(query.get("months")).toBe("1");
        expect(query.get("company")).toHaveLength(80);
        expect(query.getAll("models[]")).toEqual(["fixed", "retainer", "usage"]);
        expect(quoteUrl(QUOTE_DEFAULTS, "pdf")).toMatch(/^\/features\/documents\/quote\.pdf\?/);
    });
});

describe("capability cards", () => {
    const pascal = (name: string) => name.split("-").map((p) => p.charAt(0).toUpperCase() + p.slice(1)).join("");

    it.each(DOCUMENTS_CAPABILITIES.map((c) => c.icon))("%s is a lucide icon", (name) => {
        expect((lucide as Record<string, unknown>)[pascal(name)]).toBeTruthy();
    });
});

/**
 * The demo signs the way fancy-sign signs a host's own document: DATA MODE.
 * The envelope signs the priced quote data (its fsig-data-1 hash); the signer's
 * browser renders it with the page's own template and draws it with
 * last-word-ui's DocViewer, the signer's fields placed on the page. No PDF is
 * signed, fetched or shown.
 */
describe("the in-page signing backend (data mode)", () => {
    const data = fixture.data;
    const make = () => {
        const codes: Record<string, string> = {};
        const client = createDemoSignClient({
            title: "Quote",
            signerName: "Jordan Lee",
            data,
            codeFor: (purpose) => (purpose === "view" ? "111111" : "222222"),
            onCode: (purpose, code) => {
                codes[purpose] = code;
            },
        });
        return { client, codes };
    };

    const open = async () => {
        const { client } = make();
        await client.requestCode(DEMO_TOKEN, "view");
        await client.verifyViewCode(DEMO_TOKEN, "111111");
        const view = await client.getSignerView(DEMO_TOKEN);
        await client.consent(DEMO_TOKEN, view.consent.version);
        return { client, view };
    };

    const signAll = async () => {
        const { client, view } = await open();
        const served = await client.signerData(DEMO_TOKEN);
        await client.reportRendered(DEMO_TOKEN, { data_sha256: view.envelope.data_sha256!, renderer: "test", pages: 2 });
        await client.requestCode(DEMO_TOKEN, "accept");
        const signed = await client.sign(DEMO_TOKEN, {
            fields: { sig_client: true, date_client: true },
            mark: { kind: "typed", text: "Jordan Lee" },
            adoption: view.adoption_text,
            code: "222222",
            data_sha256: view.envelope.data_sha256,
        });
        return { client, view, served, signed };
    };

    it("is a data-mode envelope whose signed hash is the quote data's fsig-data-1 hash", async () => {
        const { view } = await open();
        expect(view.envelope.mode).toBe("data");
        expect(view.envelope.data_sha256).toBe(await dataSha256(data));
        expect(view.envelope.pages).toBeUndefined();
        expect(view.fields.map((f) => [f.id, f.kind, f.placement])).toEqual([
            ["sig_client", "signature", null],
            ["date_client", "date_signed", null],
        ]);
    });

    it("serves the canonical bytes through the session, which the ceremony can prove", async () => {
        const { client, view } = await open();
        const served = await client.signerData(DEMO_TOKEN);
        expect(served.sha256).toBe(view.envelope.data_sha256);
        const parsed = await parseCanonicalData(served.text, view.envelope.data_sha256!);
        expect(sameJson(parsed.data, data)).toBe(true);
        expect(client.events().map((e) => e.type)).toContain("document.opened");
    });

    it("runs a whole ceremony to a v2 completion, with one sealed signature record", async () => {
        const { client, signed } = await signAll();
        expect(signed.signer.status).toBe("signed");
        const envelope = client.envelope();
        expect(envelope.status).toBe("completed");
        const completion = envelope.completion as DataCompletion;
        expect(completion).toMatchObject({ type: "fancy-sign.completion", version: 2, mode: "data", data_sha256: await dataSha256(data), canonical: "fsig-data-1" });
        expect(completion.token).toMatch(/^fsig_v2_[0-9a-f]{64}$/);
        const record = envelope.signers[0]!.signature!;
        expect(record).toMatchObject({ type: "fancy-sign.signature", version: 1, data_sha256: completion.data_sha256, fields: ["date_client", "sig_client"], renderer: "test" });
        expect(record.token).toMatch(/^fsig_sig_v1_[0-9a-f]{64}$/);
        expect(completion.signers[0]!.signature).toBe(record.token);
        expect(client.events().map((e) => e.type)).toEqual(
            expect.arrayContaining(["otp.sent", "otp.verified", "consent.accepted", "document.opened", "document.rendered", "mark.adopted", "signer.signed", "signature.sealed", "envelope.completed"]),
        );
        // The rendering claim is the browser's, and labelled so.
        expect(client.events().find((e) => e.type === "document.rendered")!.source).toBe("client");
        // No personal network data in the trail.
        expect(client.events().every((e) => e.ip === null && e.user_agent === null)).toBe(true);
    });

    it("hash-chains every event, and a changed event breaks the chain", async () => {
        const { client } = await signAll();
        const events = client.events();
        expect(await chainIsIntact(events)).toBe(true);
        expect(await chainIsIntact(events.map((e, i) => (i === 3 ? { ...e, data: { forged: true } } : e)))).toBe(false);
        expect(client.envelope().completion!.chain_head).toBe(events[events.length - 1]!.hash);
    });

    it("refuses a sign for other data before it spends the accept code", async () => {
        const { client, view } = await open();
        await client.signerData(DEMO_TOKEN);
        await client.requestCode(DEMO_TOKEN, "accept");
        const input = { fields: { sig_client: true, date_client: true }, mark: { kind: "typed" as const, text: "J" }, adoption: view.adoption_text, code: "222222" };
        await expect(client.sign(DEMO_TOKEN, { ...input, data_sha256: "0".repeat(64) })).rejects.toMatchObject({ code: "data_hash_mismatch" });
        // The code was not consumed by the refused attempt.
        await expect(client.sign(DEMO_TOKEN, { ...input, data_sha256: view.envelope.data_sha256 })).resolves.toMatchObject({ signer: { status: "signed" } });
    });

    it("refuses signing data the signer was never served", async () => {
        const { client, view } = await open();
        await client.requestCode(DEMO_TOKEN, "accept");
        await expect(
            client.sign(DEMO_TOKEN, { fields: { sig_client: true, date_client: true }, mark: { kind: "typed", text: "J" }, adoption: view.adoption_text, code: "222222", data_sha256: view.envelope.data_sha256 }),
        ).rejects.toMatchObject({ code: "not_viewed" });
    });

    it("serves no PDF: data mode has none", async () => {
        const { client } = await open();
        await expect(client.signerDocument(DEMO_TOKEN)).rejects.toMatchObject({ code: "invalid_request" });
    });

    it("refuses signing before the code, and locks after five wrong codes", async () => {
        const { client } = make();
        await expect(client.getSignerView(DEMO_TOKEN)).rejects.toMatchObject({ code: "session_required" });
        await client.requestCode(DEMO_TOKEN, "view");
        for (let i = 0; i < 4; i++) {
            await expect(client.verifyViewCode(DEMO_TOKEN, "000000")).rejects.toMatchObject({ code: "otp_invalid" });
        }
        await expect(client.verifyViewCode(DEMO_TOKEN, "000000")).rejects.toMatchObject({ code: "otp_locked" });
        await expect(client.verifyViewCode(DEMO_TOKEN, "111111")).rejects.toMatchObject({ code: "otp_invalid" });
    });

    it("refuses sender actions: the demo is the signer's side", async () => {
        const { client } = make();
        await expect(client.sendEnvelope("env_demo")).rejects.toMatchObject({ code: "forbidden" });
    });
});

describe("the signable quote: the client's fields placed in the acceptance block", () => {
    type Node = Record<string, unknown>;
    const walk = (node: unknown, out: Node[] = []): Node[] => {
        if (Array.isArray(node)) node.forEach((n) => walk(n, out));
        else if (node && typeof node === "object") {
            const n = node as Node;
            if (typeof n.type === "string" && n.type.endsWith("Field")) out.push(n);
            Object.values(n).forEach((v) => walk(v, out));
        }
        return out;
    };

    it("puts exactly the envelope's two fields on the document, for the one signer", () => {
        const doc = signableQuote(renderInBrowser(fixture.data));
        const fields = walk(doc);
        expect(fields.map((f) => [f.type, f.id, f.signer])).toEqual([
            ["signatureField", "sig_client", DEMO_SIGNER_ID],
            ["dateSignedField", "date_client", DEMO_SIGNER_ID],
        ]);
        expect(SIGN_FIELD_IDS).toEqual(["sig_client", "date_client"]);
    });

    it("places them in the client's column, above its Signature and Date labels", () => {
        const doc = signableQuote(renderInBrowser(fixture.data)) as { blocks: Array<Node> };
        const table = doc.blocks.find((b) => b.type === "table" && JSON.stringify(b).includes("ACCEPTED FOR")) as { rows: Array<{ cells: Array<{ blocks: Node[] }> }> };
        const text = (cell: { blocks: Node[] }) => JSON.stringify(cell.blocks);
        const sigRow = table.rows.findIndex((r) => r.cells[0]!.blocks[0]!.type === "signatureField");
        const dateRow = table.rows.findIndex((r) => r.cells[0]!.blocks[0]!.type === "dateSignedField");
        expect(text(table.rows[sigRow + 1]!.cells[0]!)).toContain('"Signature"');
        expect(text(table.rows[dateRow + 1]!.cells[0]!)).toContain('"Date"');
        // The seller's column is untouched: the seller is not a signer here.
        expect(walk(table.rows.map((r) => r.cells[2]))).toEqual([]);
    });

    it("leaves the rendered document itself unchanged", () => {
        const doc = renderInBrowser(fixture.data);
        const before = JSON.stringify(doc);
        signableQuote(doc);
        expect(JSON.stringify(doc)).toBe(before);
    });

    it("fails loudly when the template no longer has the acceptance block", () => {
        expect(() => signableQuote({ blocks: [{ type: "paragraph", runs: [{ text: "no table" }] }] })).toThrow(/acceptance/i);
    });
});
