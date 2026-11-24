<?php

namespace App\Enums;

enum PeristiwaPendidikan: string
{
    case NaikKelas = 'Naik Kelas';
    case TinggalKelas = 'Tinggal Kelas';
    case PindahSekolah = 'Pindah Sekolah';
    case Lulus = 'Lulus';
    case PutusSekolah = 'Putus Sekolah';
}
