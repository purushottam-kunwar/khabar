<?php

namespace Tests\Feature;

use App\Jobs\RevalidateFrontend;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RevalidateFrontendJobTest extends TestCase
{
    private function configure(): void
    {
        config([
            'khabar.revalidation.url' => 'https://khabar.test',
            'khabar.revalidation.secret' => 's3cret',
            'khabar.revalidation.timeout' => 5,
        ]);
    }

    public function test_it_posts_the_tags_and_paths_with_the_shared_secret(): void
    {
        $this->configure();
        Http::fake();

        (new RevalidateFrontend(['articles'], ['/', '/category/latest']))->handle();

        Http::assertSent(function ($request) {
            return $request->url() === 'https://khabar.test/api/revalidate'
                && $request->method() === 'POST'
                && $request->header('x-revalidation-secret') === ['s3cret']
                && $request['tags'] === ['articles']
                && $request['paths'] === ['/', '/category/latest'];
        });
    }

    public function test_it_does_nothing_when_no_frontend_is_configured(): void
    {
        config(['khabar.revalidation.url' => null, 'khabar.revalidation.secret' => null]);
        Http::fake();

        (new RevalidateFrontend(['articles'], ['/']))->handle();

        // A backend may legitimately run with no frontend attached.
        Http::assertNothingSent();
    }

    public function test_it_does_nothing_when_the_secret_is_missing(): void
    {
        config(['khabar.revalidation.url' => 'https://khabar.test', 'khabar.revalidation.secret' => null]);
        Http::fake();

        (new RevalidateFrontend(['articles'], ['/']))->handle();

        Http::assertNothingSent();
    }

    public function test_it_does_nothing_when_there_is_nothing_to_purge(): void
    {
        $this->configure();
        Http::fake();

        (new RevalidateFrontend([], []))->handle();

        Http::assertNothingSent();
    }

    public function test_a_trailing_slash_on_the_frontend_url_does_not_double_up(): void
    {
        config(['khabar.revalidation.url' => 'https://khabar.test/', 'khabar.revalidation.secret' => 's3cret']);
        Http::fake();

        (new RevalidateFrontend(['articles'], []))->handle();

        Http::assertSent(fn ($request) => $request->url() === 'https://khabar.test/api/revalidate');
    }

    public function test_it_throws_so_the_queue_retries(): void
    {
        $this->configure();
        Http::fake(fn () => Http::response('boom', 500));

        $this->expectException(RequestException::class);

        (new RevalidateFrontend(['articles'], ['/']))->handle();
    }

    public function test_it_is_configured_to_retry(): void
    {
        $job = new RevalidateFrontend(['articles'], ['/']);

        $this->assertSame(3, $job->tries);
        $this->assertNotEmpty($job->backoff);
    }
}
