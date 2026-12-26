<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettlementRequest;
use App\Models\ExpenseGroup;
use App\Models\Settlement;
use App\Services\BalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * R14 (F14): shows who owes whom and records payments until everyone is at zero.
 */
class SettlementController extends Controller
{
    public function index(ExpenseGroup $group, BalanceService $balances): View
    {
        $this->authorize('view', $group);

        return view('groups.settlements', [
            'group' => $group,
            'payments' => $balances->simplify($group),
            'members' => $group->activeMembers()->with('user')->orderBy('id')->get(),
            'settlements' => $group->settlements()->with(['fromMember.user', 'toMember.user'])
                ->latest('date')->latest('id')->paginate(15),
        ]);
    }

    public function store(SettlementRequest $request, ExpenseGroup $group): RedirectResponse
    {
        $this->authorize('view', $group);

        $data = $request->validated();

        DB::transaction(function () use ($group, $data) {
            // The lock makes a double click wait, so the same debt is never paid twice.
            ExpenseGroup::whereKey($group->id)->lockForUpdate()->first();

            $balances = $group->balances();
            $owes = max(0, -$balances[$data['from_member_id']]);
            $gets = max(0, $balances[$data['to_member_id']]);
            $most = min($owes, $gets);

            if ((float) $data['amount'] > $most) {
                throw ValidationException::withMessages(['amount' => $most > 0
                    ? 'The most that can be paid between these two is ৳'.number_format($most, 2).'.'
                    : 'There is nothing to pay between these two members in this direction.',
                ]);
            }

            $group->settlements()->create($data);
        });

        return redirect()->route('groups.settlements.index', $group)
            ->with('success', $group->isSettled() ? 'Payment recorded. Everyone is settled up!' : 'Payment recorded.');
    }

    public function destroy(ExpenseGroup $group, Settlement $settlement): RedirectResponse
    {
        $this->authorize('view', $group);

        if ($settlement->involvesFormerMember()) {
            return back()->withErrors(['group' => 'This payment includes someone who left the group, so it can no longer be deleted.']);
        }

        $settlement->delete();

        return redirect()->route('groups.settlements.index', $group)->with('success', 'Payment deleted. The debt is open again.');
    }
}
