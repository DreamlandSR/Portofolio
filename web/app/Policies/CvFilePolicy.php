<?php

namespace App\Policies;

use App\Models\CvFile;
use App\Models\User;

final class CvFilePolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function update(User $user, CvFile $cvFile): bool
    {
        return (bool) $user->is_admin;
    }

    public function delete(User $user, CvFile $cvFile): bool
    {
        return (bool) $user->is_admin;
    }
}
