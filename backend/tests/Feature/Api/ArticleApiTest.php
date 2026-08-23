<?php

namespace Tests\Feature\Api;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ArticleApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_feed_returns_published_articles_newest_first(): void
    {
        $older = Article::factory()->published()->create(['published_at' => now()->subDays(5)]);
        $newer = Article::factory()->published()->create(['published_at' => now()->subDay()]);

        $this->getJson('/api/v1/articles')
            ->assertOk()
            ->assertJsonPath('data.0.slug', $newer->slug)
            ->assertJsonPath('data.1.slug', $older->slug)
            ->assertJsonPath('meta.total', 2);
    }

    public function test_the_feed_hides_drafts_and_articles_that_are_not_due(): void
    {
        Article::factory()->published()->create();
        Article::factory()->draft()->create();
        Article::factory()->scheduled()->create();
        Article::factory()->create([
            'status' => ArticleStatus::Published,
            'published_at' => now()->addDay(),
        ]);

        $this->getJson('/api/v1/articles')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_a_listed_article_carries_no_body(): void
    {
        Article::factory()->published()->create();

        $this->getJson('/api/v1/articles')
            ->assertOk()
            ->assertJsonMissingPath('data.0.body')
            ->assertJsonStructure([
                'data' => [['slug', 'path', 'title', 'excerpt', 'author', 'image_url', 'is_featured', 'published_at', 'category']],
            ]);
    }

    public function test_an_article_is_fetched_by_its_slashy_public_slug(): void
    {
        $article = Article::factory()->published()->create(['published_at' => now()->subDay()]);

        $this->getJson("/api/v1/articles/{$article->slug}")
            ->assertOk()
            ->assertJsonPath('data.slug', $article->slug)
            ->assertJsonPath('data.title', $article->title)
            ->assertJsonPath('data.body', $article->body)
            ->assertJsonPath('data.path', "/single/{$article->slug}");
    }

    public function test_an_unpublished_article_is_not_readable_by_slug(): void
    {
        // Scheduled work has a slug already — that must not make it reachable.
        $scheduled = Article::factory()->scheduled()->create();

        $this->assertNotNull($scheduled->slug);

        $this->getJson("/api/v1/articles/{$scheduled->slug}")->assertNotFound();
    }

    public function test_a_missing_article_returns_json_404(): void
    {
        $this->getJson('/api/v1/articles/2099/01/01/1')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_the_feed_can_be_filtered_by_section(): void
    {
        $national = Category::factory()->create(['slug' => 'national']);
        $sports = Category::factory()->create(['slug' => 'sports']);

        Article::factory()->published()->for($national)->count(2)->create();
        Article::factory()->published()->for($sports)->create();

        $this->getJson('/api/v1/articles?category=national')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
    }

    public function test_the_virtual_latest_section_filters_nothing(): void
    {
        Category::factory()->virtual()->create(['slug' => 'latest']);
        Article::factory()->published()->count(3)->create();

        // "Latest" is a view over every article, not a bucket, so asking for it
        // must return the whole feed rather than the nothing filed into it.
        $this->getJson('/api/v1/articles?category=latest')
            ->assertOk()
            ->assertJsonPath('meta.total', 3);
    }

    public function test_the_feed_can_be_filtered_to_featured_articles(): void
    {
        Article::factory()->published()->featured()->create();
        Article::factory()->published()->count(2)->create();

        $this->getJson('/api/v1/articles?featured=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_an_article_can_exclude_itself_to_build_related_stories(): void
    {
        $category = Category::factory()->create();
        $self = Article::factory()->published()->for($category)->create();
        Article::factory()->published()->for($category)->count(3)->create();

        $response = $this->getJson("/api/v1/articles?category={$category->slug}&exclude={$self->slug}");

        $response->assertOk()->assertJsonPath('meta.total', 3);

        $this->assertNotContains($self->slug, collect($response->json('data'))->pluck('slug'));
    }

    public function test_page_size_is_capped_so_one_request_cannot_ask_for_everything(): void
    {
        $this->getJson('/api/v1/articles?per_page=999')
            ->assertStatus(422)
            ->assertJsonValidationErrors('per_page');
    }

    public function test_page_size_is_respected_within_the_cap(): void
    {
        Article::factory()->published()->count(5)->create();

        $this->getJson('/api/v1/articles?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 5);
    }

    public function test_the_feed_does_not_run_a_query_per_article(): void
    {
        Article::factory()->published()->count(10)->create();

        DB::enableQueryLog();
        $this->getJson('/api/v1/articles')->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Count, one page of articles, one eager load of categories.
        $this->assertLessThanOrEqual(
            4,
            $queries,
            "Ran {$queries} queries; the category eager load has probably been dropped.",
        );
    }
}
