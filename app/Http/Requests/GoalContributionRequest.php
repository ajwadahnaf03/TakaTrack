<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GoalContributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership of the goal is checked by SavingsGoalPolicy in the controller
    }

    public function rules(): array
    {
        return [
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $this->user()->id)],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    /** The account must hold enough money. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $account = $this->user()->accounts()->find($this->input('account_id'));

                if ((float) $this->input('amount') > $account->currentBalance()) {
                    $validator->errors()->add('amount', $account->name.' only has ৳'.number_format($account->currentBalance(), 2).'.');
                }
            },
        ];
    }
}
