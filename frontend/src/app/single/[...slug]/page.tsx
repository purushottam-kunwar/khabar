import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import { Card, CardContent } from "@/components/ui/card";
import { getAllArticleSlugs, getArticle, getRelatedArticles, REVALIDATE_SECONDS } from "@/lib/api";
import { formatDate, formatDateTime } from "@/lib/format";

export const revalidate = REVALIDATE_SECONDS;

/**
 * Prerender everything published at build time.
 *
 * Under the old static export a missing slug meant a dead link, so this list
 * had to be exhaustive. With ISR it is only a warm-up: an article published
 * afterwards is rendered on first request and cached from then on.
 */
export async function generateStaticParams() {
  try {
    const slugs = await getAllArticleSlugs();
    return slugs.map(slug => ({ slug: slug.split("/") }));
  } catch {
    console.warn("[build] could not reach the API for article params");
    return [];
  }
}

export async function generateMetadata({ params }: any) {
  const article = await getArticle((params.slug ?? []).join("/"));
  if (!article) return { title: "Article Not Found" };

  return {
    title: `${article.title} - Khabar`,
    description: article.excerpt,
  };
}

export default async function ArticlePage({ params }: any) {
  const article = await getArticle((params.slug ?? []).join("/"));
  if (!article) notFound();

  const related = await getRelatedArticles(article, 4);
  const categoryHref = article.category ? `/category/${article.category.slug}` : "/category/latest";

  return (
    <div className="flex flex-col lg:flex-row gap-8">
      <div className="flex-1 min-w-0">
        <article className="bg-white shadow-sm p-6 mb-8">
          <div className="mb-2">
            <Link
              href={categoryHref}
              className="inline-block px-3 py-1 bg-orange-500 hover:bg-orange-600 text-white text-xs font-medium rounded-sm transition-colors"
            >
              {article.category?.title}
            </Link>
          </div>

          <h1 className="font-mukta font-bold text-3xl md:text-4xl text-gray-800 mb-4">
            {article.title}
          </h1>

          <div className="flex flex-wrap items-center text-gray-500 text-sm mb-6 gap-x-2">
            <span>{formatDateTime(article.publishedAt)}</span>
            <span>&middot;</span>
            <span>{article.author}</span>
          </div>

          {article.imageUrl && (
            <Image
              src={article.imageUrl}
              alt={article.title}
              width={1000}
              height={600}
              priority
              sizes="(max-width: 1024px) 100vw, 720px"
              className="w-full object-cover mb-6"
            />
          )}

          <p className="font-mukta text-gray-800 text-lg font-medium mb-6 border-l-4 border-red-600 pl-4">
            {article.excerpt}
          </p>

          {/*
            The body is HTML from the newsroom's own rich editor, written by
            authenticated staff — the same trust boundary as the rest of the CMS.
            It is not user-submitted content and is never accepted from a reader.
          */}
          <div
            className="font-mukta text-gray-700 space-y-4 text-lg [&>p]:leading-relaxed"
            dangerouslySetInnerHTML={{ __html: article.body ?? "" }}
          />

          <div className="mt-8 border-t pt-6 flex items-center justify-between flex-wrap gap-3">
            <span className="text-sm text-gray-500 font-mukta">
              प्रकाशित: {formatDate(article.publishedAt)}
            </span>
            <Link href={categoryHref} className="text-sm text-red-600 hover:underline font-mukta">
              {article.category?.title} का थप समाचार &rarr;
            </Link>
          </div>
        </article>
      </div>

      <aside className="lg:w-80 lg:flex-shrink-0">
        <div className="bg-white shadow-sm p-4 mb-6">
          <h2 className="font-mukta font-semibold text-lg mb-4 border-b pb-2">Related Articles</h2>
          <div className="space-y-4">
            {related.map(item => (
              <Link key={item.slug} href={item.path} className="group block">
                <div className="flex gap-3 items-start">
                  {item.imageUrl && (
                    <Image
                      src={item.imageUrl}
                      alt={item.title}
                      width={80}
                      height={80}
                      sizes="80px"
                      className="w-20 h-20 object-cover flex-shrink-0"
                    />
                  )}
                  <div className="min-w-0">
                    <span className="text-xs text-gray-500">{item.category?.title}</span>
                    <h3 className="font-mukta font-medium text-gray-800 group-hover:text-red-600 transition-colors duration-200">
                      {item.title}
                    </h3>
                    <span className="text-xs text-gray-400">{formatDate(item.publishedAt)}</span>
                  </div>
                </div>
              </Link>
            ))}
          </div>
        </div>
      </aside>
    </div>
  );
}
