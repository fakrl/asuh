<?php

namespace Database\Seeders;

use App\Enums\JenisKelamin;
use App\Enums\PeristiwaPendidikan;
use App\Enums\Role;
use App\Enums\StatusDokumen;
use App\Enums\StatusProgram;
use App\Enums\Tingkat;
use App\Models\DokumenAnak;
use App\Models\MasterAnak;
use App\Models\RefOption;
use App\Models\RiwayatKegiatan;
use App\Models\RiwayatPendidikan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Guard: HANYA berjalan di local environment!
        if (! app()->environment('local')) {
            throw new RuntimeException('DemoSeeder HANYA diizinkan berjalan di environment local!');
        }

        // 1. Ref Options (3 Area, Bentuk Kegiatan, Jenis Dokumen)
        $areas = ['Area Barat', 'Area Timur', 'Area Selatan'];
        foreach ($areas as $area) {
            RefOption::firstOrCreate(
                ['kategori' => 'area_aa', 'nilai' => $area],
                ['urutan' => 0, 'is_active' => true]
            );
        }

        $kegiatans = ['Pembinaan Rutin', 'Kunjungan Rumah', 'Bimbel Belajar', 'Pemeriksaan Kesehatan'];
        foreach ($kegiatans as $keg) {
            RefOption::firstOrCreate(
                ['kategori' => 'bentuk_kegiatan', 'nilai' => $keg],
                ['urutan' => 0, 'is_active' => true]
            );
        }

        $dokumens = ['Akta Kelahiran', 'Kartu Keluarga', 'Rapor Terakhir', 'Ijazah Terakhir'];
        foreach ($dokumens as $dok) {
            RefOption::firstOrCreate(
                ['kategori' => 'jenis_dokumen', 'nilai' => $dok],
                ['urutan' => 0, 'is_active' => true]
            );
        }

        // 2. Demo Users
        $admin = User::firstOrCreate(
            ['email' => 'admin@asuh.test'],
            [
                'name' => 'Demo Admin',
                'password' => Hash::make('password'),
                'role' => Role::Admin,
                'is_active' => true,
            ]
        );

        $picBarat = User::firstOrCreate(
            ['email' => 'pic.barat@asuh.test'],
            [
                'name' => 'Demo PIC Barat',
                'password' => Hash::make('password'),
                'role' => Role::Pic,
                'area_aa' => 'Area Barat',
                'is_active' => true,
            ]
        );

        $picTimur = User::firstOrCreate(
            ['email' => 'pic.timur@asuh.test'],
            [
                'name' => 'Demo PIC Timur',
                'password' => Hash::make('password'),
                'role' => Role::Pic,
                'area_aa' => 'Area Timur',
                'is_active' => true,
            ]
        );

        $picSelatan = User::firstOrCreate(
            ['email' => 'pic.selatan@asuh.test'],
            [
                'name' => 'Demo PIC Selatan',
                'password' => Hash::make('password'),
                'role' => Role::Pic,
                'area_aa' => 'Area Selatan',
                'is_active' => true,
            ]
        );

        $viewer = User::firstOrCreate(
            ['email' => 'viewer@asuh.test'],
            [
                'name' => 'Demo Viewer',
                'password' => Hash::make('password'),
                'role' => Role::Viewer,
                'is_active' => true,
            ]
        );

        // 3. Generate 30 Anak Asuh
        $firstNamesL = ['Ahmad', 'Budi', 'Candra', 'Dimas', 'Eko', 'Fajar', 'Gilang', 'Hadi', 'Ilham', 'Joko', 'Kevin', 'Lukman', 'Maulana', 'Naufal', 'Oki'];
        $firstNamesP = ['Aisyah', 'Bella', 'Citra', 'Dewi', 'Endah', 'Fitri', 'Gita', 'Hani', 'Indah', 'Jelita', 'Kirana', 'Laras', 'Melati', 'Nadia', 'Putri'];
        $lastNames = ['Pratama', 'Saputra', 'Wijaya', 'Kusuma', 'Santoso', 'Hidayat', 'Nugroho', 'Wibowo', 'Firmansyah', 'Setiawan'];

        for ($i = 1; $i <= 30; $i++) {
            $isL = $i % 2 === 1;
            $nama = ($isL ? $firstNamesL[($i - 1) % count($firstNamesL)] : $firstNamesP[($i - 1) % count($firstNamesP)]) . ' ' . $lastNames[($i - 1) % count($lastNames)];
            $area = $areas[($i - 1) % count($areas)];
            $noKk = '3201' . str_pad((string) (100000000000 + $i), 12, '0', STR_PAD_LEFT);
            $tglDaftar = Carbon::create(2022, 7, 1)->addMonths(($i * 2) % 24)->toDateString();

            $anak = MasterAnak::create([
                'nama_anak' => $nama,
                'jenis_kelamin' => $isL ? JenisKelamin::LakiLaki : JenisKelamin::Perempuan,
                'tempat_lahir' => 'Jakarta',
                'tanggal_lahir' => Carbon::create(2010, 1, 1)->addYears(($i % 6))->subMonths($i)->toDateString(),
                'no_kk' => $noKk,
                'area_aa' => $area,
                'tanggal_terdaftar' => $tglDaftar,
                'nama_ayah' => 'Ayah ' . $nama,
                'nama_ibu' => 'Ibu ' . $nama,
                'catatan' => $i % 3 === 0 ? 'Keluarga Yatim' : ($i % 3 === 1 ? 'Keluarga Piatu' : 'Keluarga Dhuafa'),
            ]);

            // Riwayat Pendidikan (2-3 TA: 2022/2023, 2023/2024, 2024/2025)
            $jenjangBase = match ($i % 4) {
                0 => ['tingkat' => Tingkat::SD, 'kelas' => 4, 'sekolah' => 'SD Negeri 01'],
                1 => ['tingkat' => Tingkat::SMP, 'kelas' => 7, 'sekolah' => 'SMP Negeri 02'],
                2 => ['tingkat' => Tingkat::SMA, 'kelas' => 10, 'sekolah' => 'SMA Negeri 03'],
                3 => ['tingkat' => Tingkat::SMK, 'kelas' => 11, 'sekolah' => 'SMK Negeri 04'],
            };

            // TA 2022/2023
            $r1 = RiwayatPendidikan::create([
                'anak_id' => $anak->id,
                'tahun_ajaran' => '2022/2023',
                'tingkat' => $jenjangBase['tingkat'],
                'kelas' => $jenjangBase['kelas'],
                'nama_sekolah' => $jenjangBase['sekolah'],
                'status_program' => StatusProgram::Aktif,
                'peristiwa_pendidikan' => PeristiwaPendidikan::NaikKelas,
                'tanggal_penetapan' => '2022-07-15',
                'pic_input' => $admin->id,
            ]);

            // TA 2023/2024
            $status2 = ($i === 30) ? StatusProgram::Lulus : (($i === 29) ? StatusProgram::Keluar : StatusProgram::Aktif);
            $peristiwa2 = match ($status2) {
                StatusProgram::Lulus => PeristiwaPendidikan::Lulus,
                StatusProgram::Keluar => PeristiwaPendidikan::PutusSekolah,
                default => PeristiwaPendidikan::NaikKelas,
            };

            $r2 = RiwayatPendidikan::create([
                'anak_id' => $anak->id,
                'tahun_ajaran' => '2023/2024',
                'tingkat' => $jenjangBase['tingkat'],
                'kelas' => $jenjangBase['kelas'] + 1,
                'nama_sekolah' => $jenjangBase['sekolah'],
                'status_program' => $status2,
                'peristiwa_pendidikan' => $peristiwa2,
                'alasan_berhenti' => $status2 === StatusProgram::Keluar ? 'Pindah domisili luar kota' : null,
                'tanggal_penetapan' => '2023-07-15',
                'pic_input' => $admin->id,
            ]);

            // TA 2024/2025 (hanya untuk yang masih Aktif)
            if ($status2 === StatusProgram::Aktif) {
                $status3 = ($i === 28) ? StatusProgram::Cuti : StatusProgram::Aktif;
                $r3 = RiwayatPendidikan::create([
                    'anak_id' => $anak->id,
                    'tahun_ajaran' => '2024/2025',
                    'tingkat' => $jenjangBase['tingkat'],
                    'kelas' => $jenjangBase['kelas'] + 2,
                    'nama_sekolah' => $jenjangBase['sekolah'],
                    'status_program' => $status3,
                    'peristiwa_pendidikan' => null,
                    'tanggal_penetapan' => '2024-07-15',
                    'pic_input' => $admin->id,
                ]);
            }

            // Riwayat Kegiatan
            RiwayatKegiatan::create([
                'anak_id' => $anak->id,
                'tahun_ajaran_laporan' => '2024/2025',
                'tanggal_kegiatan' => '2024-09-10',
                'bentuk_kegiatan' => $kegiatans[$i % count($kegiatans)],
                'nama_kegiatan' => 'Kegiatan ' . $kegiatans[$i % count($kegiatans)] . ' Anak Asuh',
                'cerita_anak' => "Anak {$nama} mengikuti kegiatan pembinaan dengan sangat antusias dan menunjukkan perkembangan akhlak serta akademik yang baik.",
                'bulan_spp' => $i % 2 === 0 ? 9 : null,
                'riwayat_pendidikan_id' => $status2 === StatusProgram::Aktif ? ($r3->id ?? $r2->id) : $r2->id,
                'pic' => $picBarat->name,
                'pic_input' => $admin->id,
            ]);

            // Dokumen Anak
            DokumenAnak::create([
                'anak_id' => $anak->id,
                'jenis_dokumen' => 'Akta Kelahiran',
                'tahun_ajaran' => '2024/2025',
                'status_dokumen' => StatusDokumen::Tersedia,
                'link_dokumen' => "https://drive.google.com/file/d/demo_akta_{$i}/view?usp=sharing",
                'nama_file' => "akta_kelahiran_{$anak->id_anak}.pdf",
                'tanggal_dokumen' => '2022-07-01',
            ]);

            DokumenAnak::create([
                'anak_id' => $anak->id,
                'jenis_dokumen' => 'Rapor Terakhir',
                'tahun_ajaran' => '2024/2025',
                'status_dokumen' => $i % 4 === 0 ? StatusDokumen::BelumTersedia : StatusDokumen::Tersedia,
                'link_dokumen' => $i % 4 === 0 ? null : "https://drive.google.com/file/d/demo_rapor_{$i}/view?usp=sharing",
                'nama_file' => $i % 4 === 0 ? null : "rapor_smt2_{$anak->id_anak}.pdf",
                'tanggal_dokumen' => '2024-06-25',
            ]);
        }
    }
}
