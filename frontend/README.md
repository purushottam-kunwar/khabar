# Khabar — frontend

The public site for [Khabar](../README.md), built with Next.js 14 (App Router), Tailwind CSS and
shadcn/ui components.

Since phase 5 the site reads everything from the Laravel content API and renders with **ISR**:
`next build` prerenders every published article and section, and each page is then rebuilt in the
background once it goes stale. Publishing does not need a rebuild — an article created after the
build is rendered on its first request and cached from then on.

Since phase 6 it does not wait for the staleness window either: Laravel calls
[`/api/revalidate`](src/app/api/revalidate/route.ts) the moment something is published, and the
affected pages are purged in about a second.

## Getting started

```bash
npm install
cp .env.example .env.local     # points at the Laravel API
npm run dev
```

Open [http://localhost:3000](http://localhost:3000). **The API must be running** — start the
backend with `php artisan serve` (or `npm run dev` from the repo root, which runs both).

| Variable | What it does |
| --- | --- |
| `API_URL` | Origin of the Laravel content API. Server-side only, so it never reaches the browser and can point at an internal host in production. Defaults to `http://localhost:8000`. |
| `SITE_URL` | This site's own public origin. The API returns every image URL absolute; this is what lets locally-served assets be folded back into paths and optimised from disk. |
| `REVALIDATION_SECRET` | Shared secret for the revalidation webhook; must match `REVALIDATION_SECRET` in `backend/.env`. **Unset means the endpoint refuses every request** rather than accepting any. |

## Scripts

| Script | What it does |
| --- | --- |
| `npm run dev` | Dev server with hot reload on port 3000 |
| `npm run build` | Production build — prerenders every page it can reach |
| `npm start` | Serves the build (run `build` first) |
| `npm run lint` | ESLint via `next lint` |
| `npm run typecheck` | `tsc --noEmit` |
| `npm run placeholders` | Regenerates the placeholder images in `public/images` |
| `npm run export:content` | Rebuilds the seed corpus for the Laravel seeder |

## Project layout

```
src/app/                     App Router pages
  page.tsx                   Home page
  category/[slug]/           Category listings
  single/[...slug]/          Article pages
  page/about-us/             Static content pages
  contact/
  api/revalidate/            Webhook Laravel calls when content changes
src/lib/api.ts               The content API client — the only module that talks to Laravel
src/lib/format.ts            UTC date formatting
src/lib/navigation.ts        Which sections appear in the nav and on the home page
src/lib/news.ts              Demo corpus — SEED DATA ONLY, not read by the site
src/lib/categories.ts        Demo sections — SEED DATA ONLY, not read by the site
src/components/              Header, Footer, SideMenu
src/components/ui/           shadcn/ui primitives
public/images/               Locally generated placeholder artwork
scripts/                     Placeholder generator + seed corpus exporter
```

## Reading from the API

[`src/lib/api.ts`](src/lib/api.ts) is the single seam between this site and Laravel. It is the only
place that knows the API speaks snake_case, so components stay in idiomatic camelCase and a rename
on either side has one file to update.

Every call is a server-side `fetch` with `next: { revalidate }`, which is what makes ISR work: the
fetch result and the page that used it share a cache entry and go stale together.

Three details worth knowing:

- **`?category=latest` returns the whole feed.** *Latest* is a view over every article rather than a
  bucket, and the API handles that by name — the frontend does not special-case it.
- **Related articles take two requests.** The API filters by a single section, so the rail asks for
  same-section stories first and tops up from the general feed when a section is thin.
- **`generateStaticParams` tolerates an unreachable API.** It returns an empty list and warns rather
  than failing the build; every page can still be rendered on request.

### Revalidation

`REVALIDATE_SECONDS` is only a fallback now. The webhook is the primary path, so the window is set
long enough not to rebuild every page every few minutes for nothing, and short enough to self-heal if
a call is ever lost — a frontend restart mid-publish, a network blip.

Purging is driven by **cache tags** rather than by listing paths. The `articles` tag is attached to
every listing fetch — home, section pages, related rails — because publishing one story changes all
of them, and one tag invalidates the lot. A single article also carries `article:{slug}`, so
correcting one story does not have to invalidate the whole site. Paths are purged alongside tags,
because a tag invalidates cached *data* while a prerendered route also holds a cached *render*.

The endpoint fails closed and only honours tags this app actually issues, so a caller cannot flood
the cache with arbitrary keys.

Article bodies are HTML from the newsroom's rich editor and are rendered with
`dangerouslySetInnerHTML`. That is authenticated staff content — the same trust boundary as the rest
of the CMS — and never anything submitted by a reader.

Dates are formatted by hand in UTC rather than with `toLocaleDateString`, so the prerendered HTML
matches what the browser renders and hydration stays clean across timezones.

## Content

All content is demo data — **sample articles written for this build, not real reporting, with
fictional people quoted.** It lives in the database and is edited in the Filament admin.

[`src/lib/news.ts`](src/lib/news.ts) and [`src/lib/categories.ts`](src/lib/categories.ts) are the
original corpus and remain **only as the seed source**. `npm run export:content` compiles them into
`backend/database/seeders/data/content.json`, so a fresh database can be loaded with the same
articles and, crucially, the same URLs — the slug is computed by the frontend's own `articleSlug()`,
which matches what the Laravel model stamps. Editing them changes what a fresh seed produces and
nothing the running site renders.

To add an article now, use the admin panel at `/admin`.

Article images are generated placeholders rather than photography — the original site's images were
hosted on a third-party mirror that no longer serves them. `npm run placeholders` regenerates them.
Images uploaded through the admin are served by Laravel from `/storage` and are allowed through
`images.remotePatterns` in [`next.config.mjs`](next.config.mjs).

## Images

`next/image` optimises on the fly, so every responsive image carries a `sizes` hint — without one the
optimiser has to assume full viewport width and ships a file far larger than the slot it lands in.

Uploaded filenames are ULIDs and never reused, so `minimumCacheTTL` is set to 30 days: a replaced
image arrives under a new name rather than mutating an old one.

Images uploaded through the admin are served by Laravel from `/storage` and allowed through
`images.remotePatterns` in [`next.config.mjs`](next.config.mjs). Imported demo assets live in this
app's own `public/` — the API returns them as absolute URLs, which
[`src/lib/api.ts`](src/lib/api.ts) folds back into paths so they are optimised from disk rather than
fetched over HTTP from ourselves.

## Deployment

ISR needs a Node runtime, so there is no static `out/` directory any more.

**Containers.** [`Dockerfile`](Dockerfile) builds with `output: "standalone"`, so the runtime image
ships a self-contained server and none of `node_modules`. See the deployment section in the
[root README](../README.md) for the full stack. The build prerenders pages, which means fetching the
API — `API_URL` and `SITE_URL` are therefore build arguments, not runtime environment, and changing
them means rebuilding.

**Netlify.** [`netlify.toml`](netlify.toml) builds with `npm run build` and lets
`@netlify/plugin-nextjs` serve and revalidate the result. Set `API_URL` for the deploy context; the
build fetches from it, and so does every background revalidation.
