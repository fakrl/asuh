<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Bulan Awal Tahun Ajaran
    |--------------------------------------------------------------------------
    | Bulan (1-12) dimulainya tahun ajaran baru. Default Juli (7).
    | Contoh: tanggal 2026-07-01 => TA 2026/2027
    |         tanggal 2026-06-30 => TA 2025/2026
    */
    'bulan_awal_ta' => 7,

    /*
    |--------------------------------------------------------------------------
    | Kelas Akhir per Tingkat
    |--------------------------------------------------------------------------
    | Kelas tertinggi di setiap tingkat pendidikan.
    | Digunakan oleh Wizard Kenaikan Tahun Ajaran untuk menentukan
    | apakah siswa sudah lulus dari tingkat tersebut.
    */
    'kelas_akhir' => [
        'SD'     => 6,
        'SMP'    => 9,
        'SMA'    => 12,
        'SMK'    => 12,
    ],

];
