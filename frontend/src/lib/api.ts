// ---------------------------------------------------------------------------
// The content API client.
//
// Everything the site renders comes from Laravel over `/api/v1`. The API speaks
// snake_case; this module is the one place that knows it, so components stay in
// idiomatic camelCase and a rename on either side has a single seam to update.
//
// Every call is a server-side fetch with an ISR window, so a page is served from
// the cache until it goes stale and is then rebuilt in the background. Phase 6
// adds on-demand revalidation on publish.
// ---------------------------------------------------------------------------

const API_URL = process.env.API_URL ?? "http://localhost:8000";

/**
 * This site's own public origin.
 *
 * The API returns every `image_url` absolute, so that a consumer which is not
 * this app can still resolve it. For the assets this app itself serves that
 * would mean fetching our own origin over HTTP just to optimise a file already
 * on disk, so those get folded back to a path on the way in.
 */
const SITE_URL = process.env.SITE_URL ?? "http://localhost:3000";

/**
 * Fallback staleness window, in seconds.
 *
 * Since phase 6 this is only a safety net: Laravel calls /api/revalidate the
 * moment anything is published, so content does not wait for a window to
 * expire. The window matters when that call is lost — a frontend restart mid
 * publish, a network blip — so it is short enough to self-heal and long enough
 * not to rebuild every page every minute for nothing.
 */
export const REVALIDATE_SECONDS = 300;

/**
 * Cache tags, so the webhook can purge exactly what changed.
 *
 * `articles` covers every listing — the home page, section pages, related rails
 * — because publishing one story changes all of them. A single article also
 * gets its own tag so editing it does not have to invalidate the entire site.
 */
export const CACHE_TAGS = {
  articles: "articles",
  categories: "categories",
  article: (slug: string) => `article:${slug}`,
};

export type Category = {
  slug: string;
  title: string;
  nepaliTitle: string | null;
  description: string | null;
  /** "Latest" is a view over every article rather than a bucket. */
  isVirtual: boolean;
  sortOrder: number;
  articlesCount: number | null;
};

export type ArticleSummary = {
  slug: string;
  /** Path on this site, e.g. `/single/2026/08/20/1787228160`. */
  path: string;
  title: string;
  excerpt: string | null;
  author: string | null;
  imageUrl: string | null;
  isFeatured: boolean;
  publishedAt: string | null;
  category: Category | null;
};

export type Article = ArticleSummary & {
  /** HTML, as produced by the newsroom's rich editor. */
  body: string | null;
};

type Paginated<T> = {
  items: T[];
  total: number;
  lastPage: number;
};

// --- wire format -----------------------------------------------------------

type WireCategory = {
  slug: string;
  title: string;
  nepali_title: string | null;
  description: string | null;
  is_virtual: boolean;
  sort_order: number;
  articles_count?: number;
};

type WireArticle = {
  slug: string | null;
  path: string | null;
  title: string;
  excerpt: string | null;
  body?: string | null;
  author: string | null;
  image_url: string | null;
  is_featured: boolean;
  published_at: string | null;
  category?: WireCategory;
};

function toCategory(wire: WireCategory): Category {
  return {
    slug: wire.slug,
    title: wire.title,
    nepaliTitle: wire.nepali_title,
    description: wire.description,
    isVirtual: wire.is_virtual,
    sortOrder: wire.sort_order,
    articlesCount: wire.articles_count ?? null,
  };
}

/** Fold this site's own absolute URLs back into paths; leave everything else. */
function toLocalPath(url: string | null): string | null {
  if (!url) return null;

  const base = SITE_URL.replace(/\/$/, "");

  return url.startsWith(`${base}/`) ? url.slice(base.length) : url;
}

function toArticle(wire: WireArticle): Article {
  return {
    slug: wire.slug ?? "",
    path: wire.path ?? "",
    title: wire.title,
    excerpt: wire.excerpt,
    author: wire.author,
    imageUrl: toLocalPath(wire.image_url),
    isFeatured: wire.is_featured,
    publishedAt: wire.published_at,
    category: wire.category ? toCategory(wire.category) : null,
    body: wire.body ?? null,
  };
}

// --- transport -------------------------------------------------------------

class NotFoundError extends Error {}

/** The API could not be reached at all, as opposed to answering with an error. */
class ApiUnavailableError extends Error {}

/**
 * Let a production build finish without the API.
 *
 * An image is usually built somewhere the API is not reachable, and failing the
 * build there would be wrong — every page can still render on request. This
 * only ever swallows a connection failure, never a bad response, and only when
 * explicitly allowed, so a CI build against a live API still fails loudly if
 * that API is down.
 */
function toleratedDuringBuild<T>(error: unknown, fallback: T): T {
  if (error instanceof ApiUnavailableError && process.env.ALLOW_BUILD_WITHOUT_API === "1") {
    console.warn(`[build] API unreachable, falling back to empty content: ${error.message}`);
    return fallback;
  }

  throw error;
}

