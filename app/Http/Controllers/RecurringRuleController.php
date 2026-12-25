<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecurringRuleRequest;
use App\Models\Category;
use App\Models\RecurringRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * R6 (F6): users define rules for allowance, rent, subscriptions and so on.
 * GenerateRecurringCommand creates the transactions every day.
 */
class RecurringRuleController extends Controller
{
    public function index(Request $request): View
    {
        return view('recurring.index', [
            'rules' => $request->user()->recurringRules()
                ->with(['account', 'category.parent'])->withCount('transactions')
                ->orderBy('next_run')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('recurring.form', $this->formData($request, new RecurringRule([
            'type' => 'expense',
            'frequency' => 'monthly',
            'next_run' => today(),
        ])));
    }

    public function store(RecurringRuleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['repeat_day'] = Carbon::parse($data['next_run'])->day;

        $rule = $request->user()->recurringRules()->create($data);

        return $this->saved($rule, 'Recurring entry added.');
    }

    public function edit(Request $request, RecurringRule $rule): View
    {
        $this->authorize('update', $rule);

        return view('recurring.form', $this->formData($request, $rule));
    }

    public function update(RecurringRuleRequest $request, RecurringRule $rule): RedirectResponse
    {
        $this->authorize('update', $rule);

        $data = $request->validated();
        $nextRun = Carbon::parse($data['next_run']);

        // Keep the original day (e.g. 31) unless the user picks another date.
        if (! $nextRun->isSameDay($rule->next_run)) {
            $data['repeat_day'] = $nextRun->day;
        }

        $rule->update($data);

        return $this->saved($rule, 'Recurring entry updated.');
    }

    /** Stops the rule. Transactions it already created stay in the history. */
    public function destroy(RecurringRule $rule): RedirectResponse
    {
        $this->authorize('delete', $rule);

        $rule->delete();

        return redirect()->route('recurring.index')->with('success', 'Recurring entry deleted. Transactions it already created were kept.');
    }

    /** The "Create due entries now" button, for when the scheduler is not running. */
    public function generate(Request $request): RedirectResponse
    {
        $created = $request->user()->recurringRules()->get()->sum(fn (RecurringRule $rule) => $rule->generateDue());

        return redirect()->route('recurring.index')
            ->with('success', $created > 0 ? "$created due ".str('entry')->plural($created).' created.' : 'Nothing is due right now.');
    }

    /** Entries that are already due are created at once, so the user sees the result. */
    private function saved(RecurringRule $rule, string $message): RedirectResponse
    {
        $created = $rule->generateDue();

        if ($created > 0) {
            $message .= " $created due ".str('transaction')->plural($created).' created.';
        }

        return redirect()->route('recurring.index')->with('success', $message);
    }

    private function formData(Request $request, RecurringRule $rule): array
    {
        return [
            'rule' => $rule,
            'accounts' => $request->user()->accounts()->orderBy('name')->get(),
            'categories' => Category::treeFor($request->user()),
        ];
    }
}
