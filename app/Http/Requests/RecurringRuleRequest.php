<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Models\RecurringRule;
use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RecurringRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership is checked by RecurringRulePolicy in the controller
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Transaction::TYPES)],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $this->user()->id)],
            'category_id' => ['required', 'integer'],
            'frequency' => ['required', Rule::in(array_keys(RecurringRule::FREQUENCIES))],
            // Up to one year back, so a rule can fill in entries the user missed.
            'next_run' => ['required', 'date', 'after_or_equal:'.today()->subYear()->toDateString(), 'before_or_equal:'.today()->addYears(5)->toDateString()],
            'end_date' => ['nullable', 'date', 'after_or_equal:next_run'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['next_run' => 'next date'];
    }

    /** The category must be visible to the user and match the income/expense type. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $category = Category::visibleTo($this->user())->find($this->integer('category_id'));

                if (! $category || $category->type !== $this->input('type')) {
                    $validator->errors()->add('category_id', 'Choose a category that matches the type.');
                }
            },
        ];
    }
}
