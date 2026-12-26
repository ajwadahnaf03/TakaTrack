<?php

namespace App\Policies;

use App\Models\DebtLoan;
use App\Models\User;

class DebtLoanPolicy
{
    public function view(User $user, DebtLoan $loan): bool
    {
        return $loan->user_id === $user->id;
    }

    public function update(User $user, DebtLoan $loan): bool
    {
        return $loan->user_id === $user->id;
    }

    public function delete(User $user, DebtLoan $loan): bool
    {
        return $loan->user_id === $user->id;
    }
}
