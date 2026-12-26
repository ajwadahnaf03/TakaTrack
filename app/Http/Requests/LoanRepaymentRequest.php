<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoanRepaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership of the loan is checked by DebtLoanPolicy in the controller
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }
}
