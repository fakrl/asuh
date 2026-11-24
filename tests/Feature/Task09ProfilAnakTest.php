<?php

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Enums\StatusProgram;
use App\Enums\Tingkat;
use App\Filament\Pages\ProfilAnak;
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

test('profile page renders completely for child with full data', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    actingAs($admin);

    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Ahmad Dahlan',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Yogyakarta',
        'tanggal_lahir' => '2014-08-01',
        'no_kk' => '3201234567891234',
        'area_aa' => 'Area Barat',
        'id_folder_dokumen' => '1ABC123xyz_folder',
    ]);

    RiwayatPendidikan::create([
        'anak_id' => $anak->id,
        'tahun_ajaran' => '2025/2026',
        'tanggal_penetapan' => '2025-07-15',
        'tingkat' => Tingkat::SD,
        'kelas' => '5',
        'nama_sekolah' => 'SD Muhammadiyah 1',
        'status_program' => StatusProgram::Aktif,
    ]);

    Livewire::test(ProfilAnak::class, ['id_anak' => $anak->id_anak])
        ->assertSuccessful()
        ->assertSee('Ahmad Dahlan')
        ->assertSee('SD Muhammadiyah 1')
        ->assertSee('Buka Folder Drive Anak');
});

test('child without education history renders without error and shows fallback message', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    actingAs($admin);

    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak Tanpa Riwayat',
        'jenis_kelamin' => JenisKelamin::Perempuan,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2018-01-01',
        'area_aa' => 'Area Barat',
        'id_folder_dokumen' => null,
    ]);

    Livewire::test(ProfilAnak::class, ['id_anak' => $anak->id_anak])
        ->assertSuccessful()
        ->assertSee('Belum ada riwayat pendidikan')
        ->assertSee('Folder Drive Belum Diisi');
});

test('pic accessing child of different area gets 403', function () {
    $picBarat = User::factory()->create([
        'role' => Role::Pic,
        'area_aa' => 'Area Barat',
        'is_active' => true,
    ]);

    $anakTimur = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak Timur',
        'jenis_kelamin' => JenisKelamin::Perempuan,
        'tempat_lahir' => 'Surabaya',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Timur',
    ]);

    actingAs($picBarat);

    // Livewire mount with id_anak of different area throws 403
    Livewire::test(ProfilAnak::class, ['id_anak' => $anakTimur->id_anak])
        ->assertForbidden();
});

test('viewer sees masked kk on profile page', function () {
    $viewer = User::factory()->create([
        'role' => Role::Viewer,
        'is_active' => true,
    ]);

    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak KK Masked',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-01-01',
        'no_kk' => '3201234567891234',
        'area_aa' => 'Area Barat',
    ]);

    actingAs($viewer);

    Livewire::test(ProfilAnak::class, ['id_anak' => $anak->id_anak])
        ->assertSuccessful()
        ->assertSee('************1234')
        ->assertDontSee('3201234567891234');
});
