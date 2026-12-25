<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountRequest;
use App\Models\Account;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * R2 (F2): users manage cash, bank and wallet accounts, each with a running balance.
 */
class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $accounts = $request->user()->accounts()
            ->withSum(['transactions as income_sum' => fn ($q) => $q->where('type', 'income')], 'amount')
            ->withSum(['transactions as expense_sum' => fn ($q) => $q->where('type', 'expense')], 'amount')
            ->withSum('transfersIn as transfers_in_sum', 'amount')
            ->withSum('transfersOut as transfers_out_sum', 'amount')
            ->withSum('goalContributions as goal_contributions_sum', 'amount')
            ->orderBy('name')
            ->get();

        return view('accounts.index', [
            'accounts' => $accounts,
            'total' => $accounts->sum(fn (Account $a) => $a->currentBalance()),
        ]);
    }

    public function create(): View
    {
        return view('accounts.form', ['account' => new Account(['type' => 'cash', 'opening_balance' => 0])]);
    }

    public function store(AccountRequest $request): RedirectResponse
    {
        $request->user()->accounts()->create($request->validated());

        return redirect()->route('accounts.index')->with('success', 'Account added.');
    }

    public function show(Account $account): View
    {
        $this->authorize('view', $account);

        return view('accounts.show', [
            'account' => $account,
            'transactions' => $account->transactions()->with('category.parent')->latest('date')->latest('id')->paginate(15),
        ]);
    }

    public function edit(Account $account): View
    {
        $this->authorize('update', $account);

        return view('accounts.form', ['account' => $account]);
    }

    public function update(AccountRequest $request, Account $account): RedirectResponse
    {
        $this->authorize('update', $account);

        $account->update($request->validated());

        return redirect()->route('accounts.index')->with('success', 'Account updated.');
    }

    public function destroy(Account $account): RedirectResponse
    {
        $this->authorize('delete', $account);

        if ($account->transactions()->exists() || $account->transfersIn()->exists() || $account->transfersOut()->exists()) {
            return back()->withErrors(['account' => 'This account has transactions or transfers. Delete or move them first so your history stays correct.']);
        }

        if ($account->goalContributions()->exists() || $account->recurringRules()->exists()) {
            return back()->withErrors(['account' => 'This account is used by a savings goal or a recurring entry. Remove those first.']);
        }

        $account->delete();

        return redirect()->route('accounts.index')->with('success', 'Account deleted.');
    }
}
