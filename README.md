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
ISR — publishing an article triggers a revalidation webhook so it goes live within seconds without
a full rebuild.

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
cd backend && php artisan key:generate && cd ..
npm run seed            # exports demo content and loads it into MySQL
npm run dev             # runs both apps together
```

- Frontend: http://localhost:3000
- Backend / API: http://localhost:8000
- Filament admin: http://localhost:8000/admin

## Scripts

| Script | What it does |
| --- | --- |
| `npm run dev` | Both apps, side by side, colour-tagged output |
| `npm run dev:frontend` / `dev:backend` | One app at a time |
| `npm run build` | Production build of the frontend |
| `npm run lint` / `npm run typecheck` | Frontend checks |
| `npm run test:backend` | `php artisan test` |
| `npm run seed` | Re-export demo content and reload the database |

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

### Seeding

The demo corpus lives in the frontend as a TypeScript module and flows into the database:

```bash
cd frontend && npm run export:content   # src/lib/news.ts -> backend/database/seeders/data/content.json
cd ../backend && php artisan db:seed    # keyed on slug, so re-running updates in place
```

Slugs come from that export rather than being re-derived, so articles keep the exact URLs the
static build already serves.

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
| 3 | Filament resources: articles, categories, media, workflow | next |
| 4 | Read-only public JSON API + Sanctum for drafts | |
| 5 | Frontend consumes the API; static export → ISR | |
| 6 | Revalidation webhook on publish | |
| 7 | Caching, image handling, deployment | |

## Documentation

- Frontend details and content conventions: [`frontend/README.md`](frontend/README.md)

## Licence

MIT — see [LICENSE](LICENSE).
