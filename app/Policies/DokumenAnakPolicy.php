<?php

namespace App\Policies;

use App\Models\DokumenAnak;
use App\Models\User;

class DokumenAnakPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, DokumenAnak $record): bool
    {
        if ($user->isAdmin() || $user->isViewer()) {
            return true;
        }

        if ($user->isPic()) {
            return $record->anak && $record->anak->area_aa === $user->area_aa;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isPic();
    }

    public function update(User $user, DokumenAnak $record): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isPic()) {
            return $record->anak && $record->anak->area_aa === $user->area_aa;
        }

        return false;
    }

    public function delete(User $user, DokumenAnak $record): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, DokumenAnak $record): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, DokumenAnak $record): bool
    {
        return $user->isAdmin();
    }
}
