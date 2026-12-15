import { ASTROLOGER_SERVICES } from "@/lib/astrologer-services";
import { stripHtml, stripPublicPrices } from "@/lib/html";
import { serviceTextKeys, type Locale, type MsgKey } from "@/lib/i18n";
import { POOJAS_PATH, PRODUCTS_PATH } from "@/lib/siteRoutes";
import type { AstrologyService, ContentI18n } from "@/types/wordpress";

export type SiteServiceLink = {
  id: string;
  label: string;
  short: string;
  hint: string;
  detail: string;
  href: string;
  group: "consult" | "offer";
  durationMinutes?: number;
  i18n?: ContentI18n;
};

/** Dropdown and booking labels. A filled language box wins. Otherwise the built-in translation is used. */
export function serviceMenuText(
  item: SiteServiceLink,
  locale: Locale,
  t: (key: MsgKey) => string,
): { title: string; hint: string } {
  const keys = serviceTextKeys(item.label);
  if (locale !== "en") {
    const pack = item.i18n?.[locale];
    const title = pack?.title?.trim();
    const hint = pack?.short_description?.trim();
    if (title || hint) {
      return {
        title: title || (keys ? t(keys.menu) : item.label),
        hint: hint || (keys ? t(keys.hint) : item.hint),
      };
    }
  }
  if (keys) return { title: t(keys.menu), hint: t(keys.hint) };
  return { title: item.label, hint: item.hint };
}

export const OFFERING_SERVICES: SiteServiceLink[] = [
  {
    id: "pooja",
    label: "Pooja & Homam",
    short: "Pooja",
    hint: "Rituals arranged with care",
    detail: "Homam and pooja booked with a priest, then confirmed privately for your sankalpa.",
    href: POOJAS_PATH,
    group: "offer",
  },
  {
    id: "products",
    label: "Spiritual products",
    short: "Products",
    hint: "Rudraksha, yantras, elas",
    detail: "Hand-selected Rudrakshas, Yantras, Elas and traditional pooja essentials—energised through authentic Vedic rituals.",
    href: PRODUCTS_PATH,
    group: "offer",
  },
  {
    id: "yatra",
    label: "Temple Yatra",
    short: "Yatra",
    hint: "Darshan guidance",
    detail: "Temple timing and darshan notes so the family can travel with clarity.",
    href: "/religious-travel",
    group: "offer",
  },
  {
    id: "horoscope",
    label: "Daily horoscope",
    short: "Horoscope",
    hint: "Today’s rashi note",
    detail: "Free daily rashi, live panchang, and lucky notes. Full reading is by video.",
    href: "/#horoscope",
    group: "offer",
  },
  {
    id: "video",
    label: "Video consulting",
    short: "Video",
    hint: "Online session",
    detail: "Sit with an astrologer on video. Pick a free date on the calendar.",
    href: "/#consultation",
    group: "offer",
  },
];

export function publicSpecialtyLine(text: string): string {
  const mapped = stripPublicPrices(text || "")
    .replace(/ashtamangala\s*prasnam/gi, "Prashna")
    .replace(/thamboola\s*prasnam/gi, "Prashna")
    .replace(/jathakam(?:\s*analysis)?/gi, "Jathakam")
    .replace(/jathaka(?:\s*analysis)?/gi, "Jathakam")
    .replace(/\bkundali\b/gi, "Jathakam")
    .replace(/\bkundli\b/gi, "Jathakam")
    .replace(/prasnam/gi, "Prashna")
    .replace(/porutham(?:\s*\(horoscope matching\))?/gi, "Matchmaking")
    .replace(/\s*[|/·,]\s*/g, " · ");
  const parts = mapped
    .split(" · ")
    .map((part) => part.trim())
    .filter(Boolean);
  return [...new Set(parts.map((part) => publicServiceName(part) || part))].join(" · ");
}

export function publicServiceName(title: string): string {
  const t = stripPublicPrices(title || "").trim();
  const lower = t.toLowerCase();
  if (/ashtamangala/.test(lower)) return "Prashna";
  if (/porutham|guna milan|matchmaking/.test(lower)) return "Matchmaking";
  if (/jathak|kundli|kundali|birth.?chart/.test(lower) && !/match|porutham|guna/.test(lower)) return "Jathakam";
  if (/^horoscope$/.test(lower)) return "Horoscope";
  if (/prasnam|prashna/.test(lower)) return "Prashna";
  if (/parihara|remed/.test(lower)) return "Remedies";
  if (/family/.test(lower)) return "Family guidance";
  return t;
}

function publicServiceHint(title: string, hint: string): string {
  const cleaned = stripPublicPrices(stripHtml(hint || "")).trim();
  const lower = `${title} ${cleaned}`.toLowerCase();
  if (/ashtamangala|thamboola/.test(lower)) return "Question-based reading";
  if (/porutham|guna milan|matchmaking/.test(lower)) return "Guna milan";
  if (/jathak|kundli|birth.?chart/.test(lower)) return "Birth-chart reading";
  if (/prasnam|prashna/.test(lower)) return "Question-based predictions";
  if (/parihara|remed/.test(lower)) return "Planetary doshas & obstacles";
  if (/family/.test(lower)) return "Finance, career & marriage";
  return cleaned;
}

