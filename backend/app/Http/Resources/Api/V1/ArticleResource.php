<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A single article, body included.
 *
 * `body` is HTML, which is what the rich editor produces and what the reading
 * experience renders directly.
 *
 * @mixin Article
 */
class ArticleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'path' => $this->public_path,
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'body' => $this->body,
            'author' => $this->author,
            'image_url' => $this->image_url,
            'is_featured' => $this->is_featured,
            'published_at' => $this->published_at?->toIso8601String(),
            'category' => new CategoryResource($this->whenLoaded('category')),

            // Only ever anything but "published" on the preview endpoint, which
            // is authenticated — a public reader cannot see unpublished work.
            'status' => $this->status->value,
        ];
    }
}
