<?php

use App\Enums\JenisKelamin;
use App\Enums\PeristiwaPendidikan;
use App\Enums\Role;
use App\Enums\StatusProgram;
use App\Filament\Pages\KenaikanTahunAjaran;
use App\Models\MasterAnak;
use App\Models\RefOption;
use App\Models\RiwayatPendidikan;
use App\Models\User;
use App\Support\KenaikanKelasService;
use App\Support\TahunAjaran;
use Livewire\Livewire;

function createTestAnak(array $attributes = []): MasterAnak
{
    return MasterAnak::create(array_merge([
        'tanggal_terdaftar' => '2023-07-01',
        'nama_anak' => 'Anak Test',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2012-01-01',
        'area_aa' => 'Area Barat',
    ], $attributes));
}

beforeEach(function () {
    RefOption::create(['kategori' => 'area_aa', 'nilai' => 'Area Barat']);
    RefOption::create(['kategori' => 'area_aa', 'nilai' => 'Area Timur']);

    $this->admin = User::factory()->create([
        'role' => Role::Admin,
        'is_active' => true,
    ]);

    $this->picBarat = User::factory()->create([
        'role' => Role::Pic,
        'area_aa' => 'Area Barat',
        'is_active' => true,
    ]);

    $this->picTimur = User::factory()->create([
        'role' => Role::Pic,
        'area_aa' => 'Area Timur',
        'is_active' => true,
    ]);

    $this->viewer = User::factory()->create([
        'role' => Role::Viewer,
        'is_active' => true,
    ]);
});

test('viewer receives 403 when accessing kenaikan kelas wizard', function () {
    $this->actingAs($this->viewer);

    $this->get(KenaikanTahunAjaran::getUrl())
        ->assertForbidden();
});

test('proposal defaults match spec rules for all educational levels and skips cuti', function () {
    $service = app(KenaikanKelasService::class);
    $taAsal = '2023/2024';

    // 1. Regular class (SD 3)
    $anak1 = createTestAnak(['nama_anak' => 'Anak SD Biasa']);
    RiwayatPendidikan::create([
        'anak_id' => $anak1->id,
        'tahun_ajaran' => $taAsal,
        'tingkat' => 'SD',
        'kelas' => 3,
        'nama_sekolah' => 'SDN 1',
        'status_program' => StatusProgram::Aktif->value,
        'tanggal_penetapan' => '2023-07-10',
    ]);

    // 2. SD 6 (graduation to SMP)
    $anak2 = createTestAnak(['nama_anak' => 'Anak SD 6']);
    RiwayatPendidikan::create([
        'anak_id' => $anak2->id,
        'tahun_ajaran' => $taAsal,
        'tingkat' => 'SD',
        'kelas' => 6,
        'nama_sekolah' => 'SDN 1',
        'status_program' => StatusProgram::Aktif->value,
        'tanggal_penetapan' => '2023-07-10',
    ]);

    // 3. SMP 9 (graduation to SMA)
    $anak3 = createTestAnak(['nama_anak' => 'Anak SMP 9']);
    RiwayatPendidikan::create([
        'anak_id' => $anak3->id,
        'tahun_ajaran' => $taAsal,
        'tingkat' => 'SMP',
        'kelas' => 9,
        'nama_sekolah' => 'SMPN 1',
        'status_program' => StatusProgram::Aktif->value,
        'tanggal_penetapan' => '2023-07-10',
    ]);

    // 4. SMA 12 (Graduation from program)
    $anak4 = createTestAnak(['nama_anak' => 'Anak SMA 12']);
    RiwayatPendidikan::create([
        'anak_id' => $anak4->id,
        'tahun_ajaran' => $taAsal,
        'tingkat' => 'SMA',
        'kelas' => 12,
        'nama_sekolah' => 'SMAN 1',
        'status_program' => StatusProgram::Aktif->value,
        'tanggal_penetapan' => '2023-07-10',
    ]);

    // 5. Lainnya (Manual)
    $anak5 = createTestAnak(['nama_anak' => 'Anak Lainnya']);
    RiwayatPendidikan::create([
        'anak_id' => $anak5->id,
        'tahun_ajaran' => $taAsal,
        'tingkat' => 'Lainnya',
        'kelas' => 1,
        'nama_sekolah' => 'PKBM 1',
        'status_program' => StatusProgram::Aktif->value,
        'tanggal_penetapan' => '2023-07-10',
    ]);

    // 6. Cuti (Should be skipped)
    $anak6 = createTestAnak(['nama_anak' => 'Anak Cuti']);
    RiwayatPendidikan::create([
        'anak_id' => $anak6->id,
        'tahun_ajaran' => $taAsal,
        'tingkat' => 'SD',
        'kelas' => 2,
        'nama_sekolah' => 'SDN 1',
        'status_program' => StatusProgram::Cuti->value,
        'tanggal_penetapan' => '2023-07-10',
    ]);

    $result = $service->getProposals($taAsal);

    expect($result['cuti_dilewati'])->toBe(1);
    expect($result['proposals'])->toHaveCount(5);

    $proposals = collect($result['proposals'])->keyBy('anak_id');

    // Check SD 3 -> SD 4
    expect($proposals[$anak1->id]['hasil'])->toBe(PeristiwaPendidikan::NaikKelas->value)
        ->and($proposals[$anak1->id]['tingkat_baru'])->toBe('SD')
        ->and($proposals[$anak1->id]['kelas_baru'])->toBe(4)
        ->and($proposals[$anak1->id]['sekolah_baru'])->toBe('SDN 1');

    // Check SD 6 -> SMP 7
    expect($proposals[$anak2->id]['hasil'])->toBe(PeristiwaPendidikan::NaikKelas->value)
        ->and($proposals[$anak2->id]['tingkat_baru'])->toBe('SMP')
        ->and($proposals[$anak2->id]['kelas_baru'])->toBe(7)
        ->and($proposals[$anak2->id]['sekolah_wajib'])->toBeTrue();

    // Check SMP 9 -> SMA 10
    expect($proposals[$anak3->id]['hasil'])->toBe(PeristiwaPendidikan::NaikKelas->value)
        ->and($proposals[$anak3->id]['tingkat_baru'])->toBe('SMA')
        ->and($proposals[$anak3->id]['kelas_baru'])->toBe(10)
        ->and($proposals[$anak3->id]['sekolah_wajib'])->toBeTrue();

    // Check SMA 12 -> Lulus
    expect($proposals[$anak4->id]['hasil'])->toBe(PeristiwaPendidikan::Lulus->value)
        ->and($proposals[$anak4->id]['tingkat_baru'])->toBeNull();

    // Check Lainnya -> Manual
    expect($proposals[$anak5->id]['is_manual'])->toBeTrue()
        ->and($proposals[$anak5->id]['hasil'])->toBeNull();
});

