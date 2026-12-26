<?php

namespace App\Http\Requests;

use App\Models\SharedExpense;
use App\Services\SplitCalculator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The form sends one of these, depending on split_type:
 * participants[] (member ids), exact[member id] = taka, percent[member id] = %.
 */
class SharedExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('group')); // members only, see ExpenseGroupPolicy
    }

    public function rules(): array
    {
        $type = $this->input('split_type');

        return [
            'title' => ['required', 'string', 'max:100'],
            'total_amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'paid_by_member_id' => ['required', 'integer', Rule::in($this->memberIds())],
            'split_type' => ['required', Rule::in(array_keys(SharedExpense::SPLIT_TYPES))],
            'participants' => [Rule::excludeIf($type !== 'equal'), 'required', 'array'],
            'participants.*' => ['integer', 'distinct', Rule::in($this->memberIds())],
            'exact' => [Rule::excludeIf($type !== 'exact'), 'required', 'array'],
            'exact.*' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999'],
            'percent' => [Rule::excludeIf($type !== 'percent'), 'required', 'array'],
            'percent.*' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'participants.required' => 'Choose at least one member to split with.',
            'paid_by_member_id.in' => 'Choose a member of this group.',
            'participants.*.in' => 'Choose only members of this group.',
        ];
    }

    public function attributes(): array
    {
        return ['total_amount' => 'amount', 'exact.*' => 'share', 'percent.*' => 'percentage'];
    }

    /** Exact amounts must add up to the total, and percentages to 100. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $type = $this->input('split_type');
                if ($validator->errors()->isNotEmpty() || $type === 'equal') {
                    return;
                }

                $values = $this->filledValues($type);
                if (array_diff(array_keys($values), $this->memberIds()) !== []) {
                    $validator->errors()->add('split', 'Choose only members of this group.');

                    return;
                }

                $sum = array_sum(array_map(SplitCalculator::toPaisa(...), $values));
                $wanted = $type === 'exact' ? SplitCalculator::toPaisa($this->input('total_amount')) : 100 * 100;

                if ($sum !== $wanted) {
                    $validator->errors()->add('split', $type === 'exact'
                        ? 'The shares add up to ৳'.number_format($sum / 100, 2).', but the expense is ৳'.number_format($wanted / 100, 2).'.'
                        : 'The percentages add up to '.($sum / 100).'%. They must add up to 100%.');
                }
            },
        ];
    }

    /** The fields of the expense itself, without the shares. */
    public function expenseData(): array
    {
        return $this->safe()->only(['title', 'total_amount', 'date', 'paid_by_member_id', 'split_type']);
    }

    /** @return array<int, array{share_amount: float, percent: ?float}> member id => share */
    public function shares(SplitCalculator $calculator): array
    {
        $total = (float) $this->validated('total_amount');

        return match ($this->validated('split_type')) {
            'equal' => $calculator->equal($total, array_map('intval', $this->validated('participants'))),
            'exact' => $calculator->exact($this->filledValues('exact')),
            'percent' => $calculator->percent($total, $this->filledValues('percent')),
        };
    }

    /** Empty and zero values are left out: that member has no share in this expense. */
    private function filledValues(string $type): array
    {
        return array_map('floatval', array_filter($this->input($type, []), fn ($value) => (float) $value > 0));
    }

    /** @return int[] */
    private function memberIds(): array
    {
        return $this->route('group')->activeMembers()->pluck('id')->all();
    }
}
