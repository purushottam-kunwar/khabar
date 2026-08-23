<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'nepali_title' => $this->nepali_title,
            'description' => $this->description,
            // "Latest" is a view over every article rather than a bucket, so a
            // client must not offer it as a destination when filing content.
            'is_virtual' => $this->is_virtual,
            'sort_order' => $this->sort_order,
            'articles_count' => $this->whenCounted('articles'),
        ];
    }
}
