<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Admin form for the categories every user sees (R20). */
class DefaultCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the "admin" middleware protects the routes
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('categories')
                ->whereNull('user_id')
                ->where('type', $this->string('type')->value())
                ->where('parent_id', $this->input('parent_id'))
                ->ignore($this->route('category'))],
            'type' => ['required', 'string', Rule::in(Category::TYPES)],
            'parent_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'There is already a default category with this name.'];
    }

    /** The parent must be a top-level default category of the same type. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || ! $this->filled('parent_id')) {
                    return;
                }

                $parent = Category::whereNull('user_id')->whereNull('parent_id')->find($this->input('parent_id'));
                $current = $this->route('category');

                if (! $parent || $parent->id === $current?->id) {
                    $validator->errors()->add('parent_id', 'Choose a valid top-level default category as the parent.');
                } elseif ($parent->type !== $this->input('type')) {
                    $validator->errors()->add('parent_id', 'The parent must be an '.$this->input('type').' category too.');
                } elseif ($current?->children()->exists()) {
                    $validator->errors()->add('parent_id', 'A category with subcategories cannot become a subcategory. Users may have added their own subcategories to it.');
                }
            },
        ];
    }
}
