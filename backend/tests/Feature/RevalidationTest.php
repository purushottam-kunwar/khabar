<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Jobs\RevalidateFrontend;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * What the newsroom does, and what the public site is told about it.
 */
class RevalidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_publishing_a_draft_asks_the_site_to_drop_its_caches(): void
    {
        $article = Article::factory()->draft()->create();

        Queue::assertNothingPushed();

        $article->publish();

        Queue::assertPushed(RevalidateFrontend::class, function (RevalidateFrontend $job) use ($article) {
            return in_array('articles', $job->tags, true)
                && in_array("article:{$article->fresh()->slug}", $job->tags, true)
                && in_array('/', $job->paths, true)
                && in_array("/single/{$article->fresh()->slug}", $job->paths, true);
        });
    }

    public function test_the_section_and_latest_pages_are_purged_too(): void
    {
        $category = Category::factory()->create(['slug' => 'national']);
        $article = Article::factory()->draft()->for($category)->create();

        $article->publish();

        Queue::assertPushed(RevalidateFrontend::class, function (RevalidateFrontend $job) {
            return in_array('/category/national', $job->paths, true)
                && in_array('/category/latest', $job->paths, true);
        });
    }

    public function test_editing_a_draft_that_stays_a_draft_purges_nothing(): void
    {
        $article = Article::factory()->draft()->create();

        $article->update(['title' => 'Still not published']);

        // Nothing a reader could see has changed, so nothing is worth a round trip.
        Queue::assertNotPushed(RevalidateFrontend::class);
    }

    public function test_editing_a_published_article_purges(): void
    {
        $article = Article::factory()->published()->create();
        Queue::fake();

        $article->update(['title' => 'Corrected headline']);

        Queue::assertPushed(RevalidateFrontend::class);
    }

    public function test_retracting_a_published_article_purges(): void
    {
        $article = Article::factory()->published()->create();
        Queue::fake();

        $article->revertToDraft();

        // The article is no longer public, but pages built while it was live
        // are still showing it — which is exactly why this must fire.
        Queue::assertPushed(RevalidateFrontend::class);
    }

    public function test_deleting_a_published_article_purges(): void
    {
        $article = Article::factory()->published()->create();
        Queue::fake();

        $article->delete();

        Queue::assertPushed(RevalidateFrontend::class);
    }

    public function test_deleting_a_draft_purges_nothing(): void
    {
        $article = Article::factory()->draft()->create();
        Queue::fake();

        $article->delete();

        Queue::assertNotPushed(RevalidateFrontend::class);
    }

    public function test_moving_an_article_purges_both_sections(): void
    {
        $from = Category::factory()->create(['slug' => 'national']);
        $to = Category::factory()->create(['slug' => 'sports']);
        $article = Article::factory()->published()->for($from)->create();

        Queue::fake();
        $article->update(['category_id' => $to->id]);

        Queue::assertPushed(RevalidateFrontend::class, function (RevalidateFrontend $job) {
            // The section it left is stale too: it still lists the article.
            return in_array('/category/national', $job->paths, true)
                && in_array('/category/sports', $job->paths, true);
        });
    }

    public function test_a_scheduled_article_going_live_purges(): void
    {
        $article = Article::factory()->create([
            'status' => ArticleStatus::Scheduled,
            'published_at' => now()->subMinute(),
        ]);

        Queue::fake();
        $this->artisan('articles:publish-due')->assertExitCode(0);

        Queue::assertPushed(RevalidateFrontend::class);
    }

    public function test_scheduling_something_for_the_future_purges_nothing(): void
    {
        $article = Article::factory()->draft()->create();

        $article->schedule(now()->addWeek());

        // Not visible before, not visible now.
        Queue::assertNotPushed(RevalidateFrontend::class);
    }
}
