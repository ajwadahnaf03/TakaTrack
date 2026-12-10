<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/** Home page after login: this month's totals, account balances and recent entries. */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $month = now()->format('Y-m');

        $accounts = $user->accounts()
            ->withSum(['transactions as income_sum' => fn ($q) => $q->where('type', 'income')], 'amount')
            ->withSum(['transactions as expense_sum' => fn ($q) => $q->where('type', 'expense')], 'amount')
            ->withSum('transfersIn as transfers_in_sum', 'amount')
            ->withSum('transfersOut as transfers_out_sum', 'amount')
            ->orderBy('name')
            ->get();

        $income = $user->transactions()->forMonth($month)->where('type', 'income')->sum('amount');
        $expense = $user->transactions()->forMonth($month)->where('type', 'expense')->sum('amount');

        return view('dashboard', [
            'accounts' => $accounts,
            'balance' => $accounts->sum(fn ($a) => $a->currentBalance()),
            'income' => $income,
            'expense' => $expense,
            'recent' => $user->transactions()->with(['account', 'category.parent'])->latest('date')->latest('id')->limit(8)->get(),
        ]);
    }
}
