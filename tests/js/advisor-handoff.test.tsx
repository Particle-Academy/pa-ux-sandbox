// @vitest-environment jsdom
import { act } from "react";
import { createRoot } from "react-dom/client";
import { renderToString } from "react-dom/server";
import { afterEach, expect, it, vi } from "vitest";
import AdvisorHandoff from "../../resources/js/Pages/Advisor/AdvisorHandoff";

Object.assign(globalThis, { IS_REACT_ACT_ENVIRONMENT: true });
let root: ReturnType<typeof createRoot>;
afterEach(() => { if (root) act(() => root.unmount()); document.body.replaceChildren(); vi.unstubAllGlobals(); });

it("renders the server prompt as plain text and copies its exact bytes", async () => {
    const host = document.createElement("div"); document.body.append(host); root = createRoot(host);
    const writeText = vi.fn().mockResolvedValue(undefined);
    vi.stubGlobal("navigator", { clipboard: { writeText } });
    const prompt = 'Build with react-fancy. Use https://ui.particle.academy/mcp. <b>plain</b>';
    act(() => root.render(<AdvisorHandoff prompt={prompt} />));
    expect(host.querySelector("b")).toBeNull();
    expect(host.textContent).toContain(prompt);
    await act(async () => host.querySelector<HTMLButtonElement>('button')!.click());
    expect(writeText).toHaveBeenCalledExactlyOnceWith(prompt);
    expect(host.textContent).toContain("Copied");
});

it("keeps the prompt available and reports a failed copy", async () => {
    const host = document.createElement("div"); document.body.append(host); root = createRoot(host);
    vi.stubGlobal("navigator", { clipboard: { writeText: vi.fn().mockRejectedValue(new Error("denied")) } });
    act(() => root.render(<AdvisorHandoff prompt="Use the registry MCP." />));
    await act(async () => host.querySelector<HTMLButtonElement>('button')!.click());
    expect(host.textContent).toContain("Use the registry MCP.");
    expect(host.textContent).toContain("Select the prompt to copy it");
});

it("is safe to render on the server without a clipboard", () => {
    vi.stubGlobal("navigator", undefined);
    expect(renderToString(<AdvisorHandoff prompt="Registry-grounded project prompt" />))
        .toContain("Registry-grounded project prompt");
});
