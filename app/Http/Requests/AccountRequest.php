<?php

namespace App\Http\Requests;

use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership is checked by AccountPolicy in the controller
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'type' => ['required', Rule::in(array_keys(Account::TYPES))],
            'opening_balance' => ['required', 'numeric', 'min:-99999999', 'max:99999999'],
        ];
    }
}
