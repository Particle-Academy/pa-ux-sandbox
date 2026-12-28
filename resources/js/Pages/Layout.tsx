import { Fragment, ReactNode, useEffect, useState } from "react";
import { Link, router, usePage } from "@inertiajs/react";
import {
    Button,
    Callout,
    Dropdown,
    Icon,
    MobileMenu,
    Text,
    Tooltip,
    useTheme,
} from "@particle-academy/react-fancy";
import {
    Monitor,
    Moon,
    Sun,
    Sparkles,
    Check,
    Bot,
    Menu,
    X,
    BookOpen,
    Boxes,
    Blocks,
    MoreHorizontal,
    UserRound,
    LogIn,
} from "lucide-react";
import { FeaturesMenu } from "./Features/shared/FeaturesMenu";
import { FEATURE_PAGES } from "./Features/shared/featurePages";
import { RadioButton } from "../radio/RadioButton";
import type { FeatureNav } from "./Features/shared/types";
import {
    useFancyTransition,
    FANCY_TRANSITION_LABELS,
} from "@particle-academy/fancy-inertia";
import { FancyInertiaPwa } from "@particle-academy/fancy-inertia/pwa";
import { CoBrowsePresence } from "@particle-academy/agent-integrations";
import { PaletteHint } from "@/components/ModifierKey";
import { WalkthroughTarget } from "@particle-academy/fancy-walkthrough";
import { SiteWalkthrough, TakeTheTourButton } from "../components/SiteWalkthrough";
import { cycleTheme } from "../showcase-theme";

const THEME_LABEL = {
    light: "Theme: light",
    dark: "Theme: dark",
    system: "Theme: system (follows your OS)",
} as const;
import { CommandPalette } from "./CommandPalette";
import { useCoBrowse } from "../agent/CoBrowseProvider";
import { useShowcaseWhatsNew, useWhatsNewConsentHold } from "../lib/whats-new";
import { type CosmeticSlots } from "../lib/cosmetics";
import { PlayerIdentityRow, type PlayerIdentityData } from "../components/PlayerIdentity";
import { ActiveUsersOverlay } from "../components/ActiveUsersOverlay";
import { AgentAnalyticsSink } from "../components/AgentAnalyticsSink";
import { ShowcasePixel } from "../components/ShowcaseAnalytics";
import {
    ConsentBanner,
    ConsentPreferences,
    ConsentPreferencesTrigger,
    ConsentProvider,
    ConsentReloadNotice,
    useConsentController,
    type ConsentSnapshot,
} from "@particle-academy/fancy-compliance-ui";

type Flash = {
    auth_error?: string | null;
    submitted?: string | null;
    success?: string | null;
    error?: string | null;
};
type PlayerSummary = {
    coins: number;
    level: number;
    levelName: string | null;
    totalXp: number;
    nextThreshold: number | null;
    progress: number;
    cosmetics: CosmeticSlots;
    optedOut: boolean;
    pro: boolean;
    proSource: "subscription" | "prize" | null;
};
type AuthUser = {
    name: string;
    github_username: string | null;
    avatar_url: string | null;
    /** Display name + avatar + owned cosmetics — see components/PlayerIdentity. */
    identity: PlayerIdentityData;
    player?: PlayerSummary | null;
};
// `admin` is a server-computed link (from the `admin` Gate), present only for
// admins. It is deliberately NOT the model's `is_admin` flag and is a separate
// prop from `user`; it's a UI hint only — access is enforced server-side.
type Auth = { user: AuthUser | null; admin?: { url: string } | null };
// `features` is App\Support\FeatureSites::nav(), shared on every response so
// the dropdown, the mobile flyout and the footer read one server-side list.
// `advisor` is the package advisor's nav entry, null while config('advisor.enabled')
// is off, so the nav never links to a route that answers 404.
type AdvisorNav = { name: string; href: string };
type SharedProps = { flash: Flash; auth: Auth; csrfToken: string; features?: FeatureNav[]; advisor?: AdvisorNav | null; fancyCompliance: ConsentSnapshot };

