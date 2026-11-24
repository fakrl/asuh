<?php

namespace App\Enums;

enum StatusDokumen: string
{
    case Tersedia = 'Tersedia';
    case BelumTersedia = 'Belum tersedia';
    case PerluDiperbarui = 'Perlu diperbarui';
}
