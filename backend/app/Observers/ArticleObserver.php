<?php

namespace App\Observers;

use App\Enums\ArticleStatus;
use App\Jobs\RevalidateFrontend;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Support\Carbon;

/**
 * Keeps the public site in step with the newsroom.
 *
 * Only changes a reader could notice are worth a round trip: editing a draft
 * that stays a draft changes nothing public, so it purges nothing. A story that
 * is public *now* or was public *before* the change does need one — the second
 * half is what makes retracting and deleting work, since the article has to
 * disappear from pages that were built while it was still live.
 */
class ArticleObserver
{
    public function saved(Article $article): void
    {
        // `saved` fires before Eloquent syncs originals, so this still sees the
        // values as they were when the article was loaded.
        $wasPublic = self::isPublic(
            $article->getOriginal('status'),
            $article->getOriginal('published_at'),
        );

        if (! $article->isPublished() && ! $wasPublic) {
            return;
        }

        $this->purge($article, previousCategoryId: $article->getOriginal('category_id'));
    }

    public function deleted(Article $article): void
    {
        if (! $article->isPublished()) {
            return;
        }

        $this->purge($article);
    }

    public function restored(Article $article): void
    {
        if (! $article->isPublished()) {
            return;
        }

        $this->purge($article);
    }

    public function forceDeleted(Article $article): void
    {
        $this->deleted($article);
    }

    private function purge(Article $article, mixed $previousCategoryId = null): void
    {
        $tags = ['articles'];
        $paths = ['/'];

        if (filled($article->slug)) {
            $tags[] = "article:{$article->slug}";
            $paths[] = "/single/{$article->slug}";
        }

        // Every section page, plus "Latest", which is a view over everything and
        // so changes whenever any article does.
        foreach ($this->affectedCategorySlugs($article, $previousCategoryId) as $slug) {
            $paths[] = "/category/{$slug}";
        }

        $paths[] = '/category/latest';

        RevalidateFrontend::dispatch(array_values(array_unique($tags)), array_values(array_unique($paths)));
    }

    /**
     * The sections whose listings changed.
     *
     * Usually just the article's own. If it was moved between sections, the one
     * it left is stale too — it is still listing an article that is no longer
     * filed there.
     *
     * @return array<int, string>
     */
    private function affectedCategorySlugs(Article $article, mixed $previousCategoryId): array
    {
        $ids = array_filter([$article->category_id, $previousCategoryId]);

        return Category::whereIn('id', array_unique($ids))
            ->pluck('slug')
            ->all();
    }

    /** Was this article visible to readers, given a status and a publish date? */
    private static function isPublic(mixed $status, mixed $publishedAt): bool
    {
        if ($status === null || $publishedAt === null) {
            return false;
        }

        $status = $status instanceof ArticleStatus ? $status : ArticleStatus::tryFrom((string) $status);

        return $status === ArticleStatus::Published
            && Carbon::parse($publishedAt)->lessThanOrEqualTo(now());
    }
}