// Flow and TUI are no longer top-level: they live in the Features dropdown
// (rendered right after Packages) with the other platforms.
const NAV_ITEMS: Array<{ to: string; label: string; match: string }> = [
    { to: "/docs", label: "Docs", match: "docs" },
    { to: "/learn", label: "Learn", match: "learn" },
    { to: "/packages", label: "Packages", match: "packages" },
    { to: "/use-cases", label: "Use Cases", match: "use-cases" },
    { to: "/inspiration", label: "Inspiration", match: "inspiration" },
    { to: "/showcase", label: "Showcase", match: "showcase" },
    { to: "/leaderboard", label: "Leaderboard", match: "leaderboard" },
];

/** Where the Features dropdown sits among NAV_ITEMS: after this item. */
const FEATURES_AFTER = "packages";

export function Layout({
    children,
    bleed = false,
}: {
    children: ReactNode;
    /**
     * Full-bleed pages (the landing + playground) own their own `.section` /
     * `.container` rhythm and must sit flush under the sticky nav. When true the
     * `<main>` drops the max-w-7xl + padding wrapper so there's no top seam or
     * width mismatch against the 1200px nav/footer containers.
     */
    bleed?: boolean;
}) {
    const { props, url } = usePage<SharedProps>();
    const auth = props.auth?.user ?? null;
    const adminLink = props.auth?.admin ?? null;
    const flash = props.flash ?? {};
    const path = url.replace(/^\/+/, "").split("?")[0];
    const features = props.features ?? [];
    const featuresActive = path === "features" || path.startsWith("features/");
    const advisor = props.advisor ?? null;
    const advisorActive = path === "advisor" || path.startsWith("advisor/");

    // Pro Analytics lives behind the `analytics-suite` Pro feature. The link
    // lives in the user menu (below) for Pro users to keep the main nav lean;
    // non-Pro users can still reach the upsell at /analytics directly — the
    // server enforces the gate either way.
    const isPro = auth?.player?.pro ?? false;
    const navItems = NAV_ITEMS;
    const [navOpen, setNavOpen] = useState(false);
    const [profileOpen, setProfileOpen] = useState(false);

    // Close on navigation. Inertia swaps the page without unmounting the
    // layout, so a flyout left open would hang over the page you just
    // arrived at.
    useEffect(() => setNavOpen(false), [path]);

    // `useTheme` keeps the hydration-safe shape this used to hand-roll -- it
    // renders system/light on the server and syncs after mount -- and adds the
    // part that was missing: it re-renders when the OS theme changes under a
    // "system" preference, so the icon cannot go stale against the page.
    const { preference, resolved: theme } = useTheme();

    // Consent (fancy-compliance + fancy-compliance-ui). The server shares the
    // snapshot on every visit and the controller posts the person's own
    // decisions to /fancy-compliance; nothing here decides for anyone. The
    // banner sits first in the document so keyboard and screen-reader users
    // meet it first; it is non-modal and never takes focus.
    //
    // A floating card in the bottom-START corner: every other fixed thing on
    // the site lives bottom-right (react-fancy toasts, the Fancy Pixel and the
    // active-user pills above it, the What's new notice, fancy-devtools in
    // dev). On a phone the card spans the width, and landing.css lifts it
    // clear of the bottom nav bar.
    const consent = useConsentController(props.fancyCompliance);
    // The automatic "What's new" notice waits for this answer too: on a phone it
    // would otherwise cover the card's buttons (lib/whats-new.tsx).
    useWhatsNewConsentHold(consent.value.needsConsent);

    return (
        <ConsentProvider {...consent}>
        <ConsentBanner variant="card" position="bottom-start" />
        <ShowcasePixel />
        <SiteWalkthrough holdAutoStart={consent.value.needsConsent}>
        <div className="min-h-screen flex flex-col">
            <header className="nav">
                <div className="nav-inner">
                    <Link href="/" className="nav-brand" style={{ textDecoration: "none", color: "inherit" }}>
                        {/* loading="lazy" stops React 19 from auto-emitting an
                            <link rel="preload" as="image"> for this img — under
                            Inertia's synchronous renderToString SSR that preload
                            lands in the #app body, but the client hoists it to
                            <head>, causing a hydration mismatch (#418). */}
                        <img src="/showcase-assets/fancy-ui-logo.jpg" alt={__BRAND_NAME__} className="mark" style={{ objectFit: "cover" }} loading="lazy" />
                        <span>{__BRAND_NAME__}</span>
                        <span className="ver">v{__KIT_VERSION__}</span>
                    </Link>

                    <div className="nav-links">
                        {navItems.map((item) => {
                            const active = path === item.match || path.startsWith(item.match + "/");
                            return (
                                <Fragment key={item.to}>
                                <WalkthroughTarget id={`nav-${item.match}`}>
                                <Link
                                    href={item.to}
                                    className="nav-link"
                                    style={
                                        active
                                            ? { background: "var(--bg-1)", color: "var(--fg-1)" }
                                            : undefined
                                    }
                                    aria-current={active ? "page" : undefined}
                                >
                                    {item.label}
                                </Link>
                                </WalkthroughTarget>
                                {item.match === FEATURES_AFTER && features.length > 0 && (
                                    <WalkthroughTarget id="nav-features">
                                        <FeaturesMenu features={features} active={featuresActive} />
                                    </WalkthroughTarget>
                                )}
                                </Fragment>
                            );
                        })}
                        {advisor && (
                            <Link
                                href={advisor.href}
                                className="nav-link"
                                style={advisorActive ? { background: "var(--bg-1)", color: "var(--fg-1)" } : undefined}
                                aria-current={advisorActive ? "page" : undefined}
                                data-nav-advisor=""
                            >
                                {advisor.name}
                            </Link>
                        )}
                    </div>

                    <div className="nav-spacer" />

                    <div className="nav-actions">
                        {/* The main nav collapses below 1180px (it would overflow
                            the container), so this is the ONLY way to reach Docs,
                            Packages, Flow and the rest on a narrow window — not
                            just on a phone. */}
                        <button
                            type="button"
                            onClick={() => setNavOpen((open) => !open)}
                            className="btn btn-ghost nav-burger"
                            style={{ height: 34, padding: "0 10px" }}
                            aria-label={navOpen ? "Close menu" : "Open menu"}
                            aria-expanded={navOpen}
                            aria-controls="site-mobile-nav"
                        >
                            {navOpen ? <X size={18} /> : <Menu size={18} />}
                        </button>

                        <WalkthroughTarget id="nav-search">
                        <button
                            onClick={() =>
                                window.dispatchEvent(
                                    new KeyboardEvent("keydown", { key: "k", metaKey: true, ctrlKey: true }),
                                )
                            }
                            className="btn btn-ghost"
                            style={{ height: 34, padding: "0 12px" }}
                            aria-label="Search"
                        >
                            <PaletteHint />
                        </button>
                        </WalkthroughTarget>

                        <TransitionSwitcher />

                        <WalkthroughTarget id="nav-cobrowse">
                            <CoBrowseControl />
                        </WalkthroughTarget>

                        <RadioButton />

                        <WhatsNewButton />

                        <WalkthroughTarget id="nav-theme">
                        <Tooltip content={THEME_LABEL[preference]}>
                            <button
                                onClick={() => cycleTheme()}
                                className="btn btn-ghost"
                                style={{ height: 34, padding: "0 10px" }}
                                aria-label={THEME_LABEL[preference]}
                            >
                                {preference === "system" ? (
                                    <Monitor size={16} />
                                ) : theme === "dark" ? (
                                    <Moon size={16} />
                                ) : (
                                    <Sun size={16} />
                                )}
                            </button>
                        </Tooltip>
                        </WalkthroughTarget>

                        <a
                            className="btn btn-ghost nav-gh"
                            style={{ height: 34, padding: "0 10px" }}
                            href="https://github.com/particle-academy"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="GitHub"
                            title="GitHub"
                        >
                            <span className="gh-mark" />
                        </a>

                        {auth ? (
                            <>
                                <Dropdown>
                                    <Dropdown.Trigger>
                                        <button className="rounded-full transition hover:ring-2 hover:ring-violet-400/30">
                                            <PlayerIdentityRow player={auth.identity} size="sm" className="max-w-40 min-[1440px]:max-w-[98px] 2xl:max-w-40" />
                                        </button>
                                    </Dropdown.Trigger>
                                    <Dropdown.Items>
                                        {auth.player && (
                                            <>
                                                <div className="px-2 py-1.5">
                                                    <PlayerChip player={auth.player} />
                                                </div>
                                                <Dropdown.Separator />
                                            </>
                                        )}
                                        <Dropdown.Item onClick={() => router.visit("/profile")}>
                                            Your profile
                                        </Dropdown.Item>
                                        <Dropdown.Item onClick={() => router.visit("/referrals")}>
                                            Refer a friend
                                        </Dropdown.Item>
                                        {isPro && (
                                            <Dropdown.Item onClick={() => router.visit("/analytics")}>
                                                Analytics
                                            </Dropdown.Item>
                                        )}
                                        <Dropdown.Item onClick={() => router.visit("/showcase/mine")}>
                                            My submissions
                                        </Dropdown.Item>
                                        <Dropdown.Item onClick={() => router.visit("/shop")}>
                                            Shop
                                        </Dropdown.Item>
                                        {auth.github_username && (
                                            <Dropdown.Item
                                                onClick={() =>
                                                    window.open(`https://github.com/${auth.github_username}`, "_blank", "noopener")
                                                }
                                            >
                                                View GitHub profile
                                            </Dropdown.Item>
                                        )}
                                        {adminLink && (
                                            <>
                                                <Dropdown.Separator />
                                                <Dropdown.Item onClick={() => router.visit(adminLink.url)}>
                                                    Admin
                                                </Dropdown.Item>
                                            </>
                                        )}
                                        <Dropdown.Separator />
                                        <Dropdown.Item danger onClick={() => router.post("/auth/logout")}>
                                            Sign out
                                        </Dropdown.Item>
                                    </Dropdown.Items>
                                </Dropdown>
                            </>
                        ) : (
                            <a className="btn btn-primary nav-signin" href="/auth/github" aria-label="Sign in with GitHub">
                                <span className="gh-mark" aria-hidden="true" />
                                <span className="nav-signin-label">Sign in</span>
                            </a>
                        )}
                    </div>
                </div>
            </header>

            {/* The main nav, for every viewport too narrow to show it inline.
                react-fancy's own MobileMenu — the showcase should be running the
                kit it sells, and a hand-rolled drawer here would be the one
                surface not doing that. */}
            <div id="site-mobile-nav">
                <MobileMenu.Flyout
                    open={navOpen}
                    onClose={() => setNavOpen(false)}
                    side="right"
                    title={__BRAND_NAME__}
                >
                    {navItems.map((item) => (
                        <MobileMenu.Item
                            key={item.to}
                            href={item.to}
                            active={path === item.match || path.startsWith(item.match + "/")}
                        >
                            {item.label}
                        </MobileMenu.Item>
                    ))}
                    {advisor && (
                        <MobileMenu.Item as={Link} href={advisor.href} active={advisorActive}>
                            {advisor.name}
                        </MobileMenu.Item>
                    )}

                    {/* The Features dropdown's items, as their own section: the
                        same shared list, so the two cannot disagree. */}
                    {features.length > 0 && (
                        <>
                            <Text as="div" size="xs" weight="semibold" color="muted" className="mobile-nav-section">
                                Features
                            </Text>
                            {features.map((feature) => (
                                <MobileMenu.Item
                                    key={feature.slug}
                                    as={Link}
                                    href={feature.href}
                                    icon={<Icon name={feature.icon} size="sm" />}
                                    active={path === `features/${feature.slug}`}
                                >
                                    {feature.name}
                                </MobileMenu.Item>
                            ))}
                            {FEATURE_PAGES.map((page) => (
                                <MobileMenu.Item key={page.href} as={Link} href={page.href} active={`/${path}` === page.href}>
                                    {page.name}
                                </MobileMenu.Item>
                            ))}
                            <MobileMenu.Item as={Link} href="/features" active={path === "features"}>
                                All features
                            </MobileMenu.Item>
                        </>
                    )}

                    {/* The affordances the header drops on phones, kept reachable
                        rather than lost: the org link, and sign-in for a signed-out
                        visitor (the avatar menu already covers signed-in). */}
                    <MobileMenu.Item href="https://github.com/Particle-Academy">GitHub</MobileMenu.Item>
                    {!auth && <MobileMenu.Item href="/auth/github">Sign in</MobileMenu.Item>}
                </MobileMenu.Flyout>
            </div>

            {/* Phones get a bottom bar, not a hamburger.
                A drawer hides every destination behind a tap and puts the
                control at the top of a screen held at the bottom. The bar keeps
                the three most-visited places one thumb-reach away, hands the
                long tail to More (the same flyout above), and gives the profile
                menu its own button — the avatar in the header is unreachable on
                a phone, where the actions row has already shed most of itself.

                `as={Link}` is what keeps these client-side visits: MobileMenu.Item
                renders a plain <a> otherwise, and every tap would be a full page
                load. Needs react-fancy >= 4.18. */}
            <div id="site-bottom-nav" className="site-bottom-nav">
                <MobileMenu.BottomBar>
                    <MobileMenu.Item
                        as={Link}
                        href="/docs"
                        icon={<BookOpen size={18} />}
                        active={path === "docs" || path.startsWith("docs/")}
                    >
                        Docs
                    </MobileMenu.Item>
                    <MobileMenu.Item
                        as={Link}
                        href="/packages"
                        icon={<Boxes size={18} />}
                        active={path === "packages" || path.startsWith("packages/")}
                    >
                        Packages
                    </MobileMenu.Item>
                    <MobileMenu.Item
                        as={Link}
                        href="/features"
                        icon={<Blocks size={18} />}
                        active={featuresActive}
                    >
                        Features
                    </MobileMenu.Item>
                    <MobileMenu.Item
                        icon={<MoreHorizontal size={18} />}
                        active={navOpen}
                        onClick={() => setNavOpen(true)}
                    >
                        More
                    </MobileMenu.Item>
                    {auth ? (
                        <MobileMenu.Item
                            icon={<UserRound size={18} />}
                            active={profileOpen || path === "profile"}
                            onClick={() => setProfileOpen(true)}
                        >
                            Profile
                        </MobileMenu.Item>
                    ) : (
                        <MobileMenu.Item href="/auth/github" icon={<LogIn size={18} />}>
                            Sign in
                        </MobileMenu.Item>
                    )}
                </MobileMenu.BottomBar>
            </div>

            {/* The profile menu, as a sheet rather than a dropdown. The header's
                avatar Dropdown anchors to a trigger that is off-screen on a
                phone, so the same actions get a surface that opens from the bar. */}
            {auth && (
                <MobileMenu.Flyout
                    open={profileOpen}
                    onClose={() => setProfileOpen(false)}
                    side="right"
                    title="Your account"
                >
                    <MobileMenu.Item as={Link} href="/profile" icon={<UserRound size={18} />}>
                        Your profile
                    </MobileMenu.Item>
                    <MobileMenu.Item as={Link} href="/showcase/mine">
                        My submissions
                    </MobileMenu.Item>
                    <MobileMenu.Item as={Link} href="/referrals">
                        Refer a friend
                    </MobileMenu.Item>
                    <MobileMenu.Item as={Link} href="/shop">
                        Coin shop
                    </MobileMenu.Item>
                    {adminLink && (
                        <MobileMenu.Item as={Link} href={adminLink.url}>
                            Admin
                        </MobileMenu.Item>
                    )}
                    <MobileMenu.Item
                        onClick={() => {
                            setProfileOpen(false);
                            router.post("/auth/logout");
                        }}
                    >
                        Sign out
                    </MobileMenu.Item>
                </MobileMenu.Flyout>
            )}

            {auth && <ActiveUsersOverlay />}
            <AgentAnalyticsSink />

            {flash.auth_error && (
                <div className="mx-auto w-full max-w-7xl px-4 pt-3">
                    <Callout color="red">{flash.auth_error}</Callout>
                </div>
            )}
            {flash.error && (
                <div className="mx-auto w-full max-w-7xl px-4 pt-3">
                    <Callout color="red">{flash.error}</Callout>
                </div>
            )}
            {flash.submitted && (
                <div className="mx-auto w-full max-w-7xl px-4 pt-3">
                    <Callout color="green">{flash.submitted}</Callout>
                </div>
            )}
            {flash.success && (
                <div className="mx-auto w-full max-w-7xl px-4 pt-3">
                    <Callout color="green">{flash.success}</Callout>
                </div>
            )}

            <main className={bleed ? "flex-1" : "mx-auto w-full max-w-7xl flex-1 px-4 py-10 md:py-14"}>
                {/* The page crossfade is mounted once at the App root
                    (showcase-app.tsx) via <FancyPageTransition>, so it persists
                    across navigation regardless of how each page attaches its
                    Layout. The transition is chosen by the nav switcher below. */}
                {children}
            </main>

            <CommandPalette />

            <footer className="footer">
                <div className="container">
                    {/* Bold, unmissable cross-link to Particle Academy AI (new tab). */}
                    <a
                        href="https://ai.particle.academy/"
                        target="_blank"
                        rel="noopener noreferrer"
                        data-footer-ai-link
                        style={{
                            display: "flex",
                            alignItems: "center",
                            justifyContent: "space-between",
                            gap: 16,
                            marginBottom: 28,
                            padding: "16px 20px",
                            borderRadius: 14,
                            border: "1px solid color-mix(in oklch, #8b5cf6 45%, transparent)",
                            background: "linear-gradient(90deg, color-mix(in oklch, #8b5cf6 16%, transparent), color-mix(in oklch, #f59e0b 12%, transparent))",
                            textDecoration: "none",
                            color: "var(--fg-1)",
                        }}
                    >
                        <span style={{ display: "flex", flexDirection: "column", gap: 2 }}>
                            <span style={{ fontSize: 16, fontWeight: 800, letterSpacing: 0.2 }}>
                                ⚡ Particle Academy AI
                            </span>
                            <span style={{ fontSize: 13, color: "var(--fg-2)" }}>
                                ai.particle.academy — the AI side of Particle Academy
                            </span>
                        </span>
                        <span style={{ fontSize: 14, fontWeight: 700, whiteSpace: "nowrap", color: "#8b5cf6" }}>
                            Visit&nbsp;→
                        </span>
                    </a>
                    <div className="footer-grid">
                        <div>
                            <div className="nav-brand" style={{ marginBottom: 14 }}>
                                {/* loading="lazy" stops React 19 from auto-emitting an
                            <link rel="preload" as="image"> for this img — under
                            Inertia's synchronous renderToString SSR that preload
                            lands in the #app body, but the client hoists it to
                            <head>, causing a hydration mismatch (#418). */}
                        <img src="/showcase-assets/fancy-ui-logo.jpg" alt={__BRAND_NAME__} className="mark" style={{ objectFit: "cover" }} loading="lazy" />
                                <span>{__BRAND_NAME__}</span>
                            </div>
                            <p style={{ margin: 0, fontSize: 13, lineHeight: 1.6, color: "var(--fg-2)", maxWidth: 320 }}>
                                UI primitives engineered for Human+ UX — applications where humans and
                                agents share the same surface, trading control fluidly over MCP bridges.
                            </p>
                        </div>

                        <div>
                            <h2 className="footer__heading">Packages</h2>
                            <ul>
                                <li><Link href="/packages">All packages</Link></li>
                                <li><Link href="/starter-kits">Starter kits</Link></li>
                                <li><Link href="/showcase">Showcase</Link></li>
                                <li><Link href="/agent-playground">Agent Playground</Link></li>
                            </ul>
                        </div>

                        {features.length > 0 && (
                            <div>
                                <h2 className="footer__heading">Features</h2>
                                <ul>
                                    {features.map((feature) => (
                                        <li key={feature.slug}>
                                            <Link href={feature.href}>{feature.name}</Link>
                                        </li>
                                    ))}
                                    {FEATURE_PAGES.map((page) => (
                                        <li key={page.href}>
                                            <Link href={page.href}>{page.name}</Link>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}

                        <div>
                            <h2 className="footer__heading">Learn</h2>
                            <ul>
                                <li><Link href="/docs">Docs</Link></li>
                                <li><Link href="/docs/tanstack">TanStack</Link></li>
                                <li><Link href="/learn">{__BRAND_NAME__} Curriculum</Link></li>
                                <li><Link href="/dreaming">Dreaming</Link></li>
                                <li><a href="/docs/human-plus-ux.md">Human+ whitepaper</a></li>
                                <li><Link href="/docs/requirements">Minimum requirements</Link></li>
                                <li><Link href="/leaderboard">Leaderboard</Link></li>
                            </ul>
                        </div>

                        <div>
                            <h2 className="footer__heading">Connect</h2>
                            <ul>
                                <li>
                                    <a href="https://github.com/particle-academy" target="_blank" rel="noopener noreferrer">
                                        GitHub
                                    </a>
                                </li>
                                <li><Link href="/shop">Coin shop</Link></li>
                                <li><Link href="/pw">Password generator</Link></li>
                                {auth ? (
                                    <>
                                        <li><Link href="/showcase/mine">My submissions</Link></li>
                                        <li><Link href="/profile">Your profile</Link></li>
                                        <li><Link href="/referrals">Refer a friend</Link></li>
                                    </>
                                ) : (
                                    <li><a href="/auth/github">Sign in</a></li>
                                )}
                            </ul>
                        </div>
                    </div>

                    <div className="footer-bottom">
                        <span>
                            © Particle Academy · MIT
                            {" · "}
                            <TakeTheTourButton className="as-link" />
                            {" · "}
                            <ConsentPreferencesTrigger />
                        </span>
                        <ConsentReloadNotice />
                        {/* The kit version links to what it supports — that page is the
                            only place the browser/PHP/Node floors are written down, and
                            the version chip is where someone looks for them. */}
                        <span className="right">
                            {__BRAND_NAME__} · <Link href="/docs/requirements" title="Supported browsers and versions">v{__KIT_VERSION__}</Link> · react-fancy {__REACT_FANCY_VERSION__}
                        </span>
                    </div>
                </div>
            </footer>

            {/* fancy-inertia's Inertia⇄PWA adapter. Same redeploy detector as
                before (new build → "refresh" prompt, via Inertia's asset version)
                + offline-aware navigation (defers a visit made offline, replays on
                reconnect) + an offline notice. The SW half is inert here — the
                showcase registers no service worker — so detection is unchanged. */}
            <FancyInertiaPwa
                updateTitle={__BRAND_NAME__ + " just updated"}
                updateDescription="Refresh to get the latest build."
            />
        </div>
        </SiteWalkthrough>
        <ConsentPreferences />
        </ConsentProvider>
    );
}

/**
 * Live page-transition picker. Reads/sets the active transition from
 * fancy-inertia's <FancyTransitionProvider> (persisted to localStorage), so
 * choosing one here re-scopes every subsequent navigation across the showcase.
 */
/**
 * Re-opens the site's "What's new" notice (fancy-whats-new, mounted once in the
 * provider tree) with the newest cards, whether or not they were seen.
 */
function WhatsNewButton() {
    const { show } = useShowcaseWhatsNew();

    return (
        <Tooltip content="What's new">
            <Button
                variant="ghost"
                size="md"
                icon="megaphone"
                onClick={show}
                aria-label="What's new"
                data-co-handle="whats-new"
                // The header's own control look, on the kit's Button.
                className="btn btn-ghost"
                style={{ height: 34, padding: "0 10px" }}
            />
        </Tooltip>
    );
}

function TransitionSwitcher() {
    const { transition, setTransition, transitions } = useFancyTransition();
    return (
        <Dropdown>
            <Dropdown.Trigger>
                {/* No Tooltip wrapper — its hover bubble overlapped the open
                    menu's first item. The aria-label carries the accessible name. */}
                <button
                    className="btn btn-ghost"
                    style={{ height: 34, padding: "0 10px" }}
                    aria-label="Page transition"
                    title="Page transition"
                >
                    <Sparkles size={16} />
                </button>
            </Dropdown.Trigger>
            <Dropdown.Items>
                {transitions.map((t) => (
                    <Dropdown.Item key={t} onClick={() => setTransition(t)}>
                        <span className="inline-flex w-full items-center justify-between gap-6">
                            {FANCY_TRANSITION_LABELS[t]}
                            {transition === t && <Check size={14} className="text-violet-500" />}
                        </span>
                    </Dropdown.Item>
                ))}
            </Dropdown.Items>
        </Dropdown>
    );
}

/**
 * Site-wide co-browsing control. A connected agent can drive *any* page while
 * the human watches; this is the human's entry point + take-back. The session
 * itself (the in-page MCP server + relay) lives in <CoBrowseProvider> above the
 * page outlet, so it survives Inertia navigations — this is just its surface.
 */
function CoBrowseControl() {
    const session = useCoBrowse();
    const [open, setOpen] = useState(false);
    if (!session) return null;
    const sharing = session.session != null;
    return (
        <div className="co-browse-control" style={{ position: "relative" }}>
            <Tooltip content="Let an agent co-drive this site">
                <button
                    className="btn btn-ghost"
                    style={{ height: 34, padding: "0 10px", position: "relative" }}
                    onClick={() => setOpen((o) => !o)}
                    aria-label="Agent co-browsing"
                    aria-expanded={open}
                    data-co-browse-trigger
                >
                    <Bot size={16} />
                    {sharing && (
                        <span className="co-browse-trigger-dot" data-state={session.relayState} aria-hidden />
                    )}
                </button>
            </Tooltip>
            {open && (
                <>
                    <div className="co-browse-popover-scrim" onClick={() => setOpen(false)} aria-hidden />
                    <div className="co-browse-popover" role="dialog" aria-label="Agent co-browsing">
                        <CoBrowsePresence session={session} />
                    </div>
                </>
            )}
        </div>
    );
}

function PlayerChip({ player }: { player: PlayerSummary }) {
    return (
        <div
            className="flex shrink-0 items-center gap-2 whitespace-nowrap rounded-full border border-zinc-200 bg-zinc-50 py-1 pl-3 pr-1 text-xs font-medium text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300"
            title={`${player.levelName ?? "Level " + player.level} · ${player.totalXp.toLocaleString()} XP${player.pro ? ` · Pro (${player.proSource})` : ""}`}
        >
            {player.pro && (
                <span className="rounded-full bg-gradient-to-r from-violet-500 to-fuchsia-500 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">
                    Pro
                </span>
            )}
            <span className="inline-flex items-center gap-1">
                <span className="text-violet-600 dark:text-violet-400">Lv {player.level}</span>
            </span>
            <span className="rounded-full bg-amber-100 px-2 py-0.5 font-semibold text-amber-800 dark:bg-amber-900/30 dark:text-amber-300">
                {player.coins.toLocaleString()} ◈
            </span>
        </div>
    );
}
