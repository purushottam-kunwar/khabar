# Khabar

A demo news portal built as a decoupled publishing stack: a **Next.js** reading experience on the
front, a **Laravel + Filament** newsroom on the back.

> Khabar (खबर, "news") is not a real outlet. Every article, byline and quotation on the site is
> sample content written to exercise the software.

| | Stack | Role |
|---|---|---|
| [`frontend/`](frontend/) | Next.js 14 (App Router), Tailwind, shadcn/ui | Public site |
| [`backend/`](backend/) | Laravel 13.26 + Filament 5.7, MySQL 9 | Admin panel + content API |

Content is authored in Filament, exposed over a read-only JSON API, and rendered by Next.js with
ISR — pages are prerendered at build time and rebuilt in the background as they go stale. Publishing
an article calls a revalidation webhook, so it goes live in seconds without a full rebuild.

## Requirements

- Node.js 20+ and npm
- PHP 8.3+ (developed against 8.4 via Laravel Herd)
- Composer 2
- Docker (for the local MySQL service)

## Getting started

```bash
docker compose up -d    # MySQL 9 on 127.0.0.1:3307
npm run install:all     # frontend npm deps + backend composer deps
cp backend/.env.example backend/.env
cp frontend/.env.example frontend/.env.local
cd backend && php artisan key:generate && cd ..
npm run seed            # exports demo content and loads it into MySQL
cd backend && php artisan storage:link && cd ..   # serves uploaded images
npm run dev             # runs both apps together
```

- Frontend: http://localhost:3000
- Backend / API: http://localhost:8000
- Filament admin: http://localhost:8000/admin

## Scripts

| Script | What it does |
| --- | --- |
| `npm run dev` | Frontend, backend and queue worker side by side, colour-tagged |
| `npm run dev:frontend` / `dev:backend` / `dev:queue` | One process at a time |
| `npm run build` | Production build of the frontend |
| `npm run lint` / `npm run typecheck` | Frontend checks |
| `npm run test:backend` | `php artisan test` |
| `npm run seed` | Re-export demo content and reload the database |

The frontend reads the API at build time and on every revalidation, so **the backend must be running
before `npm run build`** in `frontend/`. A build with the API down still succeeds — pages just fall
back to rendering on request instead of being prerendered.

## Content model

| Table | Notes |
| --- | --- |
| `categories` | Sections. `is_virtual` marks *Latest*, a view over every article rather than a bucket articles are filed into — `Category::assignable()` excludes it. |
| `articles` | `status` (draft / scheduled / published) + `published_at` decide visibility via `Article::published()`. Soft-deleted. |

**Slugs are persisted, not derived.** An article's public path (`2026/08/20/1787228160`) is stamped
once, the first time it has a publish date, and never regenerated — so editing a publish date later
cannot silently move a live URL out from under inbound links. Articles published in the same second
walk the timestamp forward rather than colliding on the unique index.

`body` is stored as HTML, which is what Filament's rich editor produces.

### Editorial workflow

An article moves between three statuses, and the allowed moves are a graph on
`ArticleStatus::allowedTransitions()` rather than a free-for-all:

```
draft ⇄ scheduled
  ⇅        ↓
published ←┘
```

A published article can be retracted to a draft, but never sent back into the scheduling queue — its
URL is already public, so a future publish date would be a lie. Retracting keeps `published_at` and
the slug, so republishing restores the same address.

`Article::publish()`, `schedule()` and `revertToDraft()` are the transitions; the admin's Publish,
Schedule and Take down buttons are thin wrappers around them, defined once in
`ArticleWorkflowActions` and reused by the table, view and edit screens.

**Scheduling only records an intent.** Nothing flips a scheduled article to published on its own, so
between its stated time and the next scheduler tick it matches neither `Article::published()` nor
`Article::scheduled()` — it is invisible to the public site. `articles:publish-due` closes that gap
and is scheduled every minute in [`routes/console.php`](backend/routes/console.php); run
`php artisan schedule:work` locally to see it fire. Anything stuck in that window shows up under the
*Overdue* tab on the articles list.

### Media

`image_path` holds two conventions, told apart by a leading slash, and `Article::image_url` resolves
both:

| Value | Source | Resolves to |
| --- | --- | --- |
| `/images/national-1.svg` | Phase 2 import — a static asset shipped with the frontend | itself, unchanged |
| `images/articles/lead.jpg` | Uploaded in Filament, stored on the `public` disk | `APP_URL/storage/...` |

They resolve against different origins on purpose, because the two are served by different apps.
Unifying them needs a configured frontend base URL, which phase 5 introduces. Uploads need
`php artisan storage:link`; imported statics cannot be previewed in the admin, since this app does
not serve them.

