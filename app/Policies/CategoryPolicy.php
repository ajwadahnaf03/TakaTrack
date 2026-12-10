<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    /** Users may use default categories and their own. */
    public function view(User $user, Category $category): bool
    {
        return $category->user_id === null || $category->user_id === $user->id;
    }

    /** Default categories are managed only by the admin (R20). */
    public function update(User $user, Category $category): bool
    {
        return $category->user_id === $user->id;
    }

    public function delete(User $user, Category $category): bool
    {
        return $category->user_id === $user->id;
    }
}
