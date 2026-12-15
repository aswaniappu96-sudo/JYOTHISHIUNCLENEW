"use client";

import Link from "next/link";
import { useEffect, useRef, useState } from "react";
import { CmsHtml } from "@/components/brand/CmsHtml";
import { CategoryDesk } from "@/components/home/CategoryDesk";
import { EnquiryForm } from "@/components/home/EnquiryForm";
import { PageHeading, SectionEyebrow } from "@/components/home/SectionHeading";
import { BookConsultationButton } from "@/components/portal/BookConsultationButton";
import { useLocalizedPage } from "@/lib/localized";
import { imageSrc } from "@/lib/media";
import { POOJAS_PATH, PRODUCTS_PATH } from "@/lib/siteRoutes";
import type { FaqItem, Pooja, Product, SiteSettings, TravelDestination, WPPage } from "@/types/wordpress";

const BOOKINGS = [
  { href: POOJAS_PATH, label: "Book Homam" },
  { href: PRODUCTS_PATH, label: "Book Product" },
  { href: "/religious-travel", label: "Book Yatra" },
];

function BookingMenu() {
  const [open, setOpen] = useState(false);
  const ref = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (!open) return;
    const close = (event: MouseEvent) => {
      if (!ref.current?.contains(event.target as Node)) setOpen(false);
    };
    document.addEventListener("mousedown", close);
    return () => document.removeEventListener("mousedown", close);
  }, [open]);

  return (
    <div ref={ref} className="relative">
      <button
        type="button"
        aria-expanded={open}
        aria-haspopup="menu"
        onClick={() => setOpen((value) => !value)}
        className="inline-flex items-center justify-center gap-1.5 rounded-xl border border-primary/30 bg-transparent px-4 py-2.5 text-sm font-medium text-primary transition hover:bg-surface-highest"
      >
        Book Homam
        <span aria-hidden className={`text-[10px] leading-none transition ${open ? "rotate-180" : ""}`}>
          ▾
        </span>
      </button>
      {open ? (
        <div role="menu" className="absolute right-0 z-30 mt-2 min-w-[190px] overflow-hidden rounded-xl border border-[#EAD9B0] bg-white py-1 shadow-lg">
          {BOOKINGS.map((item) => (
            <Link
              key={item.href}
              href={item.href}
              role="menuitem"
              onClick={() => setOpen(false)}
              className="block px-4 py-2.5 text-sm font-medium text-[#6b4a12] transition hover:bg-[#FFF8EC]"
            >
              {item.label}
            </Link>
          ))}
        </div>
      ) : null}
    </div>
  );
}

function scrollToEnquiry() {
  document.getElementById("enquiry")?.scrollIntoView({ behavior: "smooth", block: "start" });
}

const HAVAN =
  "https://lh3.googleusercontent.com/aida-public/AB6AXuD6vwXvFwWTl9DdS3WxNvBSUNcIq6C6i6dhEa_1z0cFOCVTTLJG1Xdie6yvU5L2WxrCDLl0CCy6RsPz3eNnxp5jbzC2M2agr3IVSKjmfCcN3o-yWaQrD65hSaAkUZUON_PcaLxxGl_hWePN8PLOmD2ctMU-ZeXKZJzc_bab6ctXeOWugx9VrzHBJbJG6KbKc20RtYJyDJuLYP7RAcbbpm7-cwgWgAAQFqHLC4LQha31E-Bl1oKszKBCnw";
const GEMS =
  "https://lh3.googleusercontent.com/aida-public/AB6AXuCTNKzLRhP5KfIj6fMRqRhJCzGScaKS-1cFPV5SAaMPa5Oui0x_YF1w4RumRrxRcZ_evk9eytAAiywKQ07Q-l8Le1zRb8pZ05lrgyugt-fPzPQEy86r8Ohy5VcU13RyzKLAlgk_JOZ-xwkV14Tf3ssN55DQtBfv26HYxu3b2Dhb_moNv7PPqEdtS3b7VZlCrPsatE_ShT-xlfy8MzI4znfPJ3W2vAqDnEbmQZfSNYy85WppaLD9V4-YqA";

