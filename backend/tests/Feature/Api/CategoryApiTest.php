<?php

namespace Tests\Feature\Api;

use App\Models\Article;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sections_are_listed_in_navigation_order(): void
    {
        Category::factory()->create(['slug' => 'second', 'sort_order' => 20]);
        Category::factory()->create(['slug' => 'first', 'sort_order' => 10]);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'first')
            ->assertJsonPath('data.1.slug', 'second');
    }

    public function test_a_section_reports_how_many_published_articles_it_holds(): void
    {
        $category = Category::factory()->create(['slug' => 'national']);
        Article::factory()->published()->for($category)->count(2)->create();
        Article::factory()->draft()->for($category)->create();

        $this->getJson('/api/v1/categories/national')
            ->assertOk()
            ->assertJsonPath('data.articles_count', 2);
    }

    public function test_a_virtual_section_reports_the_feed_it_stands_for(): void
    {
        Category::factory()->virtual()->create(['slug' => 'latest', 'sort_order' => 0]);
        $national = Category::factory()->create(['slug' => 'national', 'sort_order' => 10]);
        Article::factory()->published()->for($national)->count(3)->create();

        // Nothing is filed into "Latest", but it shows everything — reporting
        // zero next to a section listing three articles would be a lie.
        $this->getJson('/api/v1/categories/latest')
            ->assertOk()
            ->assertJsonPath('data.is_virtual', true)
            ->assertJsonPath('data.articles_count', 3);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('data.0.articles_count', 3)
            ->assertJsonPath('data.1.articles_count', 3);
    }

    public function test_a_missing_section_returns_json_404(): void
    {
        $this->getJson('/api/v1/categories/nope')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_a_section_carries_the_labels_the_public_site_renders(): void
    {
        Category::factory()->create([
            'slug' => 'national',
            'title' => 'National',
            'nepali_title' => 'राष्ट्रिय',
            'description' => 'देशभरका मुख्य समाचार।',
        ]);

        $this->getJson('/api/v1/categories/national')
            ->assertOk()
            ->assertJsonPath('data.title', 'National')
            ->assertJsonPath('data.nepali_title', 'राष्ट्रिय')
            ->assertJsonPath('data.description', 'देशभरका मुख्य समाचार।');
    }
}
