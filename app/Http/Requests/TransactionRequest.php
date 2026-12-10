<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership is checked by TransactionPolicy in the controller
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Transaction::TYPES)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'date' => ['required', 'date', 'before_or_equal:'.now()->addYear()->toDateString()],
            'account_id' => [
                'required',
                Rule::exists('accounts', 'id')->where('user_id', $this->user()->id),
            ],
            'category_id' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** The category must be visible to the user and match the income/expense type. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $category = Category::visibleTo($this->user())->find($this->input('category_id'));

                if (! $category) {
                    $validator->errors()->add('category_id', 'Choose a valid category.');
                } elseif ($category->type !== $this->input('type')) {
                    $validator->errors()->add('category_id', 'This category is for '.$category->type.', not '.$this->input('type').'.');
                }
            },
        ];
    }
}
