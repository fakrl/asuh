<?php

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Enums\StatusProgram;
use App\Enums\Tingkat;
use App\Filament\Resources\RiwayatKegiatans\Pages\CreateRiwayatKegiatan;
use App\Filament\Resources\RiwayatKegiatans\RiwayatKegiatanResource;
use App\Models\MasterAnak;
use App\Models\RefOption;
use App\Models\RiwayatKegiatan;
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

    RefOption::firstOrCreate([
        'kategori' => 'bentuk_kegiatan',
        'nilai' => 'Home Visit',
    ], ['is_active' => true]);
});

test('tahun ajaran laporan defaults automatically from tanggal kegiatan', function () {
    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak Kegiatan',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Barat',
    ]);

    $kegiatan = RiwayatKegiatan::create([
        'anak_id' => $anak->id,
        'tanggal_kegiatan' => '2026-11-20',
        'bentuk_kegiatan' => 'Home Visit',
        'nama_kegiatan' => 'Kunjungan Rutin',
    ]);

    expect($kegiatan->tahun_ajaran_laporan)->toBe('2026/2027');
});

test('riwayat pendidikan of another child is rejected and bulan spp outside 1-12 is rejected', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    actingAs($admin);

    $anak1 = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak 1',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Barat',
    ]);

    $anak2 = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak 2',
        'jenis_kelamin' => JenisKelamin::Perempuan,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Barat',
    ]);

    $riwayatAnak2 = RiwayatPendidikan::create([
        'anak_id' => $anak2->id,
        'tahun_ajaran' => '2026/2027',
        'tanggal_penetapan' => '2026-07-15',
        'tingkat' => Tingkat::SD,
        'kelas' => '4',
        'nama_sekolah' => 'SDN 02',
        'status_program' => StatusProgram::Aktif,
    ]);

    // Test riwayat_pendidikan_id milik anak lain ditolak
    Livewire::test(CreateRiwayatKegiatan::class)
        ->fillForm([
            'anak_id' => $anak1->id,
            'tanggal_kegiatan' => '2026-10-10',
            'bentuk_kegiatan' => 'Home Visit',
            'nama_kegiatan' => 'Kunjungan Rumah',
            'riwayat_pendidikan_id' => $riwayatAnak2->id,
        ])
        ->call('create')
        ->assertHasFormErrors(['riwayat_pendidikan_id']);

    // Test bulan_spp di luar 1-12 ditolak
    Livewire::test(CreateRiwayatKegiatan::class)
        ->fillForm([
            'anak_id' => $anak1->id,
            'tanggal_kegiatan' => '2026-10-10',
            'bentuk_kegiatan' => 'Home Visit',
            'nama_kegiatan' => 'Kunjungan Rumah',
            'bulan_spp' => 13,
        ])
        ->call('create')
        ->assertHasFormErrors(['bulan_spp']);
});

test('pic cannot access activities of children outside their area', function () {
    $picBarat = User::factory()->create([
        'role' => Role::Pic,
        'area_aa' => 'Area Barat',
        'is_active' => true,
    ]);

    $anakTimur = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak Area Timur',
        'jenis_kelamin' => JenisKelamin::Perempuan,
        'tempat_lahir' => 'Surabaya',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Timur',
    ]);

    $kegiatanTimur = RiwayatKegiatan::create([
        'anak_id' => $anakTimur->id,
        'tanggal_kegiatan' => '2026-10-10',
        'bentuk_kegiatan' => 'Home Visit',
        'nama_kegiatan' => 'Kunjungan Timur',
    ]);

    actingAs($picBarat);

    get(RiwayatKegiatanResource::getUrl('edit', ['record' => $kegiatanTimur]))
        ->assertForbidden();
});

test('story text fields are stored completely without truncation', function () {
    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak Cerita',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Barat',
    ]);

    $longStory = str_repeat('Cerita perkembangan anak asuh sangat membanggakan. ', 200);

    $kegiatan = RiwayatKegiatan::create([
        'anak_id' => $anak->id,
        'tanggal_kegiatan' => '2026-10-10',
        'bentuk_kegiatan' => 'Home Visit',
        'nama_kegiatan' => 'Kunjungan Panjang',
        'cerita_home_visit' => $longStory,
    ]);

    expect($kegiatan->fresh()->cerita_home_visit)->toBe($longStory);
});
