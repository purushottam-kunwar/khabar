<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoContentSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_the_exported_corpus(): void
    {
        $this->seed(DemoContentSeeder::class);

        $this->assertSame(10, Category::count());
        $this->assertSame(31, Article::count());
        $this->assertSame(31, Article::published()->count());
        $this->assertSame(1, Article::where('is_featured', true)->count());

        // "Latest" is a section, but nothing may be filed into it.
        $latest = Category::where('slug', 'latest')->sole();
        $this->assertTrue($latest->is_virtual);
        $this->assertSame(0, $latest->articles()->count());
    }

    public function test_it_preserves_the_urls_the_static_site_already_serves(): void
    {
        $this->seed(DemoContentSeeder::class);

        $this->assertDatabaseHas('articles', [
            'slug' => '2026/08/20/1787228160',
            'is_featured' => true,
        ]);

        $this->assertSame(31, Article::whereNotNull('slug')->count());
        $this->assertSame(31, Article::distinct()->count('slug'));
    }

    public function test_running_it_twice_updates_in_place_rather_than_duplicating(): void
    {
        $this->seed(DemoContentSeeder::class);
        $ids = Article::orderBy('slug')->pluck('id');

        $this->seed(DemoContentSeeder::class);

        $this->assertSame(31, Article::count());
        $this->assertSame(10, Category::count());
        $this->assertEquals($ids->all(), Article::orderBy('slug')->pluck('id')->all());
    }
}
