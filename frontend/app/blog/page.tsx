import type { Metadata } from "next";
import { ArticlesView } from "@/components/pages/ArticlesView";
import { getArticleCategories, getArticles, getPage, getSettings, settleApi } from "@/lib/api/wordpress";

export const dynamic = "force-dynamic";

export const metadata: Metadata = {
  title: "Articles",
  description: "Vedic wisdom, pooja notes, and consultation guidance from MaharshiOm.",
};

export default async function BlogPage() {
  const [articles, page, settings, categories] = await Promise.all([
    settleApi(getArticles(), []),
    settleApi(getPage("articles"), null),
    settleApi(getSettings(), null),
    settleApi(getArticleCategories(), []),
  ]);

  return (
    <ArticlesView
      articles={articles}
      categories={categories}
      page={page}
      whatsappNumber={settings?.whatsapp_number || ""}
    />
  );
}
