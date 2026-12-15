"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useEffect, useMemo, useRef, useState } from "react";
import { PoojaCard } from "@/components/cards/PoojaCard";
import { ProductCard } from "@/components/cards/ProductCard";
import { CatalogFilterBar } from "@/components/pages/CatalogFilterBar";
import { PoojaVendorsSection } from "@/components/pages/PoojaVendorsSection";
import { BookConsultationButton } from "@/components/portal/BookConsultationButton";
import { PageHeading } from "@/components/home/SectionHeading";
import { usePrefs } from "@/components/prefs/PrefsProvider";
import { Eyebrow } from "@/components/pages/PageHero";
import {
  matchesQuery,
  poojaFilterChips,
  poojaHaystack,
  poojaMatchesGroup,
  productHaystack,
  productKindChips,
  productMatchesKind,
  productStockChips,
} from "@/lib/catalogFilters";
import { useLocalizedList, useLocalizedPage } from "@/lib/localized";
import { imageSrc } from "@/lib/media";
import { POOJAS_PATH, PRODUCTS_PATH, servicesTab } from "@/lib/siteRoutes";
import type { CatalogCategory, Pooja, Product, Vendor, WPPage } from "@/types/wordpress";

export function ServicesView({
  poojas,
  products,
  poojaCategories = [],
  productCategories = [],
  page,
  whatsappNumber,
  vendors = [],
  initialTab = "poojas",
}: {
  poojas: Pooja[];
  products: Product[];
  poojaCategories?: CatalogCategory[];
  productCategories?: CatalogCategory[];
  page?: WPPage | null;
  whatsappNumber: string;
  vendors?: Vendor[];
  initialTab?: "poojas" | "products";
}) {
  const router = useRouter();
  const { locale, t } = usePrefs();
  const searchParams = useSearchParams();
  const tab = servicesTab(searchParams.get("tab") ?? initialTab);
  const loc = useLocalizedPage(page);
  const heroImage = imageSrc(loc?.featured_image);
  const poojaItems = useLocalizedList(poojas);
  const productItems = useLocalizedList(products);
  const [poojaQuery, setPoojaQuery] = useState("");
  const [poojaGroup, setPoojaGroup] = useState("all");
  const [productQuery, setProductQuery] = useState("");
  const [productKind, setProductKind] = useState("all");
  const [productStock, setProductStock] = useState("all");

  const poojaChips = useMemo(() => poojaFilterChips(poojaItems, poojaCategories), [poojaItems, poojaCategories]);
  const visiblePoojas = useMemo(
    () =>
      poojaItems.filter(
        (item) => poojaMatchesGroup(item, poojaGroup) && matchesQuery(poojaHaystack(item), poojaQuery),
      ),
    [poojaItems, poojaGroup, poojaQuery],
  );
  const productKinds = useMemo(() => productKindChips(productItems, productCategories), [productItems, productCategories]);
  const productStocks = useMemo(() => productStockChips(productItems), [productItems]);
  const visibleProducts = useMemo(
    () =>
      productItems.filter((item) => {
        const kindOk = productMatchesKind(item, productKind);
        const stockOk = productStock === "all" || (item.availability || "in_stock") === productStock;
        return kindOk && stockOk && matchesQuery(productHaystack(item), productQuery);
      }),
    [productItems, productKind, productStock, productQuery],
  );

  const cardsRef = useRef<HTMLElement>(null);

  useEffect(() => {
    const hash = window.location.hash;
    if (hash === "#products") {
      router.replace(PRODUCTS_PATH, { scroll: false });
    } else if (hash === "#pooja" || hash === "#poojas") {
      router.replace(POOJAS_PATH, { scroll: false });
    }
  }, [router]);

  useEffect(() => {
    const node = cardsRef.current;
    if (!node) return;
    const timer = window.setTimeout(() => {
      const header = document.querySelector("header");
      const offset = (header?.getBoundingClientRect().height || 72) + 16;
      const top = node.getBoundingClientRect().top + window.scrollY - offset;
      const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
      window.scrollTo({ top: Math.max(0, top), behavior: reduce ? "auto" : "smooth" });
    }, 60);
    return () => window.clearTimeout(timer);
  }, [tab]);

  return (
    <div>
      <section className="relative overflow-hidden px-4 py-12 text-center md:px-12">
        {heroImage ? <img src={heroImage} alt="" className="pointer-events-none absolute inset-0 h-full w-full object-cover opacity-20" /> : null}
        <div className="pointer-events-none absolute top-0 left-1/2 h-[340px] w-[700px] -translate-x-1/2 rounded-full bg-secondary-container/25 blur-[120px]" />
        <div className="relative mx-auto flex max-w-5xl flex-col items-center">
          <Eyebrow className="mb-4">{loc?.eyebrow || "Vedic Tantric Shastra · Anushthana Protocols"}</Eyebrow>
          <PageHeading as="h1" tone="ink" title={loc?.title || "Sacred Services & Divine Consecrations"} className="mb-3 max-w-4xl" />
          <p className="mb-8 max-w-3xl text-base leading-relaxed text-on-surface-variant">
            {loc?.hero_copy ||
              "Ancient Shastric Poojas, Vedic Homams & Consecrated Planetary Artifacts calibrated precisely to your individual birth Nakshatra, Dasha coordinates, and planetary afflictions."}
          </p>
          <div
            role="tablist"
            aria-label="Poojas or products"
            className="mx-auto flex w-full max-w-[280px] items-center rounded-full border border-[#EAD9B0]/80 bg-white/85 p-0.5 shadow-[0_4px_14px_rgba(46,32,12,0.08)] backdrop-blur-md sm:max-w-none sm:w-auto sm:p-1"
          >
            <Link
              href={POOJAS_PATH}
              replace
              scroll={false}
              role="tab"
              aria-label="Poojas"
              aria-selected={tab === "poojas"}
              className={`inline-flex flex-1 items-center justify-center rounded-full px-3 py-1.5 text-[12px] font-semibold whitespace-nowrap transition sm:flex-none sm:px-5 sm:py-2 sm:text-[13px] md:text-[14px] ${
                tab === "poojas"
                  ? "bg-primary-container text-on-primary shadow-[0_0_12px_rgba(229,195,120,0.28)]"
                  : "text-on-surface-variant hover:text-primary"
              }`}
            >
              <span className="sm:hidden">Poojas</span>
              <span className="hidden sm:inline">Poojas & Homams</span>
            </Link>
            <Link
              href={PRODUCTS_PATH}
              replace
              scroll={false}
              role="tab"
              aria-label="Products"
              aria-selected={tab === "products"}
              className={`inline-flex flex-1 items-center justify-center rounded-full px-3 py-1.5 text-[12px] font-semibold whitespace-nowrap transition sm:flex-none sm:px-5 sm:py-2 sm:text-[13px] md:text-[14px] ${
                tab === "products"
                  ? "bg-primary-container text-on-primary shadow-[0_0_12px_rgba(229,195,120,0.28)]"
                  : "text-on-surface-variant hover:text-primary"
              }`}
            >
              <span className="sm:hidden">Products</span>
              <span className="hidden sm:inline">Spiritual Products</span>
            </Link>
          </div>
          <div className="mt-8 flex flex-wrap items-center justify-center gap-4 text-xs text-on-surface-variant/80">
            <span className="flex items-center gap-1.5">
              <span className="h-2 w-2 animate-pulse rounded-full bg-primary" />
              CURRENT MUHURTA: <strong className="font-semibold text-primary">Abhijit (Surya Auspice)</strong>
            </span>
            <span className="text-outline-variant">|</span>
            <span>
              PRIESTHOOD: <span className="text-on-surface">Gurukula-Trained Acharyas</span>
            </span>
            <span className="text-outline-variant">|</span>
            <span>
              SANKALPA: <span className="text-on-surface">100% Personalized to Your Name & Gotra</span>
            </span>
          </div>
        </div>
      </section>

      {tab === "poojas" ? (
        <section ref={cardsRef} className="scroll-mt-36 px-4 pb-16 md:px-12">
          <div className="mx-auto max-w-7xl">
            <div className="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-end">
              <div>
                <div className="mb-1 flex items-center gap-2">
                  <span className="text-[11px] font-bold uppercase tracking-[0.18em] text-primary">
                    {loc?.list_eyebrow || "01 / Agnikarya & Yajnas"}
                  </span>
                  <span className="h-px w-12 bg-primary/40" />
                </div>
                <PageHeading
                  title={
                    locale === "ta"
                      ? `${t("pooja.lead")} ${t("pooja.accent")}`.trim()
                      : "Personalized Homams & Temple Rituals"
                  }
                />
                <p className="mt-1 max-w-2xl text-sm text-on-surface-variant">
                  {locale === "ta"
                    ? t("pooja.copy")
                    : "Connect directly with experienced Vedic priests to perform homams and poojas for your family — choose an offline home visit or live online participation from anywhere in the world."}
                </p>
              </div>
            </div>
            <div className="mb-8">
              <CatalogFilterBar
                query={poojaQuery}
                onQuery={setPoojaQuery}
                placeholder="Search poojas"
                groups={poojaChips}
                groupId={poojaGroup}
                onGroup={setPoojaGroup}
              />
            </div>
            {visiblePoojas.length ? (
              <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                {visiblePoojas.map((pooja) => (
                  <PoojaCard key={pooja.id} pooja={pooja} whatsappNumber={whatsappNumber} />
                ))}
              </div>
            ) : (
              <p className="rounded-2xl bg-surface-low px-6 py-12 text-center text-sm text-on-surface-variant">
                No poojas match this filter. Try another category or clear the search.
              </p>
            )}
            <p className="mt-6 text-center text-xs text-outline">Includes Chandi Homam, Rudrabhishekam, Kala Bhairava & Bagalamukhi Yajna on enquiry.</p>
            {vendors.length ? (
              <div className="mt-16">
                <PoojaVendorsSection vendors={vendors} poojas={poojaItems} />
              </div>
            ) : null}
          </div>
        </section>
      ) : (
        <section ref={cardsRef} className="scroll-mt-36 px-4 pb-16 md:px-12">
          <div className="mx-auto max-w-7xl">
            <div className="mb-8">
              <div className="mb-1 flex items-center gap-2">
                <span className="text-[11px] font-bold uppercase tracking-[0.18em] text-primary">
                  {loc?.list2_eyebrow || "02 / Energised Spiritual Products"}
                </span>
                <span className="h-px w-12 bg-primary/40" />
              </div>
              <PageHeading
                title={
                  locale === "ta" ? `${t("store.lead")} ${t("store.accent")}`.trim() : "Vedic Remedies & Spiritual Products"
                }
              />
              <p className="mt-1 max-w-2xl text-sm text-on-surface-variant">
                {locale === "ta"
                  ? t("store.copy")
                  : "Pure, mantra-energised spiritual products crafted for daily sadhana and family well-being."}
              </p>
            </div>
            <div className="mb-8">
              <CatalogFilterBar
                query={productQuery}
                onQuery={setProductQuery}
                placeholder="Search products"
                groups={productKinds}
                groupId={productKind}
                onGroup={setProductKind}
                stocks={productStocks}
                stockId={productStock}
                onStock={setProductStock}
              />
            </div>
            {visibleProducts.length ? (
              <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                {visibleProducts.map((product) => (
                  <ProductCard key={product.id} product={product} whatsappNumber={whatsappNumber} />
                ))}
              </div>
            ) : (
              <p className="rounded-2xl bg-surface-low px-6 py-12 text-center text-sm text-on-surface-variant">
                No products match this filter. Try another type or clear the search.
              </p>
            )}
          </div>
        </section>
      )}

      <section id="consultation" className="px-4 pb-20 md:px-12">
        <div className="mx-auto flex max-w-5xl flex-col items-center rounded-2xl bg-surface-low/90 p-8 text-center shadow-2xl md:p-12">
          <span className="mb-2 text-[11px] font-bold uppercase tracking-[0.22em] text-primary">
            {loc?.cta_eyebrow || "Live Astrological Ephemeris Sync"}
          </span>
          <PageHeading title={loc?.cta_title || "Book a 1-on-1 Consultation"} />
          <p className="mt-2 max-w-2xl text-sm text-on-surface-variant">
            {loc?.cta_copy ||
              "Confidential sessions online through video consulting. Calendar dates that are already taken stay closed."}
          </p>
          <div className="mt-6">
            <BookConsultationButton>{loc?.cta_button || "Book Consultation"}</BookConsultationButton>
          </div>
        </div>
      </section>
    </div>
  );
}
