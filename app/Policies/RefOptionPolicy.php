<?php

namespace App\Policies;

use App\Models\RefOption;
use App\Models\User;

class RefOptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, RefOption $refOption): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, RefOption $refOption): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, RefOption $refOption): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, RefOption $refOption): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, RefOption $refOption): bool
    {
        return $user->isAdmin();
    }
}
