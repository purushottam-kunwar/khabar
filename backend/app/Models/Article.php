<?php

namespace App\Models;

use App\Enums\ArticleStatus;
use App\Observers\ArticleObserver;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

#[ObservedBy(ArticleObserver::class)]
class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory, SoftDeletes;

    /** Where admin-uploaded lead images live. */
    public const IMAGE_DISK = 'public';

    public const IMAGE_DIRECTORY = 'images/articles';

    protected $fillable = [
        'category_id',
        'created_by',
        'slug',
        'title',
        'excerpt',
        'body',
        'author',
        'image_path',
        'is_featured',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ArticleStatus::class,
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Article $article): void {
            // A published article with no date is invisible to `published()`,
            // so an editor who picks "published" and leaves the date empty
            // means "publish now". A date that is already set is left alone,
            // future or not — that is the caller's business to reconcile.
            if ($article->status === ArticleStatus::Published && $article->published_at === null) {
                $article->published_at = now();
            }

            // Stamp the public URL the first time the article has a publish date.
            // Never re-stamp: once a slug is live, changing the publish date must
            // not move the URL out from under inbound links.
            if ($article->slug === null && $article->published_at !== null) {
                $article->slug = static::generateSlug($article->published_at);
            }
        });
    }

    /**
     * Build the `2026/08/20/1787228160` path the public site uses.
     *
     * Two articles published in the same second would otherwise collide on the
     * unique index, so walk the timestamp forward until the slug is free.
     */
    public static function generateSlug(Carbon $publishedAt): string
    {
        $moment = $publishedAt->copy()->utc();

        do {
            $slug = $moment->format('Y/m/d').'/'.$moment->getTimestamp();
            $taken = static::withTrashed()->where('slug', $slug)->exists();
            if ($taken) {
                $moment->addSecond();
            }
        } while ($taken);

        return $slug;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Live on the public site right now. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ArticleStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /** Accepted and dated, but not yet due. */
    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', ArticleStatus::Scheduled)
            ->whereNotNull('published_at')
            ->where('published_at', '>', now());
    }

    /**
     * Scheduled articles whose moment has arrived.
     *
     * Nothing flips these to published on its own, so they are invisible to
     * both `published()` and `scheduled()` until `articles:publish-due` runs.
     */
    public function scopeDueForPublishing(Builder $query): Builder
    {
        return $query->where('status', ArticleStatus::Scheduled)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeNewestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('published_at')->orderByDesc('id');
    }

    /**
     * Take the article live.
     *
     * A published article must be dated now or earlier, or the `published`
     * scope filters it straight back out — so a story carrying a future date
     * is re-dated to this moment as it goes live. A date already in the past
     * survives, which is what makes retract-then-republish a no-op.
     */
    public function publish(): bool
    {
        if ($this->published_at === null || $this->published_at->isFuture()) {
            $this->published_at = now();
        }

        $this->status = ArticleStatus::Published;

        return $this->save();
    }

    /** Queue the article to go live at a future moment. */
    public function schedule(Carbon $at): bool
    {
        $this->status = ArticleStatus::Scheduled;
        $this->published_at = $at;

        return $this->save();
    }

    /**
     * Pull the article off the public site.
     *
     * `published_at` deliberately survives: the slug was stamped from it and
     * can never be regenerated, so clearing the date would leave the URL
     * claiming a publication that the record no longer admits to.
     */
    public function revertToDraft(): bool
    {
        $this->status = ArticleStatus::Draft;

        return $this->save();
    }

    public function isPublished(): bool
    {
        return $this->status === ArticleStatus::Published
            && $this->published_at !== null
            && $this->published_at->lessThanOrEqualTo(now());
    }

    /**
     * Path on the public site, e.g. /single/2026/08/20/1787228160
     *
     * Note that the model deliberately does not override `getRouteKeyName()` to
     * route on the slug. A draft has no slug, so slug-routing would make
     * unpublished articles unaddressable in the admin. Laravel serves no public
     * article pages here — the frontend does, over the JSON API — so any route
     * that does want the slug should bind it explicitly, as `{article:slug}`.
     */
    public function getPublicPathAttribute(): ?string
    {
        return $this->slug ? "/single/{$this->slug}" : null;
    }

    /**
     * An absolute URL for the lead image, whatever convention it was stored in.
     *
     * Two live in this column. Content imported in phase 2 carries root-relative
     * paths like `/images/national-1.svg`, which are static assets shipped with
     * the frontend and served by it. Anything uploaded through the admin is a
     * path on the `public` disk, served by this app. A leading slash tells them
     * apart.
     *
     * Both come back absolute, because a JSON API that answers with a path
     * relative to *a different application* is only usable by that one client.
     * Anything else — a second frontend, a feed reader, a mobile app — has no
     * way to resolve it.
     */
    public function getImageUrlAttribute(): ?string
    {
        if (blank($this->image_path)) {
            return null;
        }

        if (str_starts_with($this->image_path, 'http')) {
            return $this->image_path;
        }

        // Imported asset: lives with the public site, not with this app.
        if (str_starts_with($this->image_path, '/')) {
            return rtrim(config('khabar.site_url'), '/').$this->image_path;
        }

        return Storage::disk(self::IMAGE_DISK)->url($this->image_path);
    }

    /** True for images this installation actually owns, i.e. not frontend statics. */
    public function hasManagedImage(): bool
    {
        return $this->image_path !== null
            && $this->image_path !== ''
            && ! str_starts_with($this->image_path, '/')
            && ! str_starts_with($this->image_path, 'http');
    }
}
