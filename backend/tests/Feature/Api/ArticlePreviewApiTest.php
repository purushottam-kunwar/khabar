<?php

namespace Tests\Feature\Api;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The preview endpoint is the only way unpublished work leaves the building,
 * so these pin down both halves: that it works for the newsroom, and that it
 * refuses everyone else.
 */
class ArticlePreviewApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_token_holder_can_preview_a_draft(): void
    {
        $draft = Article::factory()->draft()->create();

        Sanctum::actingAs(User::factory()->create(), ['articles:preview']);

        $this->getJson("/api/v1/preview/articles/{$draft->id}")
            ->assertOk()
            ->assertJsonPath('data.title', $draft->title)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.body', $draft->body);
    }

    public function test_a_draft_is_previewable_by_id_because_it_has_no_slug(): void
    {
        $draft = Article::factory()->draft()->create();

        // This is why preview is keyed by id: there is no public address yet.
        $this->assertNull($draft->slug);

        Sanctum::actingAs(User::factory()->create(), ['articles:preview']);

        $this->getJson("/api/v1/preview/articles/{$draft->id}")
            ->assertOk()
            ->assertJsonPath('data.slug', null)
            ->assertJsonPath('data.path', null);
    }

    public function test_scheduled_work_can_be_previewed_before_it_is_due(): void
    {
        $scheduled = Article::factory()->scheduled()->create();

        Sanctum::actingAs(User::factory()->create(), ['articles:preview']);

        $this->getJson("/api/v1/preview/articles/{$scheduled->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'scheduled');
    }

    public function test_an_anonymous_request_is_refused(): void
    {
        $draft = Article::factory()->draft()->create();

        $this->getJson("/api/v1/preview/articles/{$draft->id}")
            ->assertUnauthorized();
    }

    public function test_an_anonymous_browser_request_gets_401_rather_than_a_redirect_crash(): void
    {
        $draft = Article::factory()->draft()->create();

        // No Accept header. Laravel's default guest redirect points at a `login`
        // route this app does not have, which would otherwise be a 500.
        $this->get("/api/v1/preview/articles/{$draft->id}")
            ->assertUnauthorized();
    }

    public function test_a_token_without_the_preview_ability_is_refused(): void
    {
        $draft = Article::factory()->draft()->create();

        Sanctum::actingAs(User::factory()->create(), ['something:else']);

        $this->getJson("/api/v1/preview/articles/{$draft->id}")
            ->assertForbidden();
    }

    public function test_the_public_feed_never_exposes_what_preview_can_reach(): void
    {
        $draft = Article::factory()->draft()->create();
        $scheduled = Article::factory()->scheduled()->create();

        $this->getJson('/api/v1/articles')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->getJson("/api/v1/articles/{$scheduled->slug}")->assertNotFound();
        $this->assertNull($draft->slug);
    }
}
