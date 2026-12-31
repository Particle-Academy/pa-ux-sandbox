# Changelog

All notable changes recorded here follow [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Security

- An exported slide deck takes only the pictures sent inside it. A picture named by an
  address or a path is replaced by an empty one, so nothing on the server is read.
- Removed `POST /whiteboard-agent/turn`, which no page used any more. It passed anybody's
  messages to an AI provider once a key was set.
- A test now lists every address that takes data without a login, and fails when a new one
  appears that nobody has reviewed.
- The site no longer stores secrets from page addresses that Fancy Pixel sends, such as
  `/reset-password/{token}`: fancy-heuristics 0.9.0 replaces them before anything is written.

### Added

- The GraphView page has a demo of movable nodes, from fancy-graph 0.8.1: drag, keyboard
  and agent moves.
- The Autocomplete page shows a labelled field in a form, the Modal page shows
  `returnFocusTo`, and both list the new props of react-fancy 6.35.
- The agent relay accepts its session token in an `Authorization: Bearer` header, so it
  stays out of request addresses. `?token=` still works for older clients.
  The Agent Playground sends it that way too, including when sharing stops.
- The Human+ page names `registerAudioBridge`, from agent-integrations 0.72.0.
- `fancy-schema`, the TypeScript JSON Schema validator, is listed now that it is on npm.
- `fancy-audio` is listed. The Python Git adapters `fancy-git-github`, `fancy-git-gitlab`
  and `fancy-git-bitbucket` are listed in the Fancy Git family, and the MCP's
  `start_project` names them and `fancy-passkeys` for Python.
- `fancy-chat-py` (PyPI `fancy-chat-core`) is listed in the Fancy Chat family, and the
  MCP's `start_project` names it for Python.
- `fancy-heuristics-py` (PyPI `fancy-heuristics`) is listed in the Fancy Heuristics
  family, and the MCP's `start_project` names it for Python.
- `fancy-git-py` (PyPI `fancy-git-core`) is listed in the fancy-git family.
- `fancy-inertia-server` (Python) is listed, now that it is on PyPI.
- `fancy-inertia-server-js` (npm), `fancy-x-files-py` and `fancy-mlm-py` (PyPI) are
  listed, and `fancy-formula` lists its TypeScript package beside the PHP one. The
  MCP's `start_project` names them, and no longer says there is no Inertia server
  adapter on PyPI.
- The Human+ and AI features list `registerGraphBridge`, which agents use to read
  and move a fancy-graph view. It ships in agent-integrations 0.70.0.
- `fancy-seo-js` (npm `@particle-academy/fancy-seo`) is listed beside the PHP
  `fancy-seo`, as one family.

### Changed

- Use Lucide's complete prebuilt entry in production client builds to reduce
  the compiler's module graph while keeping all icons, pages and components
  available. No user action is needed.

- Dogfood classroom 0.10.0, whose certificates show the same issue date in every
  time zone, and fancy-3d-three 0.6.0, fancy-3d-babylon 0.5.0, fancy-graph 0.7.0
  and fancy-docs 0.6.0, whose default colours follow the kit theme.
- Dogfood classroom 0.9.0 and job-board 0.8.0, and take the es-toolkit 1.54.0 and
  league/commonmark 2.11.1 security patches.
- Tests that request hundreds of pages scan the sibling repos once instead of on
  every request.
- Dogfood fancy-echarts 6.4.0, fancy-cms-ui 0.15.0 with fancy-cms 0.10.0,
  last-word 0.22.0 (PHP) and 0.18.0 (Node), and agent-integrations 0.70.1, and
  rebuild the registry, READMEs, release notices and kit graph from the pins.
  The registry serves the released chart and page-builder source again.
- Dogfood agent-integrations 0.70.0 and refresh the registry, READMEs, release
  notices and kit graph for it, fancy-cowork 0.6.0 (PHP) and
  `@particle-academy/fancy-cowork` 0.4.0 (Node). Their breaking changes are all in
  co-work configuration, channels and rules, which the showcase does not use.

### Fixed

- A release notice keeps text such as `<!-->` that a changelog shows as code. It was removed as an
  HTML comment, which left a sentence with a hole in it.
- A button on a CMS page is one link, not a link inside a link. One with no link, or an
  unsafe one, is drawn as text.
- Catalog + FMS block (`npx fancy-cli@latest add catalog-fms`): `PricingTable`,
  `FeatureMatrix` and `PlanFeaturesEditor` text now meets WCAG AA contrast in light and
  dark mode, and so do the included and not-included icons in the matrix. If you added the
  block to your app, add it again to get the fix.
- The same block formats prices and limits as `en-US` unless you pass a locale, so a server
  and a browser with different languages render the same text and hydration no longer fails.
  `PricingTable` and `FeatureMatrix` take `locale`, and `formatMoney` takes it as a third
  argument. If you relied on the visitor's own locale, pass it.
- The same block showed prices in BHD, IQD, JOD, KWD, LYD, OMR and TND ten times too high:
  their smallest unit is a thousandth, so `1500` KWD is now 1.500, not 15.000. If you use
  one of these currencies, add the block again.
- The same block showed UGX prices 100 times higher than Stripe charges. Stripe takes 5
  UGX as `500`, which now shows as 5 UGX. If you sell in UGX, check your prices before
  you add the block again: an amount stored as `5000` to mean 5,000 UGX has been
  charging 50 UGX, and now shows as 50 UGX. ISK shows as before.
- The same block rounded away decimals that Stripe charges in HUF, IDR, COP, PKR and
  others: `1045` HUF showed as HUF 10. It now shows as HUF 10.45, and a whole amount
  still shows no decimals. To get this, add the block again.
- The site header no longer runs past the window between 1280 and 1536 px wide, and
  package and component pages no longer scroll sideways on a phone.
- An answer queued for an agent relay stream that had already closed now reaches
  the reader that connected after it. It was dropped as soon as anyone else was
  listening. A frame somebody already received is still never sent again. The
  relay remembers the last 1000 delivered frames per session and direction
  (`AGENT_RELAY_REMEMBERED_FRAMES`).
- The agent relay no longer loses or repeats frames when requests overlap. Every
  change to a session's queues, held-back frames and subscriber list now happens
  under a cache lock, a stream that fell off the list rejoins at its next
  keepalive, and frames a closed stream never wrote go to the next reader. A
  sender that cannot get the lock in time gets a `503 {"error":"relay_busy"}` with
  `Retry-After` and should send the frame again. The wait and hold times are
  `AGENT_RELAY_LOCK_WAIT_MS` and `AGENT_RELAY_LOCK_SECONDS`. The relay's cache
  store must support locks, and several servers need a shared one such as Redis.
- `readmes:build` refuses when a package in the lockfiles is not installed.
  After `composer install` alone it copied in every npm package's README and
  the artifact came out at more than twice its size.
- `registry.json` and `readmes.json` are rebuilt from the envelope's pins. The
  registry was serving component source from unreleased fancy-echarts 6.4.0 and
  fancy-cms-ui 0.15.0 work, so `fancy-cli add echart` copied code no release has.
- The component docs check finds a page by its real spelling on every system.
  It passed on Windows and reported `inputs` as undocumented on Linux; the page
  exists and the site always served it.

- Dogfood fancy-graph 0.6.0, which fixes 3D links on light backgrounds, and refresh the kit dependency map and its release notice. Existing demo themes stay as configured.

- The package advisor saves a short first-message chat title with a bounded Haiku call and a plain-text fallback, counts its cost inside the existing turn and monthly caps, and refreshes the sidebar. Registry-grounded recommendations now include a copyable coding-agent hand-off with verified install commands, documentation and the Fancy UI MCP.

- Dogfood uses the reviewed organization allowlist at
  `0d0ec2daa121874801cf78c8c5d1408a9f2e1260`, with all three source hashes
  verified, matching the main CI workflow.
- Changelog summaries stop at the first sentence after a URL. URL path and
  query suffixes are no longer mistaken for initials or abbreviations. Only
  known abbreviation words use case-insensitive matching, so PCRE 10.45+'s
  Unicode case-folding change does not turn a lowercase URL suffix into an
  uppercase initial. Actual Unicode initials and case-insensitive abbreviations
  remain supported; the original expected summary stays unchanged.

### Security

- Patch the Axios lock to 1.23.0 for GHSA-6746-99mh-37fc (unsafe inherited unsubscribe during fetch AbortSignal cleanup), removing its now-unused proxy-from-env child. Application version ranges are unchanged.

- Dogfood Prism 0.156.2 for GHSA-v3xq-j9j7-672h: refuse unpaired stored tool calls before sending them to a model provider. Only Prism moves in the Composer lock; manifest ranges, other packages and run budgets are unchanged. Refresh only Prism in the release index and dependency map, preserving existing summaries.

- Dogfood Prism 0.156.1: derived Gemini/Vertex stable-prefix cache resources are isolated by credential and endpoint. Patch Guzzle 7.17.4 to 7.19.1 for GHSA-jxpx-53gf-mvvw, with required PSR-7 2.13.7 to 2.13.8. Manifest ranges, other packages and run budgets are unchanged. Refresh only Prism in the dependency map and release index so both reflect the installed security patch.

- Patch the Vite development server for
  [GHSA-p4f5-76q4-ffq7](https://github.com/advisories/GHSA-p4f5-76q4-ffq7).
  The production showcase uses builds; this patch protects development servers.
  The advisory explains: "Vite 8.3.7 and Vite 8.2.5 relies on the fix in
  Rolldown 1.2.17". Vite's new `~1.2.18` range resolves Rolldown 1.2.19 here.
  The exact locked changes are:

  | Package | Before | After |
  | --- | --- | --- |
  | vite | 8.3.5 | 8.3.7 |
  | rolldown | 1.2.15 | 1.2.19 |
  | All 15 existing `@rolldown/binding-*` native platform packages | 1.2.15 | 1.2.19 |
  | @oxc-project/types | 0.155.0 | 0.156.0 |
  | postcss | 8.5.31 | 8.5.35 |
  | @rolldown/binding-wasm32-wasi | absent | 1.2.19 |
  | @emnapi/core and @emnapi/runtime | absent | 2.0.0-beta.2 |
  | @emnapi/wasi-threads | absent | 2.2.0 |
  | @napi-rs/wasm-runtime | absent | 1.2.6 |
  | @tybys/wasm-util | absent | 0.10.5 |
  | tslib nested under the four new optional WASI helpers | absent | 2.9.1 |

  The additional WASI packages are optional transitives of the approved Vite
  dependency. No existing package crosses a major version; unrelated package
  entries are unchanged. The root Vite minimum moves from `^8.0.16` to
  `^8.3.7` so an older vulnerable release cannot satisfy a fresh install.
