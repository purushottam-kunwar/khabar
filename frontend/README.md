# Khabar — frontend

The public site for [Khabar](../README.md), built with Next.js 14 (App Router), Tailwind CSS and
shadcn/ui components.

Currently fully static: `next build` pre-renders every page and emits a plain HTML/CSS/JS bundle
into `out/`, with no external runtime dependency. Phase 5 switches this to ISR against the Laravel
API — see the roadmap in the [root README](../README.md).

## Getting started

```bash
npm install
npm run dev
```

Open [http://localhost:3000](http://localhost:3000).

## Scripts

| Script | What it does |
| --- | --- |
| `npm run dev` | Dev server with hot reload on port 3000 |
| `npm run build` | Static export into `out/` |
| `npm start` | Serves the built `out/` directory on port 3000 (run `build` first) |
| `npm run lint` | ESLint via `next lint` |
| `npm run typecheck` | `tsc --noEmit` |
| `npm run placeholders` | Regenerates the placeholder images in `public/images` |

## Project layout

```
src/app/                     App Router pages
  page.tsx                   Home page
  category/[slug]/           Category listings
  single/[...slug]/          Article pages
  page/about-us/             Static content pages
  contact/
src/lib/news.ts              Articles + article helpers (the content corpus)
src/lib/categories.ts        Section metadata (safe to import from client components)
src/components/              Header, Footer, SideMenu
src/components/ui/           shadcn/ui primitives
public/images/               Locally generated placeholder artwork
scripts/                     Placeholder image generator
```

## Content

All content is demo data — **sample articles written for this build, not real reporting, with
fictional people quoted.** It lives in two modules:

- [`src/lib/categories.ts`](src/lib/categories.ts) — the sections, their labels and descriptions.
  Deliberately free of article data so client components (the header nav) can import a label
  without pulling the whole corpus into the browser bundle.
- [`src/lib/news.ts`](src/lib/news.ts) — the articles, plus every derived helper.

Everything else is computed from those two files. To add an article, append one entry to
`articles`:

```ts
{
  title: "…",
  excerpt: "…",
  body: ["paragraph one", "paragraph two"],
  category: "national",
  author: "समाचार डेस्क",
  publishedAt: "2026-08-21T10:30:00Z",
  image: "/images/national-6.svg",
}
```

That is enough. Its URL slug (`/single/2026/08/21/1787308200`) is derived from `publishedAt`, and
it will appear on the home page, in its category listing, in related rails, and in
`generateStaticParams` — so the static export emits it and nothing 404s. This matters because with
`output: "export"` a route missing from `generateStaticParams` is never built.

Dates are formatted by hand in UTC rather than with `toLocaleDateString`, so the prerendered HTML
matches what the browser renders and hydration stays clean across timezones.

Article images are generated placeholders rather than photography — the original site's images
were hosted on a third-party mirror that no longer serves them. `npm run placeholders` regenerates
them; each section has six colour variants, so there is headroom for new articles.

## Deployment

`netlify.toml` builds with `npm run build` and publishes `out/`. Any static host works while the
site is a static export; ISR will require a Node runtime.
