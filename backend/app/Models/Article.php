<?php

namespace App\Models;

use App\Enums\ArticleStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Article extends Model
{
    /** @use HasFactory<\Database\Factories\ArticleFactory> */
    use HasFactory, SoftDeletes;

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
        // Stamp the public URL the first time the article has a publish date.
        // Never re-stamp: once a slug is live, changing the publish date must
        // not move the URL out from under inbound links.
        static::saving(function (Article $article): void {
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
            $slug = $moment->format('Y/m/d') . '/' . $moment->getTimestamp();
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

    public function scopeNewestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('published_at')->orderByDesc('id');
    }

    public function isPublished(): bool
    {
        return $this->status === ArticleStatus::Published
            && $this->published_at !== null
            && $this->published_at->lessThanOrEqualTo(now());
    }

    /** Path on the public site, e.g. /single/2026/08/20/1787228160 */
    public function getPublicPathAttribute(): ?string
    {
        return $this->slug ? "/single/{$this->slug}" : null;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
