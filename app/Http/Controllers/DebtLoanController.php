<?php

namespace App\Http\Controllers;

use App\Http\Requests\DebtLoanRequest;
use App\Http\Requests\LoanRepaymentRequest;
use App\Models\DebtLoan;
use App\Models\LoanRepayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * R11 (F11): users record money lent or borrowed, add repayments and see what is left.
 */
class DebtLoanController extends Controller
{
    public function index(Request $request): View
    {
        $loans = $request->user()->loans()->withSum('repayments', 'amount')
            ->orderByRaw('due_date IS NULL')->orderBy('due_date')->latest('id')->get();

        $open = $loans->where('status', DebtLoan::OPEN);

        return view('loans.index', [
            'open' => $open,
            'closed' => $loans->where('status', DebtLoan::CLOSED),
            'toReceive' => $open->where('direction', 'lent')->sum(fn (DebtLoan $loan) => $loan->remaining()),
            'toPay' => $open->where('direction', 'borrowed')->sum(fn (DebtLoan $loan) => $loan->remaining()),
            'overdueCount' => $open->filter(fn (DebtLoan $loan) => $loan->isOverdue())->count(),
        ]);
    }

    public function create(): View
    {
        return view('loans.form', ['loan' => new DebtLoan(['direction' => 'lent'])]);
    }

    public function store(DebtLoanRequest $request): RedirectResponse
    {
        $loan = $request->user()->loans()->create($request->validated());

        return redirect()->route('loans.show', $loan)->with('success', 'Loan added.');
    }

    public function show(DebtLoan $loan): View
    {
        $this->authorize('view', $loan);

        return view('loans.show', [
            'loan' => $loan,
            'repayments' => $loan->repayments()->latest('date')->latest('id')->get(),
        ]);
    }

    public function edit(DebtLoan $loan): View
    {
        $this->authorize('update', $loan);

        return view('loans.form', ['loan' => $loan]);
    }

    public function update(DebtLoanRequest $request, DebtLoan $loan): RedirectResponse
    {
        $this->authorize('update', $loan);

        $loan->update($request->validated());
        $loan->refreshStatus();

        return redirect()->route('loans.show', $loan)->with('success', 'Loan updated.');
    }

    public function destroy(DebtLoan $loan): RedirectResponse
    {
        $this->authorize('delete', $loan);

        $loan->delete();

        return redirect()->route('loans.index')->with('success', 'Loan deleted.');
    }

    public function storeRepayment(LoanRepaymentRequest $request, DebtLoan $loan): RedirectResponse
    {
        $this->authorize('update', $loan);

        DB::transaction(function () use ($request, $loan) {
            // The lock makes a double click wait, so a loan can never be repaid twice.
            DebtLoan::whereKey($loan->id)->lockForUpdate()->first();

            if ((float) $request->validated('amount') > $loan->remaining()) {
                throw ValidationException::withMessages([
                    'amount' => 'Only ৳'.number_format($loan->remaining(), 2).' is left to repay.',
                ]);
            }

            $loan->repayments()->create($request->validated());
            $loan->refreshStatus();
        });

        return redirect()->route('loans.show', $loan)
            ->with('success', $loan->status === DebtLoan::CLOSED ? 'Repayment added. This loan is fully repaid!' : 'Repayment added.');
    }

    public function destroyRepayment(DebtLoan $loan, LoanRepayment $repayment): RedirectResponse
    {
        $this->authorize('update', $loan);

        $repayment->delete();
        $loan->refreshStatus();

        return redirect()->route('loans.show', $loan)->with('success', 'Repayment removed.');
    }
}
