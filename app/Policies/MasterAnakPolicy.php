<?php

namespace App\Policies;

use App\Models\MasterAnak;
use App\Models\User;

class MasterAnakPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, MasterAnak $anak): bool
    {
        if ($user->isAdmin() || $user->isViewer()) {
            return true;
        }

        if ($user->isPic()) {
            return $anak->area_aa === $user->area_aa;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isPic();
    }

    public function update(User $user, MasterAnak $anak): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isPic()) {
            return $anak->area_aa === $user->area_aa;
        }

        return false;
    }

    public function delete(User $user, MasterAnak $anak): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, MasterAnak $anak): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, MasterAnak $anak): bool
    {
        return $user->isAdmin();
    }
}