test('pic proposal only includes children from their own area', function () {
    $service = app(KenaikanKelasService::class);
    $taAsal = '2023/2024';

    $anakBarat = createTestAnak(['nama_anak' => 'Barat', 'area_aa' => 'Area Barat']);
    RiwayatPendidikan::create([
        'anak_id' => $anakBarat->id,
        'tahun_ajaran' => $taAsal,
        'tingkat' => 'SD',
        'kelas' => 2,
        'nama_sekolah' => 'SDN 1',
        'status_program' => StatusProgram::Aktif->value,
        'tanggal_penetapan' => '2023-07-10',
    ]);

    $anakTimur = createTestAnak(['nama_anak' => 'Timur', 'area_aa' => 'Area Timur']);
    RiwayatPendidikan::create([
        'anak_id' => $anakTimur->id,
        'tahun_ajaran' => $taAsal,
        'tingkat' => 'SD',
        'kelas' => 2,
        'nama_sekolah' => 'SDN 2',
        'status_program' => StatusProgram::Aktif->value,
        'tanggal_penetapan' => '2023-07-10',
    ]);

    $resultBarat = $service->getProposals($taAsal, null, $this->picBarat);
    expect($resultBarat['proposals'])->toHaveCount(1)
        ->and($resultBarat['proposals'][0]['anak_id'])->toBe($anakBarat->id);
});