async function get<T>(
  path: string,
  query: Record<string, string | number | undefined> = {},
  tags: string[] = [],
): Promise<T> {
  const url = new URL(`/api/v1/${path}`, API_URL);

  for (const [key, value] of Object.entries(query)) {
    if (value !== undefined) url.searchParams.set(key, String(value));
  }

  let response: Response;

  try {
    response = await fetch(url, {
      headers: { Accept: "application/json" },
      next: { revalidate: REVALIDATE_SECONDS, tags },
    });
  } catch (error) {
    throw new ApiUnavailableError(`GET ${url.pathname}: ${(error as Error).message}`);
  }

  if (response.status === 404) {
    throw new NotFoundError(`No content at ${url.pathname}`);
  }

  if (!response.ok) {
    throw new Error(`GET ${url.pathname} failed: ${response.status} ${response.statusText}`);
  }

  return response.json() as Promise<T>;
}

/** Resolves to null on a 404, but still throws if the API is broken or unreachable. */
async function getOrNull<T>(path: string, tags: string[] = []): Promise<T | null> {
  try {
    return await get<T>(path, {}, tags);
  } catch (error) {
    if (error instanceof NotFoundError) return null;
    throw error;
  }
}

// --- categories ------------------------------------------------------------

export async function getCategories(): Promise<Category[]> {
  try {
    const body = await get<{ data: WireCategory[] }>("categories", {}, [CACHE_TAGS.categories]);
    return body.data.map(toCategory);
  } catch (error) {
    return toleratedDuringBuild(error, []);
  }
}

export async function getCategory(slug: string): Promise<Category | null> {
  try {
    const body = await getOrNull<{ data: WireCategory }>(`categories/${slug}`, [CACHE_TAGS.categories]);
    return body ? toCategory(body.data) : null;
  } catch (error) {
    return toleratedDuringBuild(error, null);
  }
}

// --- articles --------------------------------------------------------------

export type ArticleQuery = {
  /** Section slug. "latest" is accepted and means the whole feed. */
  category?: string;
  featured?: boolean;
  /** Drop one article from the results, by slug. */
  exclude?: string;
  perPage?: number;
  page?: number;
};

const NO_ARTICLES: Paginated<ArticleSummary> = { items: [], total: 0, lastPage: 1 };

export async function getArticles(query: ArticleQuery = {}): Promise<Paginated<ArticleSummary>> {
  try {
    return await fetchArticles(query);
  } catch (error) {
    return toleratedDuringBuild(error, NO_ARTICLES);
  }
}

async function fetchArticles(query: ArticleQuery): Promise<Paginated<ArticleSummary>> {
  const body = await get<{ data: WireArticle[]; meta: { total: number; last_page: number } }>(
    "articles",
    {
      category: query.category,
      featured: query.featured === undefined ? undefined : query.featured ? 1 : 0,
      exclude: query.exclude,
      per_page: query.perPage,
      page: query.page,
    },
    [CACHE_TAGS.articles],
  );

  return {
    items: body.data.map(toArticle),
    total: body.meta.total,
    lastPage: body.meta.last_page,
  };
}

export async function getArticle(slug: string): Promise<Article | null> {
  try {
    return await fetchArticle(slug);
  } catch (error) {
    return toleratedDuringBuild(error, null);
  }
}

async function fetchArticle(slug: string): Promise<Article | null> {
  const body = await getOrNull<{ data: WireArticle }>(`articles/${slug}`, [
    CACHE_TAGS.articles,
    CACHE_TAGS.article(slug),
  ]);
  return body ? toArticle(body.data) : null;
}

/** The story that leads the home page — the newest featured one, else the newest. */
export async function getFeaturedArticle(): Promise<ArticleSummary | null> {
  const featured = await getArticles({ featured: true, perPage: 1 });
  if (featured.items.length > 0) return featured.items[0];

  const newest = await getArticles({ perPage: 1 });
  return newest.items[0] ?? null;
}

/**
 * Same section first, then the newest of anything else.
 *
 * Two requests rather than one, because the API filters by a single section and
 * the rail should still fill up when a section is thin.
 */
export async function getRelatedArticles(article: Article, limit = 4): Promise<ArticleSummary[]> {
  const sameSection = article.category
    ? (await getArticles({ category: article.category.slug, exclude: article.slug, perPage: limit })).items
    : [];

  if (sameSection.length >= limit) return sameSection.slice(0, limit);

  const seen = new Set([article.slug, ...sameSection.map(a => a.slug)]);
  const fallback = (await getArticles({ perPage: limit + seen.size })).items
    .filter(a => !seen.has(a.slug));

  return [...sameSection, ...fallback].slice(0, limit);
}

/**
 * Every published article slug, for `generateStaticParams`.
 *
 * Pages through the feed rather than asking for everything at once, because the
 * API caps `per_page` at 100.
 */
export async function getAllArticleSlugs(): Promise<string[]> {
  const slugs: string[] = [];
  let page = 1;
  let lastPage = 1;

  do {
    const { items, lastPage: last } = await getArticles({ perPage: 100, page });
    slugs.push(...items.map(a => a.slug));
    lastPage = last;
    page += 1;
  } while (page <= lastPage);

  return slugs;
}
