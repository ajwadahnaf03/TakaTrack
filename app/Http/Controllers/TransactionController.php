<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * R3 (F3): users add, view, edit and delete income and expense entries.
 * Full search and filtering (R5) extends index() later.
 */
class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $month = $request->query('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = now()->format('Y-m');
        }

        $base = $request->user()->transactions()->forMonth($month);

        return view('transactions.index', [
            'month' => $month,
            'transactions' => (clone $base)->with(['account', 'category.parent'])
                ->latest('date')->latest('id')->paginate(20)->withQueryString(),
            'income' => (clone $base)->where('type', 'income')->sum('amount'),
            'expense' => (clone $base)->where('type', 'expense')->sum('amount'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('transactions.form', $this->formData($request, new Transaction([
            'type' => $request->query('type', 'expense'),
            'date' => now(),
        ])));
    }

    public function store(TransactionRequest $request): RedirectResponse
    {
        $request->user()->transactions()->create($request->validated());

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

    public function update(TransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('update', $transaction);

        $transaction->update($request->validated());

        return redirect()->route('transactions.index', ['month' => $transaction->date->format('Y-m')])->with('success', 'Transaction updated.');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $this->authorize('delete', $transaction);

        $transaction->delete();

        return back()->with('success', 'Transaction deleted.');
    }

    private function formData(Request $request, Transaction $transaction): array
    {
        $categories = Category::visibleTo($request->user())
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->visibleTo($request->user())->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->groupBy('type');

        return [
            'transaction' => $transaction,
            'accounts' => $request->user()->accounts()->orderBy('name')->get(),
            'categories' => $categories,
        ];
    }
}