test('service execution is atomic and rolls back when any row fails', function () {
    $service = app(KenaikanKelasService::class);
    $taAsal = '2023/2024';
    $taTujuan = '2024/2025';

    $anak1 = createTestAnak(['nama_anak' => 'Valid Anak']);
    RiwayatPendidikan::create([
        'anak_id' => $anak1->id,
        'tahun_ajaran' => $taAsal,
        'tingkat' => 'SD',
        'kelas' => 2,
        'nama_sekolah' => 'SDN 1',
        'status_program' => StatusProgram::Aktif->value,
        'tanggal_penetapan' => '2023-07-10',
    ]);

    $anak2 = createTestAnak(['nama_anak' => 'Invalid Anak']);
    RiwayatPendidikan::create([
        'anak_id' => $anak2->id,
        'tahun_ajaran' => $taAsal,
        'tingkat' => 'SD',
        'kelas' => 3,
        'nama_sekolah' => 'SDN 1',
        'status_program' => StatusProgram::Aktif->value,
        'tanggal_penetapan' => '2023-07-10',
    ]);

    $items = [
        [
            'anak_id' => $anak1->id,
            'hasil' => 'Naik Kelas',
            'tingkat_baru' => 'SD',
            'kelas_baru' => 3,
            'sekolah_baru' => 'SDN 1',
        ],
        [
            'anak_id' => $anak2->id,
            'hasil' => 'Putus Sekolah',
            'alasan_berhenti' => '', // GAGAL karena alasan berhenti wajib
        ],
    ];

    expect(fn () => $service->execute($taAsal, $taTujuan, $items, $this->admin->id))
        ->toThrow(InvalidArgumentException::class);

    // Rollback check: no record created in taTujuan
    expect(RiwayatPendidikan::where('tahun_ajaran', $taTujuan)->count())->toBe(0);

    // Rollback check: taAsal not updated
    $anak1Asal = RiwayatPendidikan::where('anak_id', $anak1->id)->where('tahun_ajaran', $taAsal)->first();
    expect($anak1Asal->peristiwa_pendidikan)->toBeNull();
});

test('service execution is idempotent when run twice', function () {
    $service = app(KenaikanKelasService::class);
    $taAsal = '2023/2024';
    $taTujuan = '2024/2025';

    $anak = createTestAnak(['nama_anak' => 'Idempotent Child']);
    RiwayatPendidikan::create([
        'anak_id' => $anak->id,
        'tahun_ajaran' => $taAsal,
        'tingkat' => 'SD',
        'kelas' => 2,
        'nama_sekolah' => 'SDN 1',
        'status_program' => StatusProgram::Aktif->value,
        'tanggal_penetapan' => '2023-07-10',
    ]);

    $items = [
        [
            'anak_id' => $anak->id,
            'hasil' => 'Naik Kelas',
            'tingkat_baru' => 'SD',
            'kelas_baru' => 3,
            'sekolah_baru' => 'SDN 1',
        ],
    ];

    // First run
    $res1 = $service->execute($taAsal, $taTujuan, $items, $this->admin->id);
    expect($res1['created'])->toBe(1);
    expect(RiwayatPendidikan::where('anak_id', $anak->id)->where('tahun_ajaran', $taTujuan)->count())->toBe(1);

    // Second run with same items
    $res2 = $service->execute($taAsal, $taTujuan, $items, $this->admin->id);
    expect($res2['created'])->toBe(0);
    expect(RiwayatPendidikan::where('anak_id', $anak->id)->where('tahun_ajaran', $taTujuan)->count())->toBe(1);
});

test('graduation outcome sets status program lulus and is reflected in lulus sma count', function () {
    $service = app(KenaikanKelasService::class);
    $taAsal = '2023/2024';
    $taTujuan = '2024/2025';

    $anak = createTestAnak(['nama_anak' => 'Lulusan SMA']);
    $riwayatAsal = RiwayatPendidikan::create([
        'anak_id' => $anak->id,
        'tahun_ajaran' => $taAsal,
        'tingkat' => 'SMA',
        'kelas' => 12,
        'nama_sekolah' => 'SMAN 1',
        'status_program' => StatusProgram::Aktif->value,
        'tanggal_penetapan' => '2023-07-10',
    ]);

    $items = [
        [
            'anak_id' => $anak->id,
            'hasil' => PeristiwaPendidikan::Lulus->value,
        ],
    ];

    $service->execute($taAsal, $taTujuan, $items, $this->admin->id);

    $riwayatAsal->refresh();
    expect($riwayatAsal->status_program)->toBe(StatusProgram::Lulus)
        ->and($riwayatAsal->peristiwa_pendidikan)->toBe(PeristiwaPendidikan::Lulus);

    // Lulus SMA count on taAsal
    $lulusSmaCount = RiwayatPendidikan::where('tahun_ajaran', $taAsal)
        ->where('peristiwa_pendidikan', 'Lulus')
        ->whereIn('tingkat', ['SMA', 'SMK'])
        ->count();

    expect($lulusSmaCount)->toBe(1);
});
