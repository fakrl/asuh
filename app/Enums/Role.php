<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Pic = 'pic';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Pic => 'PIC',
            self::Viewer => 'Viewer',
        };
    }
}
