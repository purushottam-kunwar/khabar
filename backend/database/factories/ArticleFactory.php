<?php

namespace Database\Factories;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Article> */
class ArticleFactory extends Factory
{
    protected $model = Article::class;

    public function definition(): array
    {
        $paragraphs = fake()->paragraphs(3);

        return [
            'category_id' => Category::factory(),
            'created_by' => null,
            'title' => rtrim(fake()->sentence(6), '.'),
            'excerpt' => fake()->sentence(14),
            'body' => collect($paragraphs)->map(fn ($p) => "<p>{$p}</p>")->implode("\n"),
            'author' => fake()->name(),
            'image_path' => null,
            'is_featured' => false,
            'status' => ArticleStatus::Published,
            'published_at' => fake()->dateTimeBetween('-6 months', 'now'),
        ];
    }

    public function draft(): static
    {
        // A draft has no publish date, so it never gets a slug stamped.
        return $this->state(fn () => [
            'status' => ArticleStatus::Draft,
            'published_at' => null,
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn () => [
            'status' => ArticleStatus::Scheduled,
            'published_at' => now()->addDays(fake()->numberBetween(1, 14)),
        ]);
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => ArticleStatus::Published,
            'published_at' => now()->subDays(fake()->numberBetween(0, 60)),
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn () => ['is_featured' => true]);
    }
}
