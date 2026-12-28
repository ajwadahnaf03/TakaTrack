<?php

namespace App\Services;

use App\Models\ExpenseGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * R20 (F20): deletes a user without damaging the shared groups of other people.
 */
class UserRemovalService
{
    /**
     * Returns false, and changes nothing, when the user still owes money or gets money back in a group.
     *
     * Groups the user created are handed to the member who joined first. If the user appears in
     * shared expenses, the row stays as "Deleted user" without email or password, because
     * removing it would remove those expenses and change the balances of the others.
     */
    public function remove(User $user): bool
    {
        return DB::transaction(function () use ($user) {
            // Every group the user was ever in. The lock keeps balances from changing meanwhile.
            $groups = ExpenseGroup::whereIn('id', $user->memberships()->select('group_id'))->lockForUpdate()->get();

            foreach ($groups as $group) {
                $member = $group->members()->where('user_id', $user->id)->sole();
                if ($member->netBalance() != 0) {
                    return false;
                }
            }

            foreach ($groups as $group) {
                $this->leave($group, $user);
            }

            $user->deletePersonalData();
            DB::table('sessions')->where('user_id', $user->id)->delete(); // logs them out everywhere

            $user->memberships()->exists() ? $this->anonymise($user) : $user->delete();

            return true;
        });
    }

    private function leave(ExpenseGroup $group, User $user): void
    {
        $heir = $group->activeMembers()->where('user_id', '!=', $user->id)->orderBy('joined_at')->orderBy('id')->first();

        if ($heir === null) {
            $group->delete(); // nobody is left who could open it

            return;
        }

        if ($group->created_by === $user->id) {
            $group->created_by = $heir->user_id;
            $group->save();
        }

        $member = $group->memberFor($user); // null when they left earlier
        if ($member) {
            $group->removeMember($member);
        }
    }

    private function anonymise(User $user): void
    {
        $user->forceFill([
            'name' => 'Deleted user',
            'email' => 'deleted-'.$user->id.'@deleted.invalid', // the real address can register again
            'password' => Str::random(40),
            'remember_token' => null,
            'is_blocked' => true,
            'deleted_at' => now(),
        ])->save();
    }
}
