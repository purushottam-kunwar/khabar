<?php

namespace Tests\Feature;

use App\Models\Article;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Two conventions share the `image_path` column: root-relative paths from the
 * phase 2 import, and disk paths from admin uploads. These pin down which is
 * which, because the public API reads `image_url` directly.
 *
 * They are served by different applications — imported statics by the frontend,
 * uploads by this one — but both must come back as absolute URLs, so a consumer
 * that is not the frontend can still resolve them.
 */
class ArticleMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_imported_asset_resolves_against_the_public_site(): void
    {
        $article = Article::factory()->create(['image_path' => '/images/national-1.svg']);

        $this->assertSame(
            config('khabar.site_url').'/images/national-1.svg',
            $article->image_url,
        );
        $this->assertFalse($article->hasManagedImage());
    }

    public function test_a_trailing_slash_on_the_site_url_does_not_double_up(): void
    {
        config(['khabar.site_url' => 'https://khabar.test/']);

        $article = Article::factory()->create(['image_path' => '/images/national-1.svg']);

        $this->assertSame('https://khabar.test/images/national-1.svg', $article->image_url);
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

    public function test_every_imported_article_resolves_to_an_absolute_url_after_the_seed(): void
    {
        $this->seed(DemoContentSeeder::class);

        $withImages = Article::whereNotNull('image_path')->get();

        $this->assertGreaterThan(0, $withImages->count());

        foreach ($withImages as $article) {
            $this->assertStringStartsWith('http', $article->image_url);
            $this->assertStringContainsString('/images/', $article->image_url);
        }
    }
}
