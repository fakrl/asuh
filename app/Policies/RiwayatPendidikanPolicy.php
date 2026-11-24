<?php

namespace App\Policies;

use App\Models\RiwayatPendidikan;
use App\Models\User;

class RiwayatPendidikanPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, RiwayatPendidikan $record): bool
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

    public function update(User $user, RiwayatPendidikan $record): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isPic()) {
            return $record->anak && $record->anak->area_aa === $user->area_aa;
        }

        return false;
    }

    public function delete(User $user, RiwayatPendidikan $record): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, RiwayatPendidikan $record): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, RiwayatPendidikan $record): bool
    {
        return $user->isAdmin();
    }
}
