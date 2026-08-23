<?php

use App\Http\Controllers\Api\V1\ArticleController;
use App\Http\Controllers\Api\V1\ArticlePreviewController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Middleware\CachePublicApiResponses;
use App\Http\Middleware\NeverCache;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public content API (v1)
|--------------------------------------------------------------------------
|
| Read-only and published-only. Versioned from the start because the Next.js
| frontend pins a base URL at build time, and a deployed frontend must not
| break when the shape changes.
|
*/

Route::prefix('v1')->group(function (): void {
    // Published content is public and identical for everyone, so let anything
    // in front of this hold on to it.
    Route::middleware(CachePublicApiResponses::class)->group(function (): void {
        Route::get('categories', [CategoryController::class, 'index']);
        Route::get('categories/{slug}', [CategoryController::class, 'show']);

        Route::get('articles', [ArticleController::class, 'index']);

        // The public slug carries slashes (`2026/08/20/1787228160`), so the
        // parameter has to swallow them. Declared last: `.+` would otherwise
        // shadow every sibling route under `articles/`.
        Route::get('articles/{slug}', [ArticleController::class, 'show'])
            ->where('slug', '.+');
    });

    /*
    | Editorial preview
    |
    | Keyed by id, not slug: a draft has no slug until it is first published.
    | The token must carry the `articles:preview` ability, so a leaked frontend
    | token cannot be used for anything else.
    */
    Route::middleware(['auth:sanctum', 'abilities:articles:preview', NeverCache::class])->group(function (): void {
        Route::get('preview/articles/{article}', [ArticlePreviewController::class, 'show']);
    });
});
