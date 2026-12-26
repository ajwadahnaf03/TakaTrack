<?php

namespace App\Http\Requests;

use App\Models\DebtLoan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DebtLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        // A new loan is always allowed. An existing one must belong to the user.
        return ! $this->route('loan') || $this->user()->can('update', $this->route('loan'));
    }

    public function rules(): array
    {
        return [
            'person_name' => ['required', 'string', 'max:100'],
            'direction' => ['required', Rule::in(array_keys(DebtLoan::DIRECTIONS))],
            'principal' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'due_date' => ['nullable', 'date', 'after_or_equal:'.today()->subYears(10)->toDateString(), 'before_or_equal:'.today()->addYears(20)->toDateString()],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** When editing, the amount cannot be less than what was already repaid. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $loan = $this->route('loan');

                if ($loan && $validator->errors()->isEmpty() && (float) $this->input('principal') < $loan->repaid()) {
                    $validator->errors()->add('principal', '৳'.number_format($loan->repaid(), 2).' is already repaid, so the amount cannot be less than that.');
                }
            },
        ];
    }
}
