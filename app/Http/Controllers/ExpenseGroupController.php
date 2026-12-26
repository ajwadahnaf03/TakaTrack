<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseGroupRequest;
use App\Models\ExpenseGroup;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * R12 (F12): users create groups, add and remove members and see the group's balances.
 */
class ExpenseGroupController extends Controller
{
    public function index(Request $request): View
    {
        $groups = $request->user()->expenseGroups()->withCount('activeMembers')->orderBy('name')->get();

        return view('groups.index', [
            'groups' => $groups,
            'myBalances' => $groups->mapWithKeys(fn (ExpenseGroup $group) => [
                $group->id => $group->balances()[$group->memberFor($request->user())->id],
            ]),
        ]);
    }

    public function create(): View
    {
        return view('groups.form', ['group' => new ExpenseGroup]);
    }

    public function store(ExpenseGroupRequest $request): RedirectResponse
    {
        $group = DB::transaction(function () use ($request) {
            $group = new ExpenseGroup($request->validated());
            $group->created_by = $request->user()->id;
            $group->save();
            $group->addMember($request->user());

            return $group;
        });

        return redirect()->route('groups.show', $group)->with('success', 'Group created. Now add your friends by email.');
    }

    public function show(Request $request, ExpenseGroup $group): View
    {
        $this->authorize('view', $group);

        return view('groups.show', [
            'group' => $group,
            'me' => $group->memberFor($request->user()),
            'members' => $group->activeMembers()->with('user')->orderBy('id')->get(),
            'balances' => $group->balances(),
            'expenses' => $group->expenses()->with(['paidBy.user', 'splits.member.user'])
                ->latest('date')->latest('id')->paginate(15),
        ]);
    }

    public function edit(ExpenseGroup $group): View
    {
        $this->authorize('manage', $group);

        return view('groups.form', ['group' => $group]);
    }

    public function update(ExpenseGroupRequest $request, ExpenseGroup $group): RedirectResponse
    {
        $this->authorize('manage', $group);

        $group->update($request->validated());

        return redirect()->route('groups.show', $group)->with('success', 'Group renamed.');
    }

    public function destroy(ExpenseGroup $group): RedirectResponse
    {
        $this->authorize('manage', $group);

        if (! $group->isSettled()) {
            return back()->withErrors(['group' => 'Someone still owes money in this group. Settle up first, then delete it.']);
        }

        $group->delete();

        return redirect()->route('groups.index')->with('success', 'Group deleted.');
    }

    /** Members are added by the email of their TakaTrack account. */
    public function addMember(Request $request, ExpenseGroup $group): RedirectResponse
    {
        $this->authorize('manage', $group);

        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $user = User::where('email', $data['email'])->where('is_blocked', false)->first();

        if (! $user) {
            return back()->withInput()->withErrors(['email' => 'No TakaTrack account uses this email. Ask your friend to register first.']);
        }

        if ($group->memberFor($user)) {
            return back()->withInput()->withErrors(['email' => $user->name.' is already in this group.']);
        }

        $group->addMember($user);

        return redirect()->route('groups.show', $group)->with('success', $user->name.' added to the group.');
    }

    /** The creator removes a member, or a member leaves. Only possible with a zero balance. */
    public function removeMember(Request $request, ExpenseGroup $group, GroupMember $member): RedirectResponse
    {
        $leaving = $member->user_id === $request->user()->id;
        $this->authorize($leaving ? 'view' : 'manage', $group);

        if ($member->user_id === $group->created_by) {
            return back()->withErrors(['group' => 'The person who created the group cannot leave it. Delete the group instead.']);
        }

        $removed = DB::transaction(function () use ($group, $member) {
            ExpenseGroup::whereKey($group->id)->lockForUpdate()->first();

            if ($member->netBalance() != 0) {
                return false;
            }
            $group->removeMember($member);

            return true;
        });

        if (! $removed) {
            return back()->withErrors(['group' => ($leaving ? 'Your balance' : 'The balance of '.$member->user->name).' is not zero yet. Settle up first.']);
        }

        return $leaving
            ? redirect()->route('groups.index')->with('success', 'You left '.$group->name.'.')
            : redirect()->route('groups.show', $group)->with('success', $member->user->name.' removed from the group.');
    }
}