### Seeding

The demo corpus lives in the frontend as a TypeScript module and flows into the database:

```bash
cd frontend && npm run export:content   # src/lib/news.ts -> backend/database/seeders/data/content.json
cd ../backend && php artisan db:seed    # keyed on slug, so re-running updates in place
```

Slugs come from that export rather than being re-derived, so articles keep the exact URLs the
static build already serves.

## Publishing

Publishing is the seam between the two apps, and it has two halves.

**Scheduling** only records an intent. Nothing promotes a scheduled article on its own, so
`articles:publish-due` runs every minute and does it — see [Editorial workflow](#editorial-workflow).

**Revalidation** tells the site to drop what it has cached. An article going live — or being
corrected, retracted, moved between sections or deleted — queues a `RevalidateFrontend` job that
POSTs to the frontend's `/api/revalidate` with a shared secret:

```
Filament save ──> ArticleObserver ──> queue ──> POST /api/revalidate ──> revalidateTag/Path
```

It is queued deliberately: a slow or unreachable frontend must not hang the admin request that saved
the article. **A queue worker has to be running** or nothing is ever sent — `npm run dev` starts one,
and `npm run dev:queue` runs it alone.

Only changes a reader could notice trigger it. Editing a draft that stays a draft purges nothing;
retracting a published article does purge, because pages built while it was live are still showing
it. Moving an article between sections purges both, since the section it left is stale too.

Set `FRONTEND_URL` and `REVALIDATION_SECRET` in `backend/.env`, and the same secret as
`REVALIDATION_SECRET` in `frontend/.env.local`. Leave either unset and revalidation switches off
cleanly — the site falls back to its own staleness window, which is degraded but never wrong. The
frontend endpoint fails closed: with no secret configured it refuses every request rather than
accepting any.

## Content API

Read-only, published-only, versioned as `/api/v1`. The frontend pins a base URL at build time, so
the version prefix is there from the start rather than retrofitted once something is deployed.

| Endpoint | Returns |
| --- | --- |
| `GET /api/v1/articles` | Paginated feed, newest first |
| `GET /api/v1/articles/{slug}` | One article, body included |
| `GET /api/v1/categories` | Every section, in navigation order |
| `GET /api/v1/categories/{slug}` | One section |
| `GET /api/v1/preview/articles/{id}` | Unpublished work — **authenticated** |

Feed filters: `?category=`, `?featured=`, `?exclude=` (drop one article, for "related stories"), and
`?per_page=` (default 20, capped at 100).

Article slugs carry slashes, so `GET /api/v1/articles/2026/08/21/1787308200` is a single article, not
a nested route. Listings omit `body` — no listing renders it, and it is the bulk of the payload.

`?category=latest` returns the whole feed rather than nothing: *Latest* is a view over every article
rather than a bucket. For the same reason a virtual section reports the feed it stands for in
`articles_count`, not its (always zero) relation count.

### Draft preview

Unpublished work is reachable only with a Sanctum token carrying the `articles:preview` ability:

```bash
php artisan api:token "frontend preview"   # printed once; store as KHABAR_API_TOKEN
curl -H "Authorization: Bearer $KHABAR_API_TOKEN" localhost:8000/api/v1/preview/articles/12
```

**Preview is keyed by id, not slug, because a draft has no slug** — one is stamped only when the
article first gets a publish date, so there is no public address to preview it at. Scheduled work
does have a slug, but the public endpoint still 404s it until it is actually due.

## Database

MySQL runs in Docker (see [`docker-compose.yml`](docker-compose.yml)) on port **3307**, so it never
collides with a MySQL already listening on 3306. Credentials are development-only and match
`.env.example` out of the box.

Panel access is gated by `User::canAccessPanel()`. Filament only auto-permits access when
`APP_ENV=local`, so without that method a deployed panel returns 403 for every user.

## Roadmap

| Phase | Scope | Status |
|---|---|---|
| 1 | Monorepo, Laravel + Filament scaffold, MySQL | done |
| 2 | Migrations, models, slug scheme, content import | done |
| 3 | Filament resources: articles, categories, media, workflow | done |
| 4 | Read-only public JSON API + Sanctum for drafts | done |
| 5 | Frontend consumes the API; static export → ISR | done |
| 6 | Revalidation webhook on publish | done |
| 7 | Caching, image handling, deployment | next |

## Documentation

- Frontend details and content conventions: [`frontend/README.md`](frontend/README.md)

## Licence

MIT — see [LICENSE](LICENSE).
