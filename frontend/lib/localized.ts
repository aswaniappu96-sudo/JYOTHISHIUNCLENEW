import { useMemo } from "react";
import { usePrefs } from "@/components/prefs/PrefsProvider";
import type { Locale } from "@/lib/i18n";
import type { WPPage } from "@/types/wordpress";

export type ItemI18n = Partial<Record<string, Partial<Record<string, string>>>>;

type WithI18n = { i18n?: ItemI18n };

const TAMIL_LEFT_VOWEL = /[\u0BC6\u0BC7\u0BC8]/;
const TAMIL_CONSONANT = /[\u0B95-\u0BB9]/;
const TAMIL_MARK = /[\u0BBE-\u0BCD]/;

/**
 * Some saved Tamil puts the left-hand vowel mark before the letter (ேஹ instead of ஹே).
 * Move that mark back onto the letter. Marks that already sit on a letter stay put.
 */
export function repairTamilText(text: string) {
  const chars = [...text];
  const out: string[] = [];
  for (let i = 0; i < chars.length; i++) {
    const prev = out.length ? out[out.length - 1] : "";
    const next = chars[i + 1] || "";
    if (TAMIL_LEFT_VOWEL.test(chars[i]) && TAMIL_CONSONANT.test(next) && !TAMIL_CONSONANT.test(prev)) {
      out.push(next, chars[i]);
      i += 1;
      continue;
    }
    if (TAMIL_MARK.test(chars[i]) && !TAMIL_CONSONANT.test(prev)) continue;
    out.push(chars[i]);
  }
  return out
    .join("")
    .replace(/\u0BC6\u0BBE/g, "\u0BCA")
    .replace(/\u0BC7\u0BBE/g, "\u0BCB")
    .replace(/\u0BC8\u0BBE/g, "\u0BCC");
}

export function withLocale<T extends WithI18n>(item: T, locale: Locale): T {
  if (locale === "en") return item;
  const pack = item.i18n?.[locale];
  if (!pack) return item;
  const next = { ...item };
  for (const [key, value] of Object.entries(pack)) {
    if (value && String(value).trim()) {
      const text = locale === "ta" ? repairTamilText(String(value)) : String(value);
      (next as Record<string, unknown>)[key] = text;
    }
  }
  return next;
}

export function withLocaleList<T extends WithI18n>(items: T[], locale: Locale): T[] {
  return items.map((item) => withLocale(item, locale));
}

export function useLocalized<T extends WithI18n>(item: T): T {
  const { locale } = usePrefs();
  return useMemo(() => withLocale(item, locale), [item, locale]);
}

export function useLocalizedList<T extends WithI18n>(items: T[]): T[] {
  const { locale } = usePrefs();
  return useMemo(() => withLocaleList(items, locale), [items, locale]);
}

const EMPTY_PAGE: WPPage = { id: 0, slug: "", title: "", content: "" };

export function useLocalizedPage(page: WPPage | null | undefined): WPPage | null {
  const loc = useLocalized(page ?? EMPTY_PAGE);
  return page ? loc : null;
}
