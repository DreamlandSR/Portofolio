<?php

namespace App\Policies;

use App\Models\User;

final class ProfilePolicy
{
    public function update(User $user): bool
    {
        return (bool) $user->is_admin;
    }
}
