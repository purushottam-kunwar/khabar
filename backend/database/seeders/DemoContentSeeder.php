<?php

namespace Database\Seeders;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Imports the demo corpus that previously lived in the frontend as a hardcoded
 * TypeScript module (frontend/src/lib/news.ts).
 *
 * Regenerate the JSON with `npm run export:content` in frontend/. Slugs come
 * from that export rather than being re-derived here, so every article keeps
 * the URL it already had on the static site.
 *
 * Keyed on slug throughout, so running this repeatedly updates in place.
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/content.json');

        if (! is_file($path)) {
            throw new RuntimeException(
                "Missing {$path}. Run `npm run export:content` in frontend/ first."
            );
        }

        $data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        foreach ($data['categories'] as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'title' => $category['title'],
                    'nepali_title' => $category['nepali_title'],
                    'description' => $category['description'],
                    'is_virtual' => $category['is_virtual'],
                    'sort_order' => $category['sort_order'],
                ],
            );
        }

        $categoryIds = Category::pluck('id', 'slug');

        foreach ($data['articles'] as $article) {
            $categoryId = $categoryIds[$article['category_slug']] ?? null;

            if ($categoryId === null) {
                throw new RuntimeException(
                    "Article {$article['slug']} references unknown category '{$article['category_slug']}'."
                );
            }

            Article::updateOrCreate(
                ['slug' => $article['slug']],
                [
                    'category_id' => $categoryId,
                    'title' => $article['title'],
                    'excerpt' => $article['excerpt'],
                    'body' => $article['body'],
                    'author' => $article['author'],
                    'image_path' => $article['image_path'],
                    'is_featured' => $article['is_featured'],
                    'status' => ArticleStatus::Published,
                    'published_at' => $article['published_at'],
                ],
            );
        }

        $this->command?->info(sprintf(
            'Imported %d categories and %d articles.',
            count($data['categories']),
            count($data['articles']),
        ));
    }
}
