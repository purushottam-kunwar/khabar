<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    /** Every section, in navigation order, including the virtual ones. */
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::ordered()
            ->withCount(['articles' => fn ($query) => $query->published()])
            ->get();

        return CategoryResource::collection($this->countVirtualSections($categories));
    }

    public function show(string $slug): CategoryResource
    {
        $category = Category::where('slug', $slug)
            ->withCount(['articles' => fn ($query) => $query->published()])
            ->firstOrFail();

        return new CategoryResource(
            $this->countVirtualSections(new Collection([$category]))->first(),
        );
    }

    /**
     * Report what a virtual section actually shows.
     *
     * Nothing is filed into "Latest", so its relation count is zero — but it is
     * a view over every published article, and a client rendering "0 articles"
     * next to a section listing all of them would be lying. Count the feed it
     * stands for instead.
     *
     * @param  Collection<int, Category>  $categories
     * @return Collection<int, Category>
     */
    private function countVirtualSections(Collection $categories): Collection
    {
        if ($categories->doesntContain->is_virtual) {
            return $categories;
        }

        $published = Article::published()->count();

        return $categories->each(function (Category $category) use ($published): void {
            if ($category->is_virtual) {
                $category->articles_count = $published;
            }
        });
    }
}
