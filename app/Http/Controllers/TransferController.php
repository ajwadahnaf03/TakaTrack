<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransferRequest;
use App\Models\Transfer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * R4 (F4): users move money between their own accounts and see the history.
 */
class TransferController extends Controller
{
    public function index(Request $request): View
    {
        return view('transfers.index', [
            'transfers' => $request->user()->transfers()
                ->with(['fromAccount', 'toAccount'])
                ->latest('date')->latest('id')->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        return view('transfers.form', [
            'accounts' => $request->user()->accounts()->orderBy('name')->get(),
        ]);
    }

    public function store(TransferRequest $request): RedirectResponse
    {
        $request->user()->transfers()->create($request->validated());

        return redirect()->route('transfers.index')->with('success', 'Transfer saved.');
    }

    /** Deleting a transfer puts the money back, because balances are calculated from the records. */
    public function destroy(Transfer $transfer): RedirectResponse
    {
        $this->authorize('delete', $transfer);

        $transfer->delete();

        return redirect()->route('transfers.index')->with('success', 'Transfer deleted. Both balances are back to what they were.');
    }
}
