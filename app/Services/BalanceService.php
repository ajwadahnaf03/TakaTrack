<?php

namespace App\Services;

use App\Models\ExpenseGroup;
use App\Models\GroupMember;

/**
 * R14 (F14): works out who owes whom in a group. Counts in paisa to avoid rounding mistakes.
 */
class BalanceService
{
    /**
     * Balance = expenses paid - own shares + payments made - payments received.
     * Plus means the member gets money back, minus means the member owes money.
     * All balances of a group together are always zero.
     *
     * @return array<int, float> member id => balance in taka
     */
    public function balances(ExpenseGroup $group): array
    {
        return array_map(fn (int $paisa) => (float) ($paisa / 100), $this->inPaisa($group));
    }

    /**
     * A short list of payments that settles the group: the member who owes the
     * most pays the member who should get the most, again and again until everyone is at zero.
     *
     * @return array<int, array{from: GroupMember, to: GroupMember, amount: float}>
     */
    public function simplify(ExpenseGroup $group): array
    {
        $balances = $this->inPaisa($group);
        $members = $group->members()->with('user')->get()->keyBy('id');
        $payments = [];

        while (array_filter($balances) !== []) {
            $to = array_search(max($balances), $balances, true);
            $from = array_search(min($balances), $balances, true);
            $amount = min($balances[$to], -$balances[$from]);

            if ($amount <= 0) {
                break;
            }

            $balances[$to] -= $amount;
            $balances[$from] += $amount;
            $payments[] = ['from' => $members[$from], 'to' => $members[$to], 'amount' => (float) ($amount / 100)];
        }

        return $payments;
    }

    /** @return array<int, int> */
    private function inPaisa(ExpenseGroup $group): array
    {
        $members = $group->members()
            ->withSum('paidExpenses as paid', 'total_amount')
            ->withSum('splits as share', 'share_amount')
            ->withSum('paymentsSent as sent', 'amount')
            ->withSum('paymentsReceived as received', 'amount')
            ->orderBy('id')->get();

        return $members->mapWithKeys(fn (GroupMember $m) => [
            $m->id => SplitCalculator::toPaisa($m->paid ?? 0) - SplitCalculator::toPaisa($m->share ?? 0)
                + SplitCalculator::toPaisa($m->sent ?? 0) - SplitCalculator::toPaisa($m->received ?? 0),
        ])->all();
    }
}
