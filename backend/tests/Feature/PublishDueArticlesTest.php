<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublishDueArticlesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_publishes_scheduled_articles_whose_time_has_passed(): void
    {
        $due = Article::factory()->create([
            'status' => ArticleStatus::Scheduled,
            'published_at' => now()->subMinute(),
        ]);

        $this->artisan('articles:publish-due')
            ->expectsOutputToContain('Published 1 article.')
            ->assertExitCode(0);

        $this->assertSame(ArticleStatus::Published, $due->fresh()->status);
        $this->assertSame(1, Article::published()->count());
    }

    public function test_it_leaves_articles_that_are_not_due_yet(): void
    {
        $future = Article::factory()->scheduled()->create();

        $this->artisan('articles:publish-due')
            ->expectsOutputToContain('Nothing was due.')
            ->assertExitCode(0);

        $this->assertSame(ArticleStatus::Scheduled, $future->fresh()->status);
    }

    public function test_it_ignores_drafts_even_with_a_past_date(): void
    {
        $draft = Article::factory()->create([
            'status' => ArticleStatus::Draft,
            'published_at' => now()->subWeek(),
        ]);

        $this->artisan('articles:publish-due')->assertExitCode(0);

        $this->assertSame(ArticleStatus::Draft, $draft->fresh()->status);
    }

    public function test_it_keeps_the_scheduled_date_rather_than_re_dating_to_now(): void
    {
        $article = Article::factory()->create([
            'status' => ArticleStatus::Scheduled,
            'published_at' => now()->subHours(2)->startOfSecond(),
        ]);

        $original = $article->published_at->format('Y-m-d H:i:s');

        $this->artisan('articles:publish-due')->assertExitCode(0);

        $this->assertSame($original, $article->fresh()->published_at->format('Y-m-d H:i:s'));
    }

    public function test_the_due_scope_finds_the_gap_between_scheduled_and_published(): void
    {
        // Overdue: matches neither published() nor scheduled() until promoted.
        Article::factory()->create([
            'status' => ArticleStatus::Scheduled,
            'published_at' => now()->subMinute(),
        ]);

        $this->assertSame(0, Article::published()->count());
        $this->assertSame(0, Article::scheduled()->count());
        $this->assertSame(1, Article::dueForPublishing()->count());
    }
}
