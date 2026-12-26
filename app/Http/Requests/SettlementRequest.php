<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettlementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('group')); // members only, see ExpenseGroupPolicy
    }

    public function rules(): array
    {
        $member = Rule::exists('group_members', 'id')->where('group_id', $this->route('group')->id)->whereNull('left_at');

        return [
            'from_member_id' => ['required', 'integer', $member],
            'to_member_id' => ['required', 'integer', 'different:from_member_id', $member],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return ['to_member_id.different' => 'Choose two different members.'];
    }
}
