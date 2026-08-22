<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Resources\Articles\Pages\ViewArticle;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ArticleResourceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_the_list_page_renders_articles(): void
    {
        $articles = Article::factory()->count(3)->create();

        Livewire::test(ListArticles::class)
            ->assertOk()
            ->assertCanSeeTableRecords($articles);
    }

    public function test_the_create_page_renders(): void
    {
        Livewire::test(CreateArticle::class)->assertOk();
    }

    public function test_the_edit_page_renders(): void
    {
        $article = Article::factory()->create();

        Livewire::test(EditArticle::class, ['record' => $article->getKey()])->assertOk();
    }

    public function test_the_view_page_renders(): void
    {
        $article = Article::factory()->create();

        Livewire::test(ViewArticle::class, ['record' => $article->getKey()])->assertOk();
    }

    public function test_creating_an_article_records_who_wrote_it(): void
    {
        $category = Category::factory()->create();

        Livewire::test(CreateArticle::class)
            ->fillForm([
                'title' => 'Budget session opens',
                'category_id' => $category->id,
                'status' => ArticleStatus::Draft->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $article = Article::firstWhere('title', 'Budget session opens');

        $this->assertNotNull($article);
        $this->assertSame($this->user->id, $article->created_by);
        $this->assertSame(ArticleStatus::Draft, $article->status);
        $this->assertNull($article->slug, 'A draft has no public URL yet.');
    }

    public function test_publishing_from_the_form_without_a_date_publishes_now(): void
    {
        $category = Category::factory()->create();

        Livewire::test(CreateArticle::class)
            ->fillForm([
                'title' => 'Live immediately',
                'category_id' => $category->id,
                'status' => ArticleStatus::Published->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $article = Article::firstWhere('title', 'Live immediately');

        $this->assertNotNull($article->published_at);
        $this->assertNotNull($article->slug);
        $this->assertSame(1, Article::published()->count());
    }

    public function test_scheduling_in_the_past_is_rejected(): void
    {
        $category = Category::factory()->create();

        Livewire::test(CreateArticle::class)
            ->fillForm([
                'title' => 'Backdated schedule',
                'category_id' => $category->id,
                'status' => ArticleStatus::Scheduled->value,
                'published_at' => now()->subDay(),
            ])
            ->call('create')
            ->assertHasFormErrors(['published_at']);
    }

    public function test_a_scheduled_article_needs_a_date(): void
    {
        $category = Category::factory()->create();

        Livewire::test(CreateArticle::class)
            ->fillForm([
                'title' => 'No date',
                'category_id' => $category->id,
                'status' => ArticleStatus::Scheduled->value,
                'published_at' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['published_at']);
    }

    public function test_the_edit_form_only_offers_legal_next_statuses(): void
    {
        $article = Article::factory()->published()->create();

        // Published may only go back to draft, never into the future queue.
        $this->assertSame(
            [ArticleStatus::Published, ArticleStatus::Draft],
            $article->status->reachableStatuses(),
        );
    }

    public function test_the_publish_action_takes_a_draft_live(): void
    {
        $article = Article::factory()->draft()->create();

        Livewire::test(EditArticle::class, ['record' => $article->getKey()])
            ->callAction('publish');

        $this->assertSame(ArticleStatus::Published, $article->fresh()->status);
        $this->assertNotNull($article->fresh()->slug);
    }

    public function test_the_take_down_action_retracts_a_published_article(): void
    {
        $article = Article::factory()->published()->create();

        Livewire::test(EditArticle::class, ['record' => $article->getKey()])
            ->callAction('revertToDraft');

        $this->assertSame(ArticleStatus::Draft, $article->fresh()->status);
    }

    public function test_the_schedule_action_queues_a_future_publication(): void
    {
        $article = Article::factory()->draft()->create();
        $at = now()->addDays(2)->startOfSecond();

        Livewire::test(EditArticle::class, ['record' => $article->getKey()])
            ->callAction('schedule', ['published_at' => $at->format('Y-m-d H:i:s')]);

        $article = $article->fresh();
        $this->assertSame(ArticleStatus::Scheduled, $article->status);
        $this->assertSame($at->format('Y-m-d H:i'), $article->published_at->format('Y-m-d H:i'));
    }

    public function test_the_publish_action_is_hidden_on_an_already_published_article(): void
    {
        $article = Article::factory()->published()->create();

        Livewire::test(EditArticle::class, ['record' => $article->getKey()])
            ->assertActionHidden('publish');
    }

    public function test_the_schedule_action_is_hidden_on_a_published_article(): void
    {
        $article = Article::factory()->published()->create();

        Livewire::test(EditArticle::class, ['record' => $article->getKey()])
            ->assertActionHidden('schedule');
    }

    public function test_the_table_can_be_filtered_to_overdue_articles(): void
    {
        $overdue = Article::factory()->create([
            'status' => ArticleStatus::Scheduled,
            'published_at' => now()->subMinute(),
        ]);
        $fine = Article::factory()->published()->create();

        Livewire::test(ListArticles::class)
            ->filterTable('due')
            ->assertCanSeeTableRecords([$overdue])
            ->assertCanNotSeeTableRecords([$fine]);
    }

    public function test_articles_are_globally_searchable_by_title(): void
    {
        $this->assertContains('title', ArticleResource::getGloballySearchableAttributes());
    }
}
