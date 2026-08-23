<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ArticleResource;
use App\Models\Article;

/**
 * Editorial preview of unpublished work.
 *
 * Keyed by id rather than slug on purpose: a draft has no slug until it is
 * first published, so there is no public address to preview it at. Requires a
 * Sanctum token with the `articles:preview` ability.
 */
class ArticlePreviewController extends Controller
{
    public function show(Article $article): ArticleResource
    {
        return new ArticleResource($article->load('category'));
    }
}
