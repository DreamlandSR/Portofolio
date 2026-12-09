<?php

namespace App\Policies;

use App\Models\Experience;
use App\Models\User;

final class ExperiencePolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function update(User $user, Experience $experience): bool
    {
        return (bool) $user->is_admin;
    }

    public function delete(User $user, Experience $experience): bool
    {
        return (bool) $user->is_admin;
    }
}
