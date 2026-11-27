<?php

use App\Enums\Role;
use App\Models\MasterAnak;
use App\Models\RiwayatPendidikan;
use App\Models\User;
use App\Support\KenaikanKelasService;
use App\Support\MaskKk;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('Wizard KenaikanKelas idempotent jika dijalankan dua kali secara berurutan', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    $this->actingAs($admin);

    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2024-07-01',
        'nama_anak' => 'Rizky Pratama',
        'jenis_kelamin' => 'Laki-laki',
        'tempat_lahir' => 'Tangerang',
        'tanggal_lahir' => '2014-03-12',
        'area_aa' => 'Wilayah Barat',
    ]);

    $riwayatAsal = RiwayatPendidikan::create([
        'anak_id' => $anak->id,
        'tahun_ajaran' => '2025/2026',
        'tanggal_penetapan' => '2025-07-01',
        'tingkat' => 'SD',
        'kelas' => '4',
        'nama_sekolah' => 'SDN 1 Pamulang',
        'status_program' => 'Aktif',
        'pic_input' => $admin->id,
    ]);

    $service = app(KenaikanKelasService::class);
    $proposals = [[
        'anak_id' => $anak->id,
        'riwayat_asal_id' => $riwayatAsal->id,
        'hasil' => 'Naik Kelas',
        'tingkat_baru' => 'SD',
        'kelas_baru' => '5',
        'sekolah_baru' => 'SDN 1 Pamulang',
        'alasan_berhenti' => null,
    ]];

    $first = $service->execute('2025/2026', '2026/2027', $proposals, $admin->id);
    $second = $service->execute('2025/2026', '2026/2027', $proposals, $admin->id);

    expect($first['created'])->toBe(1)
        ->and($second['created'])->toBe(0)
        ->and(RiwayatPendidikan::where('anak_id', $anak->id)->where('tahun_ajaran', '2026/2027')->count())->toBe(1);
});

test('Export no_kk masking membedakan Admin, PIC area sendiri, PIC area lain, dan Viewer', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    $picBarat = User::factory()->create(['role' => Role::Pic, 'area_aa' => 'Wilayah Barat', 'is_active' => true]);
    $picTimur = User::factory()->create(['role' => Role::Pic, 'area_aa' => 'Wilayah Timur', 'is_active' => true]);
    $viewer = User::factory()->create(['role' => Role::Viewer, 'is_active' => true]);

    $rawKk = '3201010101015678';

    expect(MaskKk::maskForUser($rawKk, $admin, 'Wilayah Barat'))->toBe($rawKk)
        ->and(MaskKk::maskForUser($rawKk, $picBarat, 'Wilayah Barat'))->toBe($rawKk)
        ->and(MaskKk::maskForUser($rawKk, $picTimur, 'Wilayah Barat'))->toBe('************5678')
        ->and(MaskKk::maskForUser($rawKk, $viewer, 'Wilayah Barat'))->toBe('************5678');
});
