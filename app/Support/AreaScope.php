<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait AreaScope
{
    /**
     * Scope query to records visible to the given user.
     */
    public function scopeVisibleTo(Builder $query, ?User $user = null): Builder
    {
        $user = $user ?? auth()->user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        // PIC: Filter berdasarkan area_aa milik PIC
        if ($user->isPic()) {
            $area = $user->area_aa;

            if ($this->getTable() === 'master_anak') {
                return $query->where('area_aa', $area);
            }

            // Untuk tabel turunan (memiliki relasi anak)
            if (method_exists($this, 'anak')) {
                return $query->whereHas('anak', function (Builder $q) use ($area) {
                    $q->where('area_aa', $area);
                });
            }

            if (\Illuminate\Support\Facades\Schema::hasColumn($this->getTable(), 'area_aa')) {
                return $query->where('area_aa', $area);
            }

            return $query;
        }

        // Admin dan Viewer: dapat melihat seluruh area.
        // Untuk tabel turunan, pastikan anak yang berelasi belum di-soft-delete
        if (method_exists($this, 'anak')) {
            return $query->whereHas('anak');
        }

        return $query;
    }
}
