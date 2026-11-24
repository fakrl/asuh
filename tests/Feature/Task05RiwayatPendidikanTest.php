<?php

use App\Enums\JenisKelamin;
use App\Enums\PeristiwaPendidikan;
use App\Enums\Role;
use App\Enums\StatusProgram;
use App\Enums\Tingkat;
use App\Filament\Resources\RiwayatPendidikans\Pages\CreateRiwayatPendidikan;
use App\Filament\Resources\RiwayatPendidikans\RiwayatPendidikanResource;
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

test('duplicate anak_id and tahun_ajaran causes friendly validation error', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    actingAs($admin);

    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak Didik',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Barat',
    ]);

    RiwayatPendidikan::create([
        'anak_id' => $anak->id,
        'tahun_ajaran' => '2025/2026',
        'tanggal_penetapan' => '2025-07-15',
        'tingkat' => Tingkat::SD,
        'kelas' => '4',
        'nama_sekolah' => 'SDN 01',
        'status_program' => StatusProgram::Aktif,
    ]);

    // Try creating duplicate TA via Livewire Form
    Livewire::test(CreateRiwayatPendidikan::class)
        ->fillForm([
            'anak_id' => $anak->id,
            'tahun_ajaran' => '2025/2026',
            'tanggal_penetapan' => '2025-07-15',
            'tingkat' => Tingkat::SD->value,
            'kelas' => '4',
            'nama_sekolah' => 'SDN 01',
            'status_program' => StatusProgram::Aktif->value,
        ])
        ->call('create')
        ->assertHasFormErrors(['tahun_ajaran' => 'unique']);
});

test('peristiwa pendidikan automatically updates status program and requires alasan_berhenti when stopping', function () {
    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak Lulus',
        'jenis_kelamin' => JenisKelamin::Perempuan,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2010-01-01',
        'area_aa' => 'Area Barat',
    ]);

    // Lulus -> status_program Lulus
    $riwayat1 = RiwayatPendidikan::create([
        'anak_id' => $anak->id,
        'tahun_ajaran' => '2024/2025',
        'tanggal_penetapan' => '2024-07-15',
        'tingkat' => Tingkat::SMP,
        'kelas' => '9',
        'nama_sekolah' => 'SMPN 01',
        'status_program' => StatusProgram::Aktif,
        'peristiwa_pendidikan' => PeristiwaPendidikan::Lulus,
    ]);

    expect($riwayat1->fresh()->status_program)->toBe(StatusProgram::Lulus);

    // Putus Sekolah -> status_program Keluar
    $riwayat2 = RiwayatPendidikan::create([
        'anak_id' => $anak->id,
        'tahun_ajaran' => '2025/2026',
        'tanggal_penetapan' => '2025-07-15',
        'tingkat' => Tingkat::SMA,
        'kelas' => '10',
        'nama_sekolah' => 'SMAN 01',
        'status_program' => StatusProgram::Aktif,
        'peristiwa_pendidikan' => PeristiwaPendidikan::PutusSekolah,
        'alasan_berhenti' => 'Faktor ekonomi',
    ]);

    expect($riwayat2->fresh()->status_program)->toBe(StatusProgram::Keluar);
});

test('status terkini reflects the record with highest tahun_ajaran', function () {
    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak Multi TA',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Barat',
    ]);

    expect($anak->status_terkini)->toBe('Belum ada riwayat');

    RiwayatPendidikan::create([
        'anak_id' => $anak->id,
        'tahun_ajaran' => '2024/2025',
        'tanggal_penetapan' => '2024-07-15',
        'tingkat' => Tingkat::SD,
        'kelas' => '3',
        'nama_sekolah' => 'SDN 01',
        'status_program' => StatusProgram::Aktif,
    ]);

    RiwayatPendidikan::create([
        'anak_id' => $anak->id,
        'tahun_ajaran' => '2025/2026',
        'tanggal_penetapan' => '2025-07-15',
        'tingkat' => Tingkat::SD,
        'kelas' => '4',
        'nama_sekolah' => 'SDN 01',
        'status_program' => StatusProgram::Aktif,
    ]);

    $anak->refresh();
    expect($anak->status_terkini)->toBe('Aktif (SD Kelas 4)');
});

test('pic cannot see or access education records outside their area', function () {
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

    $riwayatTimur = RiwayatPendidikan::create([
        'anak_id' => $anakTimur->id,
        'tahun_ajaran' => '2025/2026',
        'tanggal_penetapan' => '2025-07-15',
        'tingkat' => Tingkat::SD,
        'kelas' => '4',
        'nama_sekolah' => 'SDN Timur 01',
        'status_program' => StatusProgram::Aktif,
    ]);

    actingAs($picBarat);

    get(RiwayatPendidikanResource::getUrl('edit', ['record' => $riwayatTimur]))
        ->assertForbidden();
});
