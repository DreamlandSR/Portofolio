<?php

namespace App\Policies;

use App\Models\Tag;
use App\Models\User;

final class TagPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function update(User $user, Tag $tag): bool
    {
        return (bool) $user->is_admin;
    }

    public function delete(User $user, Tag $tag): bool
    {
        return (bool) $user->is_admin;
    }
}
