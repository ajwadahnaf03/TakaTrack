<?php

namespace App\Http\Controllers;

use App\Http\Requests\BillRequest;
use App\Models\Bill;
use App\Models\Category;
use App\Services\BudgetMonitorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * R10 (F10): users record bills, get reminders and mark them as paid.
 * SendBillRemindersCommand sends the emails.
 */
class BillController extends Controller
{
    public function index(Request $request): View
    {
        return view('bills.index', [
            'unpaid' => $request->user()->bills()->with('category.parent')->where('is_paid', false)->orderBy('due_date')->get(),
            'paid' => $request->user()->bills()->with(['category.parent', 'transaction.account'])->where('is_paid', true)
                ->latest('due_date')->latest('id')->paginate(10),
            'accounts' => $request->user()->accounts()->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('bills.form', [
            'bill' => new Bill(['due_date' => today(), 'repeat' => 'monthly']),
            'categories' => Category::treeFor($request->user(), 'expense'),
        ]);
    }

    public function store(BillRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['repeat_day'] = Carbon::parse($data['due_date'])->day;

        $request->user()->bills()->create($data);

        return redirect()->route('bills.index')->with('success', 'Bill added.');
    }

    public function edit(Request $request, Bill $bill): View|RedirectResponse
    {
        $this->authorize('update', $bill);

        if ($bill->is_paid) {
            return $this->alreadyPaid();
        }

        return view('bills.form', [
            'bill' => $bill,
            'categories' => Category::treeFor($request->user(), 'expense'),
        ]);
    }

    public function update(BillRequest $request, Bill $bill): RedirectResponse
    {
        $this->authorize('update', $bill);

        if ($bill->is_paid) {
            return $this->alreadyPaid();
        }

        $bill->fill($request->validated());

        // A new due date needs a new reminder.
        if ($bill->isDirty('due_date')) {
            $bill->repeat_day = $bill->due_date->day;
            $bill->reminded_at = null;
        }

        $bill->save();

        return redirect()->route('bills.index')->with('success', 'Bill updated.');
    }

    public function destroy(Bill $bill): RedirectResponse
    {
        $this->authorize('delete', $bill);

        $bill->delete();

        return redirect()->route('bills.index')->with('success', 'Bill deleted.');
    }

    public function pay(Request $request, Bill $bill, BudgetMonitorService $monitor): RedirectResponse
    {
        $this->authorize('update', $bill);

        $data = $request->validate([
            'account_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')->where('user_id', $request->user()->id)],
        ]);

        if ($bill->is_paid) {
            return $this->alreadyPaid();
        }

        $account = isset($data['account_id']) ? $request->user()->accounts()->find($data['account_id']) : null;

        // The category can be missing if it was deleted after the bill was added.
        if ($account && ! $bill->category_id) {
            return back()->withErrors(['bill' => 'Edit this bill and choose a category first, so the expense can be recorded.']);
        }

        $next = $bill->markPaid($account, today());

        $message = $bill->title.' marked as paid.'.($account ? ' The expense was recorded from '.$account->name.'.' : '');
        if ($next) {
            $message .= ' The next one is due on '.$next->due_date->format('d M Y').'.';
        }

        return redirect()->route('bills.index')
            ->with('success', $message)
            ->with('warning', $bill->transaction ? $monitor->warningFor($bill->transaction) : null); // R8
    }

    private function alreadyPaid(): RedirectResponse
    {
        return redirect()->route('bills.index')->withErrors(['bill' => 'This bill is already paid.']);
    }
}
