<?php

namespace Tests\Feature\Api;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiCachingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_public_feed_is_cacheable_by_shared_caches(): void
    {
        Article::factory()->published()->create();

        $response = $this->getJson('/api/v1/articles');

        $response->assertOk();
        $cacheControl = $response->headers->get('Cache-Control');

        $this->assertStringContainsString('public', $cacheControl);
        $this->assertStringContainsString('s-maxage=', $cacheControl);
        $this->assertStringNotContainsString('no-store', $cacheControl);
    }

    public function test_a_single_article_is_cacheable(): void
    {
        $article = Article::factory()->published()->create();

        $response = $this->getJson("/api/v1/articles/{$article->slug}");

        $response->assertOk();
        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));
    }

    public function test_sections_are_cacheable(): void
    {
        $response = $this->getJson('/api/v1/categories');

        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));
    }

    public function test_a_repeat_request_gets_a_304_with_no_body(): void
    {
        Article::factory()->published()->create();

        $first = $this->getJson('/api/v1/articles');
        $etag = $first->headers->get('ETag');

        $this->assertNotNull($etag, 'The feed should carry an ETag.');

        $second = $this->withHeaders(['If-None-Match' => $etag])->getJson('/api/v1/articles');

        $second->assertStatus(304);
        $this->assertSame('', $second->getContent());
    }

    public function test_the_etag_changes_when_the_content_does(): void
    {
        Article::factory()->published()->create();
        $before = $this->getJson('/api/v1/articles')->headers->get('ETag');

        Article::factory()->published()->create();
        $after = $this->getJson('/api/v1/articles')->headers->get('ETag');

        $this->assertNotSame($before, $after);
    }

    public function test_a_404_is_not_cached_as_though_it_were_content(): void
    {
        $response = $this->getJson('/api/v1/articles/2099/01/01/1');

        $response->assertNotFound();
        $this->assertStringNotContainsString('s-maxage', (string) $response->headers->get('Cache-Control'));
    }

    public function test_preview_is_never_stored_by_any_cache(): void
    {
        $draft = Article::factory()->draft()->create();
        Sanctum::actingAs(User::factory()->create(), ['articles:preview']);

        $response = $this->getJson("/api/v1/preview/articles/{$draft->id}");

        $response->assertOk();
        $cacheControl = $response->headers->get('Cache-Control');

        // A shared cache holding a draft, or a browser replaying one after the
        // token is revoked, would leak unpublished work.
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringNotContainsString('public', $cacheControl);
    }
}
