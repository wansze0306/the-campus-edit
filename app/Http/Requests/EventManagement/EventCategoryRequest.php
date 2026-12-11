<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace App\Http\Requests\EventManagement;

use App\Models\EventCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Used for both creating (no route model) and updating a category.
 */
class EventCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category instanceof EventCategory
            ? $this->user()->can('update', $category)
            : $this->user()->can('create', EventCategory::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => Str::squish((string) $this->input('name')),
            'slug' => Str::slug((string) $this->input('name')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $ignoreId = $this->route('category')?->id;

        return [
            'name' => ['required', 'string', 'min:3', 'max:80', Rule::unique('event_categories', 'name')->ignore($ignoreId)],
            'slug' => ['required', Rule::unique('event_categories', 'slug')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => 'A category with a very similar name already exists.',
            'slug.required' => 'The category name must contain letters or numbers.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function categoryData(): array
    {
        return $this->safe()->only(['name', 'description', 'is_active']);
    }
}
