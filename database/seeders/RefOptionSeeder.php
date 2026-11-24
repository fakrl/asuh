<?php

namespace Database\Seeders;

use App\Models\RefOption;
use Illuminate\Database\Seeder;

class RefOptionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kegiatan = [
            'Home Visit',
            'Kunjungan Sekolah',
            'Observasi Kelas',
            'Lainnya',
        ];

        foreach ($kegiatan as $index => $item) {
            RefOption::updateOrCreate(
                ['kategori' => 'bentuk_kegiatan', 'nilai' => $item],
                ['urutan' => $index + 1, 'is_active' => true]
            );
        }

        $dokumen = [
            'Rapor',
            'Pas Foto',
            'Kartu Keluarga',
            'Akta Kelahiran',
            'Surat Donatur',
            'Lainnya',
        ];

        foreach ($dokumen as $index => $item) {
            RefOption::updateOrCreate(
                ['kategori' => 'jenis_dokumen', 'nilai' => $item],
                ['urutan' => $index + 1, 'is_active' => true]
            );
        }
    }
}
