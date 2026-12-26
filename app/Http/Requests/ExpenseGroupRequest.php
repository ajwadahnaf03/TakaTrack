<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExpenseGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // checked by ExpenseGroupPolicy in the controller
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:100']];
    }
}
