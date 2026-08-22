<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $title = fake()->unique()->words(2, true);

        return [
            'slug' => Str::slug($title),
            'title' => Str::title($title),
            'nepali_title' => null,
            'description' => fake()->sentence(),
            'is_virtual' => false,
            'sort_order' => fake()->numberBetween(0, 50),
        ];
    }

    public function virtual(): static
    {
        return $this->state(fn () => ['is_virtual' => true]);
    }
}
