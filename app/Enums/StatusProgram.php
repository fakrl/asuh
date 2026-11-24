<?php

namespace App\Enums;

enum StatusProgram: string
{
    case Aktif = 'Aktif';
    case Lulus = 'Lulus';
    case Keluar = 'Keluar';
    case Cuti = 'Cuti';
}
