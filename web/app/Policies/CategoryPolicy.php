<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

final class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function update(User $user, Category $category): bool
    {
        return (bool) $user->is_admin;
    }

    public function delete(User $user, Category $category): bool
    {
        return (bool) $user->is_admin;
    }
}
