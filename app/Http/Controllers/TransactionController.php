<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\BudgetMonitorService;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * R3 (F3): users add, view, edit and delete income and expense entries.
 * R5 (F5): index() also searches, filters and sorts them.
 */
class TransactionController extends Controller
{
    /** Sort choices of the filter form: value => [column, direction]. */
    private const SORTS = [
        'newest' => ['date', 'desc'],
        'oldest' => ['date', 'asc'],
        'highest' => ['amount', 'desc'],
        'lowest' => ['amount', 'asc'],
    ];

    /**
     * Without filters the page shows one month. As soon as a filter is used it searches
     * every month, limited only by the dates the user picks.
     */
    public function index(Request $request): View
    {
        $month = $request->query('month');
        if (! is_string($month) || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = now()->format('Y-m');
        }

        $validator = $this->filterValidator($request);
        // Wrong filters are left out of the search and explained on the page.
        $filters = array_filter($validator->valid(), fn ($value) => filled($value));

        $sort = $filters['sort'] ?? 'newest';
        unset($filters['sort']);
        $searching = $filters !== [];

        $base = $request->user()->transactions();
        $searching ? $base->search($filters) : $base->forMonth($month);

        [$column, $direction] = self::SORTS[$sort];

        return view('transactions.index', [
            'month' => $month,
            'searching' => $searching,
            'sort' => $sort,
            'input' => $validator->getData(), // what the user typed, to refill the form
            'accounts' => $request->user()->accounts()->orderBy('name')->get(),
            'categories' => Category::treeFor($request->user()),
            'transactions' => (clone $base)->with(['account', 'category.parent'])
                ->orderBy($column, $direction)->orderBy('id', $direction)->paginate(20)->withQueryString(),
            'income' => (clone $base)->where('type', 'income')->sum('amount'),
            'expense' => (clone $base)->where('type', 'expense')->sum('amount'),
        ])->withErrors($validator);
    }

    public function create(Request $request): View
    {
        return view('transactions.form', $this->formData($request, new Transaction([
            'type' => $request->query('type', 'expense'),
            'date' => now(),
        ])));
    }

    public function store(TransactionRequest $request, BudgetMonitorService $monitor): RedirectResponse
    {
        $transaction = $request->user()->transactions()->create($request->validated());
        $request->session()->flash('warning', $monitor->warningFor($transaction)); // R8

        if ($request->boolean('add_another')) {
            return redirect()->route('transactions.create', ['type' => $request->input('type')])->with('success', 'Saved. Add the next one.');
        }

        return redirect()->route('transactions.index')->with('success', ucfirst($request->input('type')).' recorded.');
    }

    public function edit(Request $request, Transaction $transaction): View
    {
        $this->authorize('update', $transaction);

        return view('transactions.form', $this->formData($request, $transaction));
    }

    public function update(TransactionRequest $request, Transaction $transaction, BudgetMonitorService $monitor): RedirectResponse
    {
        $this->authorize('update', $transaction);

        $transaction->update($request->validated());
        $request->session()->flash('warning', $monitor->warningFor($transaction)); // R8

        return redirect()->route('transactions.index', ['month' => $transaction->date->format('Y-m')])->with('success', 'Transaction updated.');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $this->authorize('delete', $transaction);

        $transaction->delete();

        return back()->with('success', 'Transaction deleted.');
    }

    private function filterValidator(Request $request): ValidatorContract
    {
        $input = array_filter(
            $request->only(['from', 'to', 'type', 'account_id', 'category_id', 'min', 'max', 'q', 'sort']),
            'is_string'
        );

        return Validator::make($input, [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...(isset($input['from']) ? ['after_or_equal:from'] : [])],
            'type' => ['nullable', Rule::in(Transaction::TYPES)],
            'account_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'min' => ['nullable', 'numeric', 'min:0'],
            'max' => ['nullable', 'numeric', 'min:0', ...(isset($input['min']) ? ['gte:min'] : [])],
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
        ], [
            'to.after_or_equal' => 'The end date must be after the start date.',
            'max.gte' => 'The highest amount must be more than the lowest.',
        ]);
    }

    private function formData(Request $request, Transaction $transaction): array
    {
        return [
            'transaction' => $transaction,
            'accounts' => $request->user()->accounts()->orderBy('name')->get(),
            'categories' => Category::treeFor($request->user()),
        ];
    }
}