export function ContactView({
  settings,
  page,
  poojas = [],
  products = [],
  travel = [],
  faqs = [],
}: {
  settings: SiteSettings;
  page: WPPage | null;
  poojas?: Pooja[];
  products?: Product[];
  travel?: TravelDestination[];
  faqs?: FaqItem[];
}) {
  const loc = useLocalizedPage(page);
  const visual1 = imageSrc(loc?.featured_image, HAVAN);
  const visual2 = imageSrc(loc?.image_1 || loc?.image_2, GEMS);
  const cmsHtml = loc?.content && !/sample copy/i.test(loc.content) ? loc.content : undefined;
  const customTitle = loc?.title && !/^contact( us)?$/i.test(loc.title) ? loc.title : null;

  return (
    <div>
      <section className="relative px-4 py-10 md:px-12">
        <div className="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden>
          <div className="absolute -top-40 left-1/4 h-96 w-96 rounded-full bg-primary/10 blur-[130px]" />
        </div>
        <div className="mx-auto mb-12 flex max-w-7xl flex-col items-start justify-between gap-6 md:flex-row md:items-end">
          <div className="space-y-3">
            <SectionEyebrow>{loc?.eyebrow || "Sacred Portals & Ritual Access"}</SectionEyebrow>
            <PageHeading as="h1" tone="ink" title={customTitle || "Sacred Forms & Booking Portals"} />
            <p className="max-w-2xl text-base text-on-surface-variant">
              {loc?.hero_copy ||
                "High-fidelity sanctuary interfaces, authenticated seeker flows, auspicious Muhurtha calendars, and consecrated order mechanisms configured for celestial accuracy."}
            </p>
            {settings.address ? (
              <p className="text-sm text-on-surface-variant">
                {settings.address}
                {settings.phone_number ? ` · ${settings.phone_number}` : ""}
              </p>
            ) : null}
          </div>
          <div className="flex flex-wrap items-center gap-3 rounded-2xl bg-surface-low/90 p-2 shadow-xl backdrop-blur-xl">
            <BookConsultationButton className="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-medium text-[#FFF8EC]">
              {loc?.cta_button || "Consultation Portal"}
            </BookConsultationButton>
            <BookingMenu />
            <button
              type="button"
              onClick={scrollToEnquiry}
              className="inline-flex items-center rounded-xl bg-surface-high px-4 py-2.5 text-sm font-medium text-primary"
            >
              {loc?.cta_button_2 || "Open Enquiry"}
            </button>
          </div>
        </div>
        {cmsHtml ? <CmsHtml className="prose-ju mx-auto mb-8 max-w-3xl" html={cmsHtml} /> : null}
      </section>

      <EnquiryForm
        whatsappNumber={settings.whatsapp_number}
        faqs={faqs}
        variant="contact"
        address={settings.address}
        email={settings.contact_email}
        phone={settings.phone_number}
        hoursDays={settings.consultation_days}
        hoursStart={settings.consultation_start_time}
        hoursEnd={settings.consultation_end_time}
      />

      <section className="mx-auto max-w-7xl px-4 pt-4 pb-16 md:px-12">
        <div className="mb-8 flex flex-col justify-between gap-4 border-t border-surface-highest/30 pt-12 md:flex-row md:items-end">
          <div>
            <span className="text-[11px] font-bold uppercase tracking-[0.22em] text-primary">
              {loc?.photos_eyebrow || "Sanctified Environment"}
            </span>
            <PageHeading title={loc?.photos_lead || "Where Every Form Transmutes into Ahuti"} />
          </div>
          <p className="max-w-md text-sm text-on-surface-variant">
            {loc?.photos_copy ||
              "Every form submission is received directly by authorized priests at our consecrated sanctum centers across Varanasi, Ujjain, and Rameswaram."}
          </p>
        </div>
        <div className="grid grid-cols-1 gap-8 md:grid-cols-2">
          <div className="group relative flex min-h-[320px] flex-col justify-end overflow-hidden rounded-2xl p-6 shadow-2xl">
            <img alt={loc?.photo1_title || "Vedic fire ritual"} className="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105" src={visual1} />
            <div className="absolute inset-0 bg-linear-to-t from-surface-lowest via-surface-lowest/60 to-transparent" />
            <div className="relative z-10 space-y-2">
              <span className="rounded-full bg-primary-container/30 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.18em] text-primary backdrop-blur-md">
                {loc?.photo1_badge || "Agni Pratishtapana"}
              </span>
              <h3 className="font-serif text-[22px] text-primary">{loc?.photo1_title || "Pure Vedic Sankalpa Rituals"}</h3>
              <p className="text-sm text-on-surface-variant">
                {loc?.photo1_copy || "Chanted with authentic swaras from the Rig and Yajur Vedas under the guidance of Acharyas."}
              </p>
            </div>
          </div>
          <div className="group relative flex min-h-[320px] flex-col justify-end overflow-hidden rounded-2xl p-6 shadow-2xl">
            <img alt={loc?.image_1_title || "Planetary gemstones"} className="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105" src={visual2} />
            <div className="absolute inset-0 bg-linear-to-t from-surface-lowest via-surface-lowest/60 to-transparent" />
            <div className="relative z-10 space-y-2">
              <span className="rounded-full bg-secondary/30 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.18em] text-secondary backdrop-blur-md">
                {loc?.photo2_badge || "Jyotish Ratna Sanctity"}
              </span>
              <h3 className="font-serif text-[22px] text-secondary">{loc?.image_1_title || "Planetary Gemstones & Malas"}</h3>
              <p className="text-sm text-on-surface-variant">
                {loc?.image_1_copy ||
                  "Certified natural stones attuned according to planetary transits and natal Horoscope Dasha periods."}
              </p>
            </div>
          </div>
        </div>
      </section>

      <CategoryDesk poojas={poojas} products={products} travel={travel} />
    </div>
  );
}
