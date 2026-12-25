<?php

namespace App\Http\Requests;

use App\Models\Bill;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership is checked by BillPolicy in the controller
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'category_id' => ['required', 'integer'],
            'due_date' => ['required', 'date', 'after_or_equal:'.today()->subYear()->toDateString(), 'before_or_equal:'.today()->addYears(5)->toDateString()],
            'repeat' => ['required', Rule::in(array_keys(Bill::REPEATS))],
        ];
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
