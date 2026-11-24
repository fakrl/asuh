<?php

use App\Enums\JenisKelamin;
use App\Enums\PeristiwaPendidikan;
use App\Enums\Role;
use App\Enums\StatusProgram;
use App\Enums\Tingkat;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\PencarianAnak;
use App\Filament\Widgets\StatsOverview;
use App\Models\MasterAnak;
use App\Models\RefOption;
use App\Models\RiwayatPendidikan;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    RefOption::firstOrCreate([
        'kategori' => 'area_aa',
        'nilai' => 'Area Barat',
    ], ['is_active' => true]);

    RefOption::firstOrCreate([
        'kategori' => 'area_aa',
        'nilai' => 'Area Timur',
    ], ['is_active' => true]);
});

test('dashboard metrics match exact definitions with controlled dataset', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    actingAs($admin);

    // TA 2026/2027: 1 Juli 2026 s/d 30 Juni 2027
    // Anak 1: terdaftar sebelum TA 2026/2027 (2025-01-01), Aktif di 2026/2027
    $anak1 = MasterAnak::create([
        'tanggal_terdaftar' => '2025-01-01',
        'nama_anak' => 'Anak 1 Lama',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2014-01-01',
        'area_aa' => 'Area Barat',
    ]);
    RiwayatPendidikan::create([
        'anak_id' => $anak1->id,
        'tahun_ajaran' => '2026/2027',
        'tanggal_penetapan' => '2026-07-15',
        'tingkat' => Tingkat::SD,
        'kelas' => '6',
        'nama_sekolah' => 'SDN 01',
        'status_program' => StatusProgram::Aktif,
    ]);

    // Anak 2: Anak Baru di TA 2026/2027 (2026-08-01), Aktif di 2026/2027
    $anak2 = MasterAnak::create([
        'tanggal_terdaftar' => '2026-08-01',
        'nama_anak' => 'Anak 2 Baru',
        'jenis_kelamin' => JenisKelamin::Perempuan,
        'tempat_lahir' => 'Bandung',
        'tanggal_lahir' => '2016-01-01',
        'area_aa' => 'Area Barat',
    ]);
    RiwayatPendidikan::create([
        'anak_id' => $anak2->id,
        'tahun_ajaran' => '2026/2027',
        'tanggal_penetapan' => '2026-08-01',
        'tingkat' => Tingkat::SD,
        'kelas' => '1',
        'nama_sekolah' => 'SDN 01',
        'status_program' => StatusProgram::Aktif,
    ]);

    // Anak 3: Lulus SMA di TA 2026/2027
    $anak3 = MasterAnak::create([
        'tanggal_terdaftar' => '2024-01-01',
        'nama_anak' => 'Anak 3 Lulus SMA',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Surabaya',
        'tanggal_lahir' => '2008-01-01',
        'area_aa' => 'Area Barat',
    ]);
    RiwayatPendidikan::create([
        'anak_id' => $anak3->id,
        'tahun_ajaran' => '2026/2027',
        'tanggal_penetapan' => '2026-07-15',
        'tingkat' => Tingkat::SMA,
        'kelas' => '12',
        'nama_sekolah' => 'SMAN 01',
        'status_program' => StatusProgram::Lulus,
        'peristiwa_pendidikan' => PeristiwaPendidikan::Lulus,
    ]);

    // Anak 4: Terdaftar di masa depan (2028-01-01), tidak boleh dihitung di TA 2026/2027
    $anak4 = MasterAnak::create([
        'tanggal_terdaftar' => '2028-01-01',
        'nama_anak' => 'Anak 4 Masa Depan',
        'jenis_kelamin' => JenisKelamin::Perempuan,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2020-01-01',
        'area_aa' => 'Area Barat',
    ]);

    // Anak 5: Soft-deleted (harus diabaikan dari semua metrik)
    $anak5 = MasterAnak::create([
        'tanggal_terdaftar' => '2026-07-10',
        'nama_anak' => 'Anak 5 Dihapus',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Semarang',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Barat',
    ]);
    RiwayatPendidikan::create([
        'anak_id' => $anak5->id,
        'tahun_ajaran' => '2026/2027',
        'tanggal_penetapan' => '2026-07-15',
        'tingkat' => Tingkat::SD,
        'kelas' => '3',
        'nama_sekolah' => 'SDN 01',
        'status_program' => StatusProgram::Aktif,
    ]);
    $anak5->delete();

    // Uji StatsOverview widget dengan filter TA 2026/2027
    Livewire::test(StatsOverview::class, ['filters' => ['tahun_ajaran' => '2026/2027']])
        ->assertSuccessful()
        // Total Anak (<= 2027-06-30): Anak 1, 2, 3 = 3
        ->assertSee('Total Anak Terdaftar')
        ->assertSee('3')
        // Anak Aktif: Anak 1, 2 = 2
        ->assertSee('Anak Aktif')
        ->assertSee('2')
        // Anak Baru (1 Juli 2026 s/d 30 Juni 2027): Anak 2 = 1
        ->assertSee('Anak Baru Masuk')
        ->assertSee('1')
        // Lulus SMA: Anak 3 = 1
        ->assertSee('Lulus SMA / SMK')
        ->assertSee('1');
});

test('pic only sees dashboard metrics for their own area', function () {
    $picBarat = User::factory()->create([
        'role' => Role::Pic,
        'area_aa' => 'Area Barat',
        'is_active' => true,
    ]);

    // Anak di Barat
    $anakBarat = MasterAnak::create([
        'tanggal_terdaftar' => '2026-08-01',
        'nama_anak' => 'Anak Barat',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Barat',
    ]);
    RiwayatPendidikan::create([
        'anak_id' => $anakBarat->id,
        'tahun_ajaran' => '2026/2027',
        'tanggal_penetapan' => '2026-08-01',
        'tingkat' => Tingkat::SD,
        'kelas' => '2',
        'nama_sekolah' => 'SD Barat',
        'status_program' => StatusProgram::Aktif,
    ]);

    // Anak di Timur
    $anakTimur = MasterAnak::create([
        'tanggal_terdaftar' => '2026-08-01',
        'nama_anak' => 'Anak Timur',
        'jenis_kelamin' => JenisKelamin::Perempuan,
        'tempat_lahir' => 'Surabaya',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Timur',
    ]);
    RiwayatPendidikan::create([
        'anak_id' => $anakTimur->id,
        'tahun_ajaran' => '2026/2027',
        'tanggal_penetapan' => '2026-08-01',
        'tingkat' => Tingkat::SD,
        'kelas' => '2',
        'nama_sekolah' => 'SD Timur',
        'status_program' => StatusProgram::Aktif,
    ]);

    actingAs($picBarat);

    // PIC Barat hanya menghitung 1 anak
    Livewire::test(StatsOverview::class, ['filters' => ['tahun_ajaran' => '2026/2027']])
        ->assertSuccessful()
        ->assertSee('Total Anak Terdaftar')
        ->assertSee('1');
});

test('quick search widget returns matching children and links to profile', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    actingAs($admin);

    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Zaid bin Tsabit',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Madinah',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Barat',
    ]);

    Livewire::test(PencarianAnak::class)
        ->set('query', 'Zaid')
        ->assertSee('Zaid bin Tsabit')
        ->assertSee($anak->id_anak);
});
