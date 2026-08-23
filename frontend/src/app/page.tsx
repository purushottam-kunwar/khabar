import Image from "next/image";
import Link from "next/link";
import { Card, CardContent } from "@/components/ui/card";
import { getArticles, getCategories, getFeaturedArticle, REVALIDATE_SECONDS } from "@/lib/api";
import { formatDate, formatDateTime } from "@/lib/format";
import { HOME_SECTIONS } from "@/lib/navigation";

export const revalidate = REVALIDATE_SECONDS;

export default async function Home() {
  const [featured, categories] = await Promise.all([getFeaturedArticle(), getCategories()]);

  if (!featured) {
    return (
      <div className="bg-white shadow-sm p-6 mb-8 text-center">
        <p className="font-mukta text-gray-600">हाल कुनै समाचार प्रकाशित छैन।</p>
      </div>
    );
  }

  const bySlug = new Map(categories.map(c => [c.slug, c]));

  // The hero story is excluded everywhere else, so nothing appears twice.
  const [rest, ...sectionFeeds] = await Promise.all([
    getArticles({ exclude: featured.slug, perPage: 8 }),
    ...HOME_SECTIONS.map(slug => getArticles({ category: slug, exclude: featured.slug, perPage: 3 })),
  ]);

  const sections = HOME_SECTIONS.flatMap((slug, index) => {
    const category = bySlug.get(slug);
    return category ? [{ category, items: sectionFeeds[index].items }] : [];
  });

  const moreStories = rest.items;

  return (
    <div>
      {/* Featured News */}
      <div className="mb-8">
        <Link href={featured.path} className="group block">
          <Card className="overflow-hidden border-none shadow-md hover:shadow-lg transition-shadow duration-300">
            <CardContent className="p-0">
              <div className="relative">
                <div className="absolute top-4 left-4 bg-orange-500 text-white px-3 py-1 text-xs font-medium rounded-sm z-10">
                  {featured.category?.title}
                </div>
                {featured.imageUrl && (
                  <Image
                    src={featured.imageUrl}
                    alt={featured.title}
                    width={1000}
                    height={500}
                    priority
                    sizes="(max-width: 1024px) 100vw, 1000px"
                    className="w-full h-auto object-cover"
                  />
                )}
                <div className="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black to-transparent p-6">
                  <h1 className="text-3xl md:text-4xl font-bold text-white mb-2 font-mukta">
                    {featured.title}
                  </h1>
                  <div className="flex items-center text-gray-300 text-sm">
                    <span>{formatDateTime(featured.publishedAt)}</span>
                    <span className="mx-2">&middot;</span>
                    <span>{featured.author}</span>
                  </div>
                </div>
              </div>
              <div className="p-6 bg-white">
                <p className="text-gray-700 font-mukta text-base">{featured.excerpt}</p>
              </div>
            </CardContent>
          </Card>
        </Link>
      </div>

      {/* News Sections */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        {sections.map(section => (
          <div key={section.category.slug} className="mb-8">
            <div className="flex items-center justify-between mb-4 border-b-2 border-red-600 pb-2">
              <h2 className="text-xl font-semibold font-mukta">{section.category.title}</h2>
              <Link
                href={`/category/${section.category.slug}`}
                className="text-sm text-gray-500 hover:text-red-600"
              >
                More &rarr;
              </Link>
            </div>
            <div className="space-y-4">
              {section.items.map((item, itemIndex) => (
                <Link key={item.slug} href={item.path} className="group block">
                  <Card className="overflow-hidden border-none shadow-sm hover:shadow-md transition-shadow duration-300">
                    <CardContent className="p-0">
                      <div className="relative">
                        {item.imageUrl && (
                          <Image
                            src={item.imageUrl}
                            alt={item.title}
                            width={400}
                            height={240}
                            sizes="(max-width: 768px) 100vw, (max-width: 1024px) 50vw, 25vw"
                            className="w-full h-48 object-cover"
                          />
                        )}
                        {itemIndex === 0 && (
                          <div className="absolute bottom-2 left-2 bg-gray-800 text-white px-2 py-0.5 text-xs">
                            {formatDate(item.publishedAt)}
                          </div>
                        )}
                      </div>
                      <div className="p-3">
                        <h3 className="text-base font-semibold font-mukta text-gray-800 group-hover:text-red-600 transition-colors duration-200">
                          {item.title}
                        </h3>
                        {itemIndex !== 0 && (
                          <p className="text-xs text-gray-500 mt-1">
                            {formatDate(item.publishedAt)}
                          </p>
                        )}
                      </div>
                    </CardContent>
                  </Card>
                </Link>
              ))}
            </div>
          </div>
        ))}
      </div>

      {/* More stories */}
      <div className="mb-12">
        <div className="flex justify-between items-center mb-4 border-b-2 border-red-600 pb-2">
          <h2 className="text-xl font-semibold font-mukta">More Stories</h2>
          <Link href="/category/latest" className="text-sm text-gray-500 hover:text-red-600">
            All news &rarr;
          </Link>
        </div>
        <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
          {moreStories.map(item => (
            <Link key={item.slug} href={item.path} className="group block">
              <Card className="overflow-hidden border-none shadow-sm hover:shadow-md transition-shadow duration-300 h-full">
                <CardContent className="p-0">
                  {item.imageUrl && (
                    <Image
                      src={item.imageUrl}
                      alt={item.title}
                      width={300}
                      height={200}
                      sizes="(max-width: 768px) 50vw, 25vw"
                      className="w-full h-24 object-cover"
                    />
                  )}
                  <div className="p-3">
                    <span className="text-[11px] uppercase tracking-wide text-red-600">
                      {item.category?.title}
                    </span>
                    <h3 className="text-sm font-semibold font-mukta text-gray-800 group-hover:text-red-600 transition-colors duration-200 line-clamp-2">
                      {item.title}
                    </h3>
                    <p className="text-xs text-gray-500 mt-1">{formatDate(item.publishedAt)}</p>
                  </div>
                </CardContent>
              </Card>
            </Link>
          ))}
        </div>
      </div>
    </div>
  );
}
