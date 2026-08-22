import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import { Card, CardContent } from "@/components/ui/card";
import {
  allArticleSlugs,
  articleHref,
  formatDate,
  formatDateTime,
  getArticleBySlug,
  getCategoryTitle,
  getRelatedArticles,
} from "@/lib/news";

// Every article slug is pre-declared here. With `output: "export"` a route that
// is missing from this list is never emitted, so its links would 404.
export function generateStaticParams() {
  return allArticleSlugs.map(slug => ({ slug: slug.split("/") }));
}

export function generateMetadata({ params }: any) {
  const article = getArticleBySlug((params.slug ?? []).join("/"));
  if (!article) return { title: "Article Not Found" };
  return {
    title: `${article.title} - Khabar`,
    description: article.excerpt,
  };
}

export default function ArticlePage({ params }: any) {
  const article = getArticleBySlug((params.slug ?? []).join("/"));
  if (!article) notFound();

  const related = getRelatedArticles(article, 4);

  return (
    <div className="flex flex-col lg:flex-row gap-8">
      <div className="flex-1 min-w-0">
        <article className="bg-white shadow-sm p-6 mb-8">
          <div className="mb-2">
            <Link
              href={`/category/${article.category}`}
              className="inline-block px-3 py-1 bg-orange-500 hover:bg-orange-600 text-white text-xs font-medium rounded-sm transition-colors"
            >
              {getCategoryTitle(article.category)}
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

          <Image
            src={article.image}
            alt={article.title}
            width={1000}
            height={600}
            priority
            className="w-full object-cover mb-6"
          />

          <p className="font-mukta text-gray-800 text-lg font-medium mb-6 border-l-4 border-red-600 pl-4">
            {article.excerpt}
          </p>

          <div className="font-mukta text-gray-700 space-y-4 text-lg">
            {article.body.map((paragraph, index) => (
              <p key={index} className="leading-relaxed">
                {paragraph}
              </p>
            ))}
          </div>

          <div className="mt-8 border-t pt-6 flex items-center justify-between flex-wrap gap-3">
            <span className="text-sm text-gray-500 font-mukta">
              प्रकाशित: {formatDate(article.publishedAt)}
            </span>
            <Link
              href={`/category/${article.category}`}
              className="text-sm text-red-600 hover:underline font-mukta"
            >
              {getCategoryTitle(article.category)} का थप समाचार &rarr;
            </Link>
          </div>
        </article>
      </div>

      <aside className="lg:w-80 lg:flex-shrink-0">
        <div className="bg-white shadow-sm p-4 mb-6">
          <h2 className="font-mukta font-semibold text-lg mb-4 border-b pb-2">Related Articles</h2>
          <div className="space-y-4">
            {related.map(item => (
              <Link key={articleHref(item)} href={articleHref(item)} className="group block">
                <div className="flex gap-3 items-start">
                  <Image
                    src={item.image}
                    alt={item.title}
                    width={80}
                    height={80}
                    className="w-20 h-20 object-cover flex-shrink-0"
                  />
                  <div className="min-w-0">
                    <span className="text-xs text-gray-500">{getCategoryTitle(item.category)}</span>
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
