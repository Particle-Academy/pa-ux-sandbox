/** @vitest-environment jsdom */
import { renderToStaticMarkup } from "react-dom/server";
import { afterEach, expect, it, vi } from "vitest";
import type { PageDoc } from "@particle-academy/fancy-cms-ui";
import { CmsPage } from "@particle-academy/fancy-cms-ui/react";
import { sandboxRegistry } from "../../resources/js/cms/registry";

function draw(props: Record<string, unknown>): HTMLElement {
    const doc = {
        id: "p",
        seq: 0,
        meta: { title: "P", slug: "/", scrollMode: "smooth" },
        theme: { name: "default" },
        breakpoints: ["base"],
        nodes: { cta: { id: "cta", type: "button", parent: null, order: "a", props, style: { base: {} } } },
    } as unknown as PageDoc;
    const host = document.createElement("div");
    host.innerHTML = renderToStaticMarkup(<CmsPage doc={doc} registry={sandboxRegistry} includeStyles={false} />);
    return host;
}

afterEach(() => vi.restoreAllMocks());

it("draws a CMS button as one Fancy Button link, not a link inside a link", () => {
    const page = draw({ label: "Get started", href: "/docs", variant: "primary" });
    const links = page.querySelectorAll("a, button");
    expect(links).toHaveLength(1);
    expect(links[0].tagName).toBe("A");
    expect(links[0].getAttribute("href")).toBe("/docs");
    expect(links[0].getAttribute("data-cms")).toBe("cta");
    expect(links[0].hasAttribute("data-react-fancy-button") || links[0].hasAttribute("data-react-fancy-action")).toBe(true);
    expect(links[0].textContent).toBe("Get started");
});

it("draws text when the link is unsafe or missing", () => {
    for (const props of [{ label: "Go", href: "javascript:alert(1)" }, { label: "Go" }]) {
        const page = draw(props);
        expect(page.innerHTML).not.toContain("javascript:");
        expect(page.querySelector("a[href], button")).toBeNull();
        expect(page.textContent).toBe("Go");
    }
});
