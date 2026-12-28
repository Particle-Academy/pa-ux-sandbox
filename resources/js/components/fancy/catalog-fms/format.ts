import type { BillingInterval, PlanPrice } from "./types";

/** Currencies with no minor unit (amounts are whole, not /100). */
const ZERO_DECIMAL = new Set([
  "bif", "clp", "djf", "gnf", "jpy", "kmf", "krw", "mga", "pyg",
  "rwf", "vnd", "vuv", "xaf", "xof", "xpf",
]);

/** Currencies with no fractions whose amounts Stripe still takes as /100: 500 is 5 UGX. */
const WHOLE_UNIT = new Set(["isk", "ugx"]);

/** Currencies whose minor unit is a thousandth (amounts are /1000). */
const THREE_DECIMAL = new Set(["bhd", "iqd", "jod", "kwd", "lyd", "omr", "tnd"]);

/**
 * The locale used when the host passes none. Fixed, because the runtime's own
 * locale differs between a server and a visitor's browser, and the two renders
 * then disagree when React hydrates.
 */
export const DEFAULT_LOCALE = "en-US";

/** A usable locale tag: accepts `pt_BR` for `pt-BR`, and falls back to the default. */
function resolveLocale(locale: string): string {
  try {
    return Intl.getCanonicalLocales(locale.replace(/_/g, "-"))[0] ?? DEFAULT_LOCALE;
  } catch {
    return DEFAULT_LOCALE;
  }
}

/** Format a plain number, e.g. 12500 → "12,500". */
export function formatNumber(value: number, locale: string = DEFAULT_LOCALE): string {
  return new Intl.NumberFormat(resolveLocale(locale)).format(value);
}

/**
 * Format a minor-unit amount as a currency string, e.g. 2999 USD → "$29.99".
 * Pass the page's `locale` (e.g. `"de-DE"`) for another language's format.
 */
export function formatMoney(
  amount: number,
  currency: string,
  locale: string = DEFAULT_LOCALE,
): string {
  const cur = currency.toLowerCase();
  const decimals = ZERO_DECIMAL.has(cur) ? 0 : THREE_DECIMAL.has(cur) ? 3 : 2;
  const value = amount / 10 ** decimals;
  // An amount with a fraction shows it: the locale data has no decimals for HUF
  // and others, but Stripe charges them. Otherwise the locale data decides.
  const fraction = amount % 10 ** decimals !== 0;
  const shown = decimals !== 2 || fraction ? decimals : WHOLE_UNIT.has(cur) ? 0 : undefined;
  try {
    return new Intl.NumberFormat(resolveLocale(locale), {
      style: "currency",
      currency: currency.toUpperCase(),
      minimumFractionDigits: shown,
      maximumFractionDigits: shown,
    }).format(value);
  } catch {
    // Unknown currency code — fall back to a plain number + code.
    return `${value} ${currency.toUpperCase()}`;
  }
}

const SHORT: Record<BillingInterval, string> = {
  day: "day",
  week: "wk",
  month: "mo",
  year: "yr",
  one_time: "",
};

/** Suffix for a price, e.g. "/mo", "/3 mo", or "" for one-time. */
export function intervalSuffix(interval: BillingInterval, count = 1): string {
  if (interval === "one_time") return "";
  const unit = SHORT[interval];
  return count > 1 ? `/${count} ${unit}` : `/${unit}`;
}

/** Pick a plan's price for a given interval (or its first/only price). */
export function priceForInterval(
  prices: PlanPrice[],
  interval: BillingInterval,
): PlanPrice | undefined {
  return prices.find((p) => p.interval === interval) ?? prices[0];
}

/** The distinct, sorted set of billing intervals across a list of plans. */
export function intervalsFromPlans(
  plans: { prices: PlanPrice[] }[],
): BillingInterval[] {
  const order: BillingInterval[] = ["day", "week", "month", "year", "one_time"];
  const seen = new Set<BillingInterval>();
  for (const plan of plans) for (const p of plan.prices) seen.add(p.interval);
  return order.filter((i) => seen.has(i));
}
