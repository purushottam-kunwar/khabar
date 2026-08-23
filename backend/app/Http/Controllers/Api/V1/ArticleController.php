<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ArticleIndexRequest;
use App\Http\Resources\Api\V1\ArticleResource;
use App\Http\Resources\Api\V1\ArticleSummaryResource;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The public feed. Read-only, and published articles only — drafts and
 * not-yet-due scheduled work are reachable only through the authenticated
 * preview endpoint.
 */
class ArticleController extends Controller
{
    public const DEFAULT_PER_PAGE = 20;

    public function index(ArticleIndexRequest $request): AnonymousResourceCollection
    {
        $query = Article::published()
            ->newestFirst()
            ->with('category');

        if ($request->filled('category')) {
            $slug = $request->string('category')->toString();

            // "Latest" is a view over everything rather than a bucket, so it
            // filters nothing — it just names the whole feed.
            if (! $this->isVirtualSection($slug)) {
                $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
            }
        }

        if ($request->has('featured')) {
            $query->where('is_featured', $request->boolean('featured'));
        }

        if ($request->filled('exclude')) {
            $query->where('slug', '!=', $request->string('exclude')->toString());
        }

        $articles = $query->paginate(
            $request->integer('per_page') ?: self::DEFAULT_PER_PAGE,
        )->withQueryString();

        return ArticleSummaryResource::collection($articles);
    }

    /**
     * A single published article, addressed by its slashy public slug
     * (`2026/08/20/1787228160`).
     */
    public function show(string $slug): ArticleResource
    {
        $article = Article::published()
            ->with('category')
            ->where('slug', $slug)
            ->firstOrFail();

        return new ArticleResource($article);
    }

    private function isVirtualSection(string $slug): bool
    {
        return Category::where('slug', $slug)->value('is_virtual') === true;
    }
}
