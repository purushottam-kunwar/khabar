<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ArticleIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Section slug. "latest" is accepted and means "every section",
            // matching the virtual category the public site navigates to.
            'category' => ['sometimes', 'string', 'max:255'],

            'featured' => ['sometimes', 'boolean'],

            // Drop one article from the results — how a story asks for its own
            // "related stories" without listing itself.
            'exclude' => ['sometimes', 'string', 'max:255'],

            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
