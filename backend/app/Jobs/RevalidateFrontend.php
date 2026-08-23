<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Tells the Next.js site to drop cached copies of what just changed.
 *
 * Queued, because publishing must not block on the frontend: a slow or
 * unreachable site would otherwise hang the admin request that saved the
 * article. If it never succeeds, the site still self-heals when its own
 * staleness window expires — late, but never wrong.
 */
class RevalidateFrontend implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [5, 30];

    /**
     * @param  array<int, string>  $tags  Cache tags to purge.
     * @param  array<int, string>  $paths  Routes to purge, e.g. /single/2026/08/21/1787308200
     */
    public function __construct(
        public array $tags = [],
        public array $paths = [],
    ) {}

    public function handle(): void
    {
        $url = config('khabar.revalidation.url');
        $secret = config('khabar.revalidation.secret');

        // Not configured is not a failure: a backend can legitimately run with
        // no frontend attached, and tests should not reach for the network.
        if (blank($url) || blank($secret)) {
            return;
        }

        if ($this->tags === [] && $this->paths === []) {
            return;
        }

        $response = Http::asJson()
            ->withHeader('x-revalidation-secret', $secret)
            ->timeout(config('khabar.revalidation.timeout'))
            ->post(rtrim($url, '/').'/api/revalidate', [
                'tags' => array_values($this->tags),
                'paths' => array_values($this->paths),
            ]);

        // Throw so the queue retries. A 401 means the two secrets disagree,
        // which retrying will not fix, but it must still be loud.
        $response->throw();

        Log::debug('Revalidated the frontend.', [
            'tags' => $this->tags,
            'paths' => $this->paths,
        ]);
    }
}
