<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An article without its body, for listings.
 *
 * Bodies are the bulk of the payload and no listing renders them, so a feed of
 * 20 articles does not ship 20 full stories.
 *
 * @mixin Article
 */
class ArticleSummaryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'path' => $this->public_path,
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'author' => $this->author,
            'image_url' => $this->image_url,
            'is_featured' => $this->is_featured,
            'published_at' => $this->published_at?->toIso8601String(),
            'category' => new CategoryResource($this->whenLoaded('category')),
        ];
    }
}
