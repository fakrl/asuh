<?php

namespace App\Support;

use App\Models\User;

class MaskKk
{
    public static function mask(?string $noKk): ?string
    {
        if (blank($noKk)) {
            return null;
        }

        $clean = trim((string) $noKk);
        $len = strlen($clean);

        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        $lastFour = substr($clean, -4);

        return str_repeat('*', 12) . $lastFour;
    }

    public static function maskForUser(?string $noKk, ?User $user, ?string $recordArea = null): ?string
    {
        if (blank($noKk)) {
            return null;
        }

        if ($user && $user->isAdmin()) {
            return $noKk;
        }

        if ($user && $user->isPic() && ($recordArea === null || $user->area_aa === $recordArea)) {
            return $noKk;
        }

        return self::mask($noKk);
    }
}
