<?php

namespace Tests\Feature;

use App\Models\Article;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Two conventions share the `image_path` column: root-relative URLs from the
 * phase 2 import, and disk paths from admin uploads. These pin down which is
 * which, because the public API in phase 4 will read `image_url` directly.
 *
 * The two resolve against different origins on purpose — imported statics are
 * served by the frontend, uploads by this app — so one comes back relative and
 * the other absolute.
 */
class ArticleMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_imported_frontend_asset_is_used_as_is(): void
    {
        $article = Article::factory()->create(['image_path' => '/images/national-1.svg']);

        $this->assertSame('/images/national-1.svg', $article->image_url);
        $this->assertFalse($article->hasManagedImage());
    }

    public function test_an_uploaded_image_resolves_to_an_absolute_storage_url(): void
    {
        $article = Article::factory()->create([
            'image_path' => 'images/articles/lead.jpg',
        ]);

        // Absolute, because uploads are served by this app rather than by the
        // frontend that serves the imported statics.
        $this->assertSame(
            config('app.url').'/storage/images/articles/lead.jpg',
            $article->image_url,
        );
        $this->assertTrue($article->hasManagedImage());
    }

    public function test_an_absolute_url_is_left_alone(): void
    {
        $article = Article::factory()->create([
            'image_path' => 'https://cdn.example.com/lead.jpg',
        ]);

        $this->assertSame('https://cdn.example.com/lead.jpg', $article->image_url);
        $this->assertFalse($article->hasManagedImage());
    }

    public function test_an_article_without_an_image_has_no_url(): void
    {
        $article = Article::factory()->create(['image_path' => null]);

        $this->assertNull($article->image_url);
        $this->assertFalse($article->hasManagedImage());
    }

    public function test_every_imported_article_still_resolves_after_the_seed(): void
    {
        $this->seed(DemoContentSeeder::class);

        $withImages = Article::whereNotNull('image_path')->get();

        $this->assertGreaterThan(0, $withImages->count());

        foreach ($withImages as $article) {
            $this->assertStringStartsWith('/images/', $article->image_url);
        }
    }
}