function publicServiceDetail(title: string, raw: string): string {
  const cleaned = stripPublicPrices(stripHtml(raw || "")).trim();
  if (cleaned.length > 48) return cleaned;
  const lower = `${title} ${cleaned}`.toLowerCase();
  if (/ashtamangala|thamboola|prasnam|prashna/.test(lower)) {
    return "One question, direct answer. Horary astrology for what’s stuck right now.";
  }
  if (/porutham|guna milan|matchmaking/.test(lower)) {
    return "Compatibility beyond charts. Guna milan, mangal, future remedies.";
  }
  if (/jathak|kundli|birth.?chart/.test(lower)) {
    return "Bring your birth chart. Leave with clarity on dasha, dosha and direction.";
  }
  if (/parihara|remed/.test(lower)) {
    return "Mantras, stones, practical fixes. Not fear — doable, daily correction.";
  }
  if (/family/.test(lower)) {
    return "For children, parents, home. Education, career, health and peace.";
  }
  return cleaned || "Personal video consulting with a MaharshiOm astrologer.";
}

function uniqueByLabel(items: SiteServiceLink[]): SiteServiceLink[] {
  const seen = new Set<string>();
  return items.filter((item) => {
    const key = item.label.toLowerCase();
    if (seen.has(key)) return false;
    seen.add(key);
    return true;
  });
}

function consultDuration(label: string, minutes?: number) {
  if (minutes) return minutes;
  const key = label.toLowerCase();
  if (/prashna/.test(key)) return 15;
  if (/match/.test(key)) return 40;
  if (/remed/.test(key)) return 20;
  return 30;
}

/** Home consultation accordion anchor for Horoscope, Prashna, and the other readings. */
export function consultPanelAnchor(label: string): string {
  const key = (label || "").toLowerCase();
  if (/kundli|kundali|jathak|birth|^horoscope$|horoscope reading/.test(key) && !/match/.test(key)) return "svc-kundli";
  if (/prashna|prasna|ashtamangala|thamboola/.test(key)) return "svc-prashna";
  if (/match|porutham|guna/.test(key)) return "svc-matchmaking";
  if (/family/.test(key)) return "svc-family";
  if (/remed|parihara/.test(key)) return "svc-remedies";
  const slug = key.replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "") || "service";
  return `svc-${slug}`;
}

export function consultPanelHref(label: string): string {
  return `/#${consultPanelAnchor(label)}`;
}

/** Popular Astrology Services accordion id — Family guidance opens Life Guidance. */
export function popularAccordionId(label: string): string {
  const key = (label || "").toLowerCase();
  if ((/kundli|kundali|birth|jathak/.test(key) || /^horoscope$/.test(key.trim())) && !/match/.test(key)) return "pop-kundli";
  if (/match|marriage|love/.test(key)) return "pop-marriage";
  if (/prashna/.test(key)) return "pop-prashna";
  if (/remed/.test(key)) return "pop-remedies";
  if (/career/.test(key)) return "pop-career";
  if (/business/.test(key)) return "pop-business";
  if (/vastu/.test(key)) return "pop-vastu";
  return "pop-life";
}

export function popularAccordionHref(label: string): string {
  return `/#${popularAccordionId(label)}`;
}

export function consultServicesFromWp(services: AstrologyService[]): SiteServiceLink[] {
  const fromWp = (services || [])
    .filter((service) => service?.title)
    .map((service) => {
      const label = publicServiceName(service.title);
      const raw = service.short_description || service.full_description || "";
      return {
        id: service.slug || label.toLowerCase().replace(/\s+/g, "-"),
        label,
        short: label.replace(" guidance", ""),
        hint: publicServiceHint(service.title, raw) || "Video consulting",
        detail: publicServiceDetail(service.title, raw),
        href: consultPanelHref(label),
        group: "consult" as const,
        durationMinutes: consultDuration(label, service.duration_minutes || undefined),
        i18n: service.i18n,
      };
    })
    .filter((item) => item.label && !/^consultation$/i.test(item.label));

  if (fromWp.length) return uniqueByLabel(fromWp);

  return ASTROLOGER_SERVICES.filter((item) => item.title !== "Consultation").map((item) => ({
    id: item.title.toLowerCase().replace(/\s+/g, "-"),
    label: item.title,
    short: item.title.replace(" guidance", ""),
    hint: item.hint,
    detail: publicServiceDetail(item.title, item.hint),
    href: consultPanelHref(item.title),
    group: "consult" as const,
    durationMinutes: consultDuration(item.title),
  }));
}

export function allSiteServices(services: AstrologyService[] = []): SiteServiceLink[] {
  const consult = consultServicesFromWp(services);
  const extra = OFFERING_SERVICES.filter(
    (item) => !consult.some((row) => row.label.toLowerCase() === item.label.toLowerCase() || row.short.toLowerCase() === item.short.toLowerCase()),
  );
  return uniqueByLabel([...consult, ...extra]);
}
