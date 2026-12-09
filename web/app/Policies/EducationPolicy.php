<?php

namespace App\Policies;

use App\Models\Education;
use App\Models\User;

final class EducationPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function update(User $user, Education $education): bool
    {
        return (bool) $user->is_admin;
    }

    public function delete(User $user, Education $education): bool
    {
        return (bool) $user->is_admin;
    }
}
