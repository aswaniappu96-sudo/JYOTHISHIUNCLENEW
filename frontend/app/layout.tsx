import { Suspense } from "react";
import { Cinzel, Plus_Jakarta_Sans } from "next/font/google";
import type { Metadata } from "next";
import { BRAND_NAME } from "@/lib/brand";
import { Footer } from "@/components/layout/Footer";
import { Header } from "@/components/layout/Header";
import { PageLoading } from "@/components/layout/PageLoading";
import { MandalaTrail } from "@/components/layout/MandalaTrail";
import { UniverseBackground } from "@/components/layout/UniverseBackground";
import { RashiChakraBackdrop } from "@/components/home/RashiChakraWatermark";
import { WhatsAppButton } from "@/components/layout/WhatsAppButton";
import { PrefsDock } from "@/components/layout/SitePrefs";
import { Providers } from "@/components/providers";
import { JsonLd } from "@/components/seo/JsonLd";
import { getServices, getSettings, settleApi } from "@/lib/api/wordpress";
import { mediaUrl } from "@/lib/api/client";
import { HEADER_PAD } from "@/lib/layout";
import "./globals.css";

const jakarta = Plus_Jakarta_Sans({
  subsets: ["latin"],
  variable: "--font-jakarta",
  display: "swap",
});

const brandFont = Cinzel({
  subsets: ["latin"],
  weight: ["600", "700"],
  variable: "--font-brand",
  display: "swap",
});

const INDIC_FONTS =
  "https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;600;700&family=Noto+Sans+Kannada:wght@400;600;700&family=Noto+Sans+Malayalam:wght@400;600;700&family=Noto+Sans+Tamil:wght@400;600;700&family=Noto+Sans+Telugu:wght@400;600;700&family=Noto+Serif+Devanagari:wght@500;600&display=swap";

export const metadata: Metadata = {
  title: {
    default: BRAND_NAME,
    template: `%s · ${BRAND_NAME}`,
  },
  description: "Pooja, astrology consultation, and spiritual guidance worldwide.",
  metadataBase: new URL(process.env.NEXT_PUBLIC_SITE_URL || "https://maharshiom.com"),
  openGraph: {
    title: BRAND_NAME,
    description: "Pooja, astrology consultation, and spiritual guidance worldwide.",
    type: "website",
  },
  alternates: { canonical: "/" },
};

export default async function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  let settings = null;
  let services: Awaited<ReturnType<typeof getServices>> = [];
  try {
    [settings, services] = await Promise.all([
      getSettings(),
      settleApi(getServices(), []),
    ]);
  } catch {
    settings = null;
    services = [];
  }

  return (
    <html lang="en" suppressHydrationWarning>
      <head>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossOrigin="anonymous" />
        <link href={INDIC_FONTS} rel="stylesheet" />
        <script
          dangerouslySetInnerHTML={{
            __html: `try{var t=localStorage.getItem("ju_theme");if(t==="dark")document.documentElement.classList.add("dark");var l=localStorage.getItem("ju_lang");if(l){document.documentElement.lang=l;document.documentElement.dataset.lang=l;}}catch(e){}`,
          }}
        />
      </head>
      <body className={`${jakarta.variable} ${brandFont.variable} antialiased`} suppressHydrationWarning>
        <UniverseBackground />
        <RashiChakraBackdrop />
        <MandalaTrail />
        {settings ? <JsonLd settings={settings} /> : null}
        <Providers initialStrings={settings?.i18n || {}}>
          <div className="relative z-10">
            <Suspense fallback={<header className="fixed top-0 z-50 h-[104px] w-full bg-surface-lowest/95 md:h-[120px]" />}>
              <Header
                logoUrl={mediaUrl(settings?.logo?.full || settings?.logo?.url || settings?.logo_url) || undefined}
                services={services}
                instagram={settings?.social_instagram}
                facebook={settings?.social_facebook}
                youtube={settings?.social_youtube}
              />
            </Suspense>
            <main className={`ju-main ${HEADER_PAD}`}>
              <Suspense fallback={<PageLoading message="Opening page…" />}>{children}</Suspense>
            </main>
            <Footer
              text={settings?.footer_text}
              address={settings?.address}
              phone={settings?.phone_number}
              instagram={settings?.social_instagram}
              facebook={settings?.social_facebook}
              youtube={settings?.social_youtube}
              logoUrl={mediaUrl(settings?.logo?.full || settings?.logo?.url || settings?.logo_url) || undefined}
            />
          </div>
          <PrefsDock />
          {settings ? (
            <WhatsAppButton
              number={settings.whatsapp_number}
              message={`Hello, I would like to know more about ${BRAND_NAME} services.`}
            />
          ) : null}
        </Providers>
      </body>
    </html>
  );
}
