<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps unpublished work out of every cache between here and the reader.
 *
 * The preview endpoint serves drafts. A shared cache holding one of those, or a
 * browser replaying it from disk after the token is revoked, would leak work
 * the newsroom has not chosen to publish.
 */
class NeverCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Cache-Control', 'no-store, no-cache, private, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
