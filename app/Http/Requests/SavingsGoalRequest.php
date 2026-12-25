<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavingsGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ownership is checked by SavingsGoalPolicy in the controller
    }

    public function rules(): array
    {
        // An old goal can still be edited after its date has passed, as long as the date stays the same.
        $oldDate = $this->route('goal')?->target_date?->toDateString();
        $dateRules = ['nullable', 'date'];
        if ($this->input('target_date') !== $oldDate) {
            $dateRules[] = 'after:today';
        }

        return [
            'title' => ['required', 'string', 'max:100'],
            'target_amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'target_date' => $dateRules,
        ];
    }
}
