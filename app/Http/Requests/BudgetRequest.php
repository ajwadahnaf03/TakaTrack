<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership is checked by BudgetPolicy in the controller
    }

    public function rules(): array
    {
        return [
            'month' => ['required', 'date_format:Y-m'],
            'category_id' => [
                'required',
                'integer',
                // One budget per category and month.
                Rule::unique('budgets')
                    ->where('user_id', $this->user()->id)
                    ->where('month', $this->input('month'))
                    ->ignore($this->route('budget')),
            ],
            'limit_amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
        ];
    }

    public function messages(): array
    {
        return ['category_id.unique' => 'This category already has a budget for that month. Edit that one instead.'];
    }

    public function attributes(): array
    {
        return ['limit_amount' => 'limit'];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $category = Category::visibleTo($this->user())->find($this->integer('category_id'));

                if ($category?->type !== 'expense') {
                    $validator->errors()->add('category_id', 'Choose an expense category.');
                }
            },
        ];
    }
}
