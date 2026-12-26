<?php

namespace App\Policies;

use App\Models\ExpenseGroup;
use App\Models\User;

class ExpenseGroupPolicy
{
    /** Current members see the group, add expenses and record payments. */
    public function view(User $user, ExpenseGroup $group): bool
    {
        return $group->memberFor($user) !== null;
    }

    /** Only the creator renames or deletes the group and manages its members. */
    public function manage(User $user, ExpenseGroup $group): bool
    {
        return $group->created_by === $user->id;
    }
}
