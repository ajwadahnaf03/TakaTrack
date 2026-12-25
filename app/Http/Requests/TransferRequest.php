<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // both accounts must belong to the user, see rules()
    }

    public function rules(): array
    {
        $ownAccount = Rule::exists('accounts', 'id')->where('user_id', $this->user()->id);

        return [
            'from_account_id' => ['required', 'integer', $ownAccount],
            'to_account_id' => ['required', 'integer', 'different:from_account_id', $ownAccount],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['to_account_id.different' => 'Choose two different accounts.'];
    }

    /** The source account must hold enough money. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $from = $this->user()->accounts()->find($this->input('from_account_id'));

                if ((float) $this->input('amount') > $from->currentBalance()) {
                    $validator->errors()->add('amount', $from->name.' only has ৳'.number_format($from->currentBalance(), 2).'.');
                }
            },
        ];
    }
}
