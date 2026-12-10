<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership is checked by CategoryPolicy in the controller
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'type' => ['required', Rule::in(Category::TYPES)],
            'parent_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * A parent must be a top-level category the user can see, with the same type.
     * Only two levels are allowed (category › subcategory).
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->filled('parent_id')) {
                    return;
                }

                $parent = Category::visibleTo($this->user())->find($this->input('parent_id'));
                $current = $this->route('category');

                if (! $parent || $parent->parent_id !== null) {
                    $validator->errors()->add('parent_id', 'Choose a valid top-level category as the parent.');
                } elseif ($parent->type !== $this->input('type')) {
                    $validator->errors()->add('parent_id', 'The parent must be an '.$this->input('type').' category too.');
                } elseif ($current && ($parent->id === $current->id || $current->children()->exists())) {
                    $validator->errors()->add('parent_id', 'A category with subcategories cannot become a subcategory.');
                }
            },
        ];
    }
}
