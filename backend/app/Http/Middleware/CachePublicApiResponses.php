<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes the public feed cacheable by anything in front of it.
 *
 * Laravel's default is `no-cache, private`, which is right for a session-bound
 * app and wrong for a read-only public API: every CDN, proxy and browser is
 * told to come back for content that changes a few times a day.
 *
 * The window is deliberately short at the browser and longer at the shared
 * cache, because a shared cache can be purged and a browser cannot. Phase 6's
 * webhook already tells the frontend to drop its copy, so `s-maxage` only has
 * to cover the gap for callers that have no such hook.
 */
class CachePublicApiResponses
{
    /** Browser-held freshness. Short, because it cannot be purged. */
    private const MAX_AGE = 60;

    /** Shared-cache freshness. */
    private const SHARED_MAX_AGE = 300;

    /** How long a stale copy may still be served while a fresh one is fetched. */
    private const STALE_WHILE_REVALIDATE = 600;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only ever cache successful reads. An error is not a fact about the
        // content, and a write is not something to hand back from a cache.
        if (! $request->isMethodCacheable() || $response->getStatusCode() !== 200) {
            return $response;
        }

        $response->headers->set('Cache-Control', sprintf(
            'public, max-age=%d, s-maxage=%d, stale-while-revalidate=%d',
            self::MAX_AGE,
            self::SHARED_MAX_AGE,
            self::STALE_WHILE_REVALIDATE,
        ));

        // An ETag turns a repeat request into a 304 with no body, which is most
        // of the saving for a feed that is polled far more often than it changes.
        $response->setEtag(hash('xxh128', (string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
