"use client";

import Link from "next/link";
import { BrandMark } from "@/components/brand/BrandText";
import { BrandLogo } from "@/components/layout/BrandLogo";
import { BRAND_NAME } from "@/lib/brand";
import { usePrefs } from "@/components/prefs/PrefsProvider";
import { usePortal } from "@/components/portal/PortalProvider";
import { POOJAS_PATH, PRODUCTS_PATH } from "@/lib/siteRoutes";
import { SocialLinks } from "@/components/layout/SocialLinks";
import { SECTION_INNER } from "@/lib/layout";
import type { MsgKey } from "@/lib/i18n";

type FootItem = { href?: string; key: MsgKey; onClick?: () => void };

function FootLink({ href, label, onClick }: { href?: string; label: string; onClick?: () => void }) {
  const className = "text-left text-sm text-on-surface-variant transition hover:text-primary";
  if (onClick) {
    return (
      <a
        href="/account"
        className={className}
        onClick={(event) => {
          event.preventDefault();
          onClick();
        }}
      >
        {label}
      </a>
    );
  }
  if (!href) return <span className="text-sm text-on-surface-variant">{label}</span>;
  const external = href.startsWith("http");
  if (external) {
    return (
      <a href={href} target="_blank" rel="noreferrer" className={className}>
        {label}
      </a>
    );
  }
  return (
    <Link href={href} className={className}>
      {label}
    </Link>
  );
}

function FootCol({ title, items }: { title: string; items: { href?: string; label: string; onClick?: () => void }[] }) {
  return (
    <div>
      <h4 className="mb-4 text-[11px] font-bold uppercase tracking-widest text-primary">{title}</h4>
      <ul className="space-y-2">
        {items.map((item) => (
          <li key={item.label}>
            <FootLink href={item.href} label={item.label} onClick={item.onClick} />
          </li>
        ))}
      </ul>
    </div>
  );
}

export function Footer({
  instagram,
  facebook,
  youtube,
}: {
  text?: string;
  address?: string;
  phone?: string;
  instagram?: string;
  facebook?: string;
  youtube?: string;
  logoUrl?: string;
}) {
  const { t } = usePrefs();
  const { openAuth } = usePortal();
  const year = new Date().getFullYear();

  const company: FootItem[] = [
    { href: "/about", key: "footer.about" },
    { href: "/contact", key: "footer.contact" },
    { href: "/careers", key: "footer.careers" },
    { href: "/blog", key: "footer.blog" },
    { href: "/help", key: "footer.help" },
  ];

  const consult: FootItem[] = [
    { href: "/astrologers", key: "footer.astrologers" },
    { href: "/astrologers", key: "footer.chat" },
    { href: "/astrologers", key: "footer.call" },
    { href: "/#consultation", key: "footer.video" },
    { href: "/#all-services", key: "footer.categories" },
  ];

  const astrology: FootItem[] = [
    { href: "/?tool=kundli#free-tools", key: "footer.kundli" },
    { href: "/?tool=match#free-tools", key: "footer.match" },
    { href: "/?tool=horoscope#horoscope", key: "footer.horoscope" },
    { href: "/?tool=rashi#free-tools", key: "footer.rashi" },
    { href: "/?tool=nakshatra#free-tools", key: "footer.nakshatra" },
    { href: "/?tool=numerology#free-tools", key: "footer.numerology" },
    { href: "/?tool=tarot#free-tools", key: "footer.tarot" },
  ];

  const spiritual: FootItem[] = [
    { href: POOJAS_PATH, key: "footer.pooja" },
    { href: "/#pooja-temples", key: "footer.temple" },
    { href: "/religious-travel", key: "footer.yatra" },
    { href: PRODUCTS_PATH, key: "footer.products" },
  ];

  const forAstrologers: FootItem[] = [
    { href: "/#join", key: "footer.become" },
    { key: "footer.login", onClick: () => openAuth("login") },
    { href: "/contact", key: "footer.partner" },
  ];

  const legal: FootItem[] = [
    { href: "/terms", key: "footer.terms" },
    { href: "/privacy-policy", key: "footer.privacy" },
    { href: "/refund-policy", key: "footer.refund" },
    { href: "/disclaimer", key: "footer.disclaimer" },
  ];

  return (
    <footer className="relative z-10 mt-12 w-full bg-surface-lowest/90 pb-8 pt-16 backdrop-blur-2xl">
      <div className={SECTION_INNER}>
        <div className="grid grid-cols-2 gap-8 py-4 sm:grid-cols-3 lg:grid-cols-5">
          <div>
            <Link href="/" className="mb-4 inline-block" aria-label={BRAND_NAME}>
              <BrandLogo className="h-10 sm:h-12" />
            </Link>
            <ul className="space-y-2">
              {company.map((item) => (
                <li key={item.key}>
                  <FootLink href={item.href} label={t(item.key)} />
                </li>
              ))}
            </ul>
          </div>
          <FootCol title={t("footer.consult")} items={consult.map((item) => ({ ...item, label: t(item.key) }))} />
          <FootCol title={t("footer.astrology")} items={astrology.map((item) => ({ ...item, label: t(item.key) }))} />
          <FootCol title={t("footer.spiritual")} items={spiritual.map((item) => ({ ...item, label: t(item.key) }))} />
          <FootCol
            title={t("footer.forAstrologers")}
            items={forAstrologers.map((item) => ({ ...item, label: t(item.key) }))}
          />
        </div>

        <div className="mt-8 rounded-xl border border-primary/30 bg-surface-container px-4 py-3 text-center sm:px-6">
          <p className="text-[11px] font-bold uppercase tracking-[0.18em] text-primary">{t("footer.warningLabel")}</p>
          <p className="mx-auto mt-1 max-w-4xl text-[12px] font-semibold leading-relaxed text-on-surface-variant">
            {t("footer.warning")}
          </p>
        </div>

        <div className="mt-6 flex flex-col items-center justify-between gap-4 border-t border-outline-variant/30 pt-6 sm:flex-row">
          <div className="flex flex-col items-center gap-2 sm:flex-row sm:items-center sm:gap-4">
            <p className="text-xs text-on-surface-variant">
              © {year} <BrandMark />
            </p>
            <nav className="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-xs text-on-surface-variant">
              {legal.map((item) => (
                <Link key={item.key} href={item.href || "/"} className="transition hover:text-primary">
                  {t(item.key)}
                </Link>
              ))}
            </nav>
          </div>
          <SocialLinks instagram={instagram} facebook={facebook} youtube={youtube} iconClassName="h-9 w-9" />
        </div>
      </div>
    </footer>
  );
}
