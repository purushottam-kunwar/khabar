import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import { Card, CardContent } from "@/components/ui/card";
import {
  allCategorySlugs,
  articleHref,
  formatDate,
  getArticlesByCategory,
  getCategory,
  getCategoryTitle,
} from "@/lib/news";

export function generateStaticParams() {
  return allCategorySlugs.map(slug => ({ slug }));
}

export function generateMetadata({ params }: any) {
  const category = getCategory(params.slug);
  if (!category) return { title: "Category Not Found" };
  return {
    title: `${category.title} - Khabar`,
    description: category.description,
  };
}

export default function CategoryPage({ params }: any) {
  const category = getCategory(params.slug);
  if (!category) notFound();

  const articles = getArticlesByCategory(category.slug);

  return (
    <>
      <div className="bg-white shadow-sm p-6 mb-8">
        <div className="flex flex-wrap items-baseline gap-3 mb-2">
          <h1 className="font-mukta font-bold text-3xl text-gray-800">{category.title}</h1>
          <span className="font-mukta text-lg text-red-600">{category.nepaliTitle}</span>
        </div>
        <p className="text-gray-600 font-mukta mb-2">{category.description}</p>
        <p className="text-sm text-gray-400">
          {articles.length} {articles.length === 1 ? "story" : "stories"}
        </p>
      </div>

      {articles.length === 0 ? (
        <div className="bg-white shadow-sm p-6 mb-8 text-center">
          <p className="font-mukta text-gray-600">
            यस श्रेणीमा हाल कुनै समाचार छैन।
          </p>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
          {articles.map(article => (
            <Link key={articleHref(article)} href={articleHref(article)} className="group block">
              <Card className="overflow-hidden border-none shadow-sm hover:shadow-md transition-shadow duration-300 h-full">
                <CardContent className="p-0 flex flex-col h-full">
                  <div className="relative">
                    <Image
                      src={article.image}
                      alt={article.title}
                      width={400}
                      height={250}
                      className="w-full h-48 object-cover"
                    />
                    <div className="absolute bottom-2 left-2 bg-gray-800 text-white px-2 py-0.5 text-xs">
                      {formatDate(article.publishedAt)}
                    </div>
                  </div>
                  <div className="p-4 flex-grow flex flex-col">
                    {category.slug === "latest" && (
                      <span className="text-[11px] uppercase tracking-wide text-red-600 mb-1">
                        {getCategoryTitle(article.category)}
                      </span>
                    )}
                    <h2 className="font-mukta font-semibold text-lg text-gray-800 group-hover:text-red-600 transition-colors duration-200">
                      {article.title}
                    </h2>
                    <p className="font-mukta text-sm text-gray-600 mt-2 line-clamp-3">
                      {article.excerpt}
                    </p>
                    <p className="text-xs text-gray-400 mt-auto pt-3">{article.author}</p>
                  </div>
                </CardContent>
              </Card>
            </Link>
          ))}
        </div>
      )}
    </>
  );
}
