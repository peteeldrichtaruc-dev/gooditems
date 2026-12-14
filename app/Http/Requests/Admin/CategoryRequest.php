<?php

namespace App\Http\Requests\Admin;

use App\Enums\CategoryIcon;
use App\Http\Requests\Storefront\StoreApplicationRequest;
use App\Models\Category;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Create (POST) or edit (PUT) a category. Categories are one level deep. */
class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category instanceof Category
            ? $this->user()->can('update', $category)
            : $this->user()->can('create', Category::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => is_string($this->slug) ? strtolower(trim($this->slug)) : $this->slug,
            'parent_id' => $this->parent_id ?: null,
            'icon' => $this->icon ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Category|null $category */
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:60'],
            'slug' => [
                'required', 'string', 'min:2', 'max:60', 'regex:'.StoreApplicationRequest::SLUG_PATTERN,
                Rule::unique('categories', 'slug')->ignore($category?->id),
            ],
            'parent_id' => [
                'nullable', 'integer',
                // The parent must be top-level, and not this category itself.
                Rule::exists('categories', 'id')->whereNull('parent_id'),
                Rule::notIn(array_filter([$category?->id])),
                function (string $attribute, mixed $value, Closure $fail) use ($category) {
                    if ($value && $category?->children()->exists()) {
                        $fail('This category has its own subcategories, so it can’t go under another one. Move them first.');
                    }
                },
            ],
            'blurb' => ['nullable', 'string', 'max:80'],
            'icon' => ['nullable', Rule::enum(CategoryIcon::class)],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=400,min_height=400'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Enter a name for the category.',
            'name.max' => 'Keep the name to 60 characters or fewer.',
            'slug.required' => 'Choose a web address for the category.',
            'slug.regex' => 'Use only lowercase letters, numbers and single hyphens, like coffee-pantry.',
            'slug.unique' => 'Another category has this web address. Try a more specific one.',
            'slug.min' => 'Make the web address at least 2 characters.',
            'parent_id.exists' => 'Choose a top-level category as the parent. Categories go one level deep.',
            'parent_id.not_in' => 'A category can’t be its own parent.',
            'blurb.max' => 'Keep the short description to 80 characters or fewer.',
            'icon.enum' => 'Choose one of the icons in the list.',
            'image.image' => 'The image must be a JPG, PNG or WebP file.',
            'image.mimes' => 'The image must be a JPG, PNG or WebP file.',
            'image.max' => 'The image is over 2 MB. Save a smaller copy and try again.',
            'image.dimensions' => 'The image needs to be at least 400 × 400 pixels.',
        ];
    }
}
