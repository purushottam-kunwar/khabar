// Exports the demo content in src/lib/ as JSON for the Laravel seeder to import.
//
// The slug is computed here with the frontend's own articleSlug(), so articles
// keep the exact URLs they already have once they move into the database.

import { execFileSync } from "node:child_process";
import { mkdirSync, writeFileSync, rmSync } from "node:fs";
import { createRequire } from "node:module";
import { resolve } from "node:path";

const TMP = "/tmp/khabar-content-export";
const OUT = resolve("../backend/database/seeders/data/content.json");

rmSync(TMP, { recursive: true, force: true });
// CommonJS output, because tsc does not rewrite extensionless relative imports
// and Node's ESM loader rejects them.
execFileSync("npx", [
  "tsc", "src/lib/news.ts", "src/lib/categories.ts",
  "--outDir", TMP, "--module", "commonjs", "--target", "es2020",
  "--moduleResolution", "node",
], { stdio: "inherit" });

const news = createRequire(import.meta.url)(`${TMP}/news.js`);

const categories = news.categories.map((c, i) => ({
  slug: c.slug,
  title: c.title,
  nepali_title: c.nepaliTitle,
  description: c.description,
  is_virtual: c.slug === news.LATEST_SLUG,
  sort_order: i * 10,
}));

const articles = news.allArticles.map(a => ({
  slug: news.articleSlug(a),
  category_slug: a.category,
  title: a.title,
  excerpt: a.excerpt,
  // string[] paragraphs -> the rich HTML the CMS editor will produce
  body: a.body.map(p => `<p>${p}</p>`).join("\n"),
  author: a.author,
  image_path: a.image,
  is_featured: Boolean(a.featured),
  published_at: new Date(a.publishedAt).toISOString().replace("T", " ").slice(0, 19),
}));

mkdirSync(resolve(OUT, ".."), { recursive: true });
writeFileSync(OUT, JSON.stringify({ categories, articles }, null, 2) + "\n");
rmSync(TMP, { recursive: true, force: true });

console.log(`exported ${categories.length} categories, ${articles.length} articles -> ${OUT}`);
