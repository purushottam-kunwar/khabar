<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ArticleModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_slug_is_stamped_from_the_publish_date(): void
    {
        $article = Article::factory()->create([
            'published_at' => Carbon::parse('2026-08-20 12:16:00', 'UTC'),
        ]);

        $this->assertSame('2026/08/20/1787228160', $article->slug);
        $this->assertSame('/single/2026/08/20/1787228160', $article->public_path);
    }

    public function test_a_draft_has_no_slug_until_it_gets_a_publish_date(): void
    {
        $article = Article::factory()->draft()->create();

        $this->assertNull($article->slug);
        $this->assertNull($article->public_path);

        $article->update([
            'status' => ArticleStatus::Published,
            'published_at' => Carbon::parse('2026-08-20 12:16:00', 'UTC'),
        ]);

        $this->assertSame('2026/08/20/1787228160', $article->fresh()->slug);
    }

    public function test_changing_the_publish_date_does_not_move_a_live_url(): void
    {
        $article = Article::factory()->create([
            'published_at' => Carbon::parse('2026-08-20 12:16:00', 'UTC'),
        ]);

        $original = $article->slug;

        $article->update(['published_at' => Carbon::parse('2026-09-01 08:00:00', 'UTC')]);

        $this->assertSame($original, $article->fresh()->slug, 'The slug must never be re-stamped.');
    }

    public function test_articles_published_in_the_same_second_do_not_collide(): void
    {
        $moment = Carbon::parse('2026-08-20 12:16:00', 'UTC');

        $first = Article::factory()->create(['published_at' => $moment]);
        $second = Article::factory()->create(['published_at' => $moment->copy()]);

        $this->assertSame('2026/08/20/1787228160', $first->slug);
        $this->assertSame('2026/08/20/1787228161', $second->slug);
        $this->assertNotSame($first->slug, $second->slug);
    }

    public function test_the_published_scope_excludes_drafts_scheduled_and_future_articles(): void
    {
        Article::factory()->published()->create();
        Article::factory()->draft()->create();
        Article::factory()->scheduled()->create();

        // Status says published, but the date has not arrived yet.
        Article::factory()->create([
            'status' => ArticleStatus::Published,
            'published_at' => now()->addDay(),
        ]);

        $this->assertSame(1, Article::published()->count());
        $this->assertSame(1, Article::scheduled()->count());
    }

    public function test_newest_first_orders_by_publish_date(): void
    {
        $older = Article::factory()->create(['published_at' => now()->subDays(5)]);
        $newer = Article::factory()->create(['published_at' => now()->subDay()]);

        $this->assertSame(
            [$newer->id, $older->id],
            Article::published()->newestFirst()->pluck('id')->all(),
        );
    }

    public function test_a_category_in_use_cannot_be_deleted(): void
    {
        $category = Category::factory()->create();
        Article::factory()->for($category)->create();

        $this->expectException(\Illuminate\Database\QueryException::class);
        $category->delete();
    }

    public function test_the_assignable_scope_hides_virtual_sections(): void
    {
        Category::factory()->count(3)->create();
        Category::factory()->virtual()->create(['slug' => 'latest']);

        $this->assertSame(4, Category::count());
        $this->assertSame(3, Category::assignable()->count());
    }
}
