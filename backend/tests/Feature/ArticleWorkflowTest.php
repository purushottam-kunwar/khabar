<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ArticleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_transition_graph_allows_publishing_and_retracting(): void
    {
        $this->assertTrue(ArticleStatus::Draft->canTransitionTo(ArticleStatus::Published));
        $this->assertTrue(ArticleStatus::Draft->canTransitionTo(ArticleStatus::Scheduled));
        $this->assertTrue(ArticleStatus::Scheduled->canTransitionTo(ArticleStatus::Published));
        $this->assertTrue(ArticleStatus::Scheduled->canTransitionTo(ArticleStatus::Draft));
        $this->assertTrue(ArticleStatus::Published->canTransitionTo(ArticleStatus::Draft));
    }

    public function test_a_live_article_cannot_be_sent_back_into_the_scheduling_queue(): void
    {
        // Its URL is already public, so a future publish date would be a lie.
        $this->assertFalse(ArticleStatus::Published->canTransitionTo(ArticleStatus::Scheduled));
    }

    public function test_publishing_a_draft_dates_it_now_and_stamps_a_slug(): void
    {
        $article = Article::factory()->draft()->create();

        $article->publish();

        $this->assertSame(ArticleStatus::Published, $article->fresh()->status);
        $this->assertNotNull($article->fresh()->published_at);
        $this->assertNotNull($article->fresh()->slug);
        $this->assertSame(1, Article::published()->count());
    }

    public function test_publishing_early_re_dates_a_future_article_so_it_is_actually_visible(): void
    {
        $article = Article::factory()->scheduled()->create();

        $this->assertTrue($article->published_at->isFuture());

        $article->publish();

        $this->assertFalse($article->fresh()->published_at->isFuture());
        $this->assertSame(1, Article::published()->count());
    }

    public function test_scheduling_stores_the_future_date(): void
    {
        $article = Article::factory()->draft()->create();
        // Whole seconds: the column has no sub-second precision to round-trip.
        $at = now()->addDays(3)->startOfSecond();

        $article->schedule($at);

        $this->assertSame(ArticleStatus::Scheduled, $article->fresh()->status);
        $this->assertSame(
            $at->format('Y-m-d H:i:s'),
            $article->fresh()->published_at->format('Y-m-d H:i:s'),
        );
        $this->assertSame(1, Article::scheduled()->count());
    }

    public function test_retracting_keeps_the_publish_date_so_the_url_survives(): void
    {
        $article = Article::factory()->published()->create();
        $slug = $article->slug;
        $publishedAt = $article->published_at;

        $article->revertToDraft();

        $article = $article->fresh();
        $this->assertSame(ArticleStatus::Draft, $article->status);
        $this->assertSame($slug, $article->slug);
        $this->assertTrue($article->published_at->equalTo($publishedAt));
        $this->assertSame(0, Article::published()->count());
    }

    public function test_republishing_a_retracted_article_restores_its_original_date(): void
    {
        $article = Article::factory()->published()->create([
            'published_at' => Carbon::parse('2026-08-01 09:00:00', 'UTC'),
        ]);

        $article->revertToDraft();
        $article->publish();

        $this->assertSame(
            '2026-08-01 09:00:00',
            $article->fresh()->published_at->utc()->format('Y-m-d H:i:s'),
            'A past date must survive the round trip.',
        );
    }

    public function test_saving_as_published_without_a_date_publishes_now(): void
    {
        $article = Article::factory()->draft()->create();

        $article->update(['status' => ArticleStatus::Published]);

        $this->assertNotNull($article->fresh()->published_at);
        $this->assertSame(1, Article::published()->count());
    }
}
