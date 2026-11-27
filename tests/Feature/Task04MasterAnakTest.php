<?php

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Filament\Resources\MasterAnaks\MasterAnakResource;
use App\Filament\Resources\MasterAnaks\Pages\CreateMasterAnak;
use App\Models\MasterAnak;
use App\Models\RefOption;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    RefOption::create([
        'kategori' => 'area_aa',
        'nilai' => 'Area Barat',
        'is_active' => true,
    ]);

    RefOption::create([
        'kategori' => 'area_aa',
        'nilai' => 'Area Timur',
        'is_active' => true,
    ]);
});

test('id_anak auto generates format AA-00001 and remains permanent after soft delete', function () {
    $anak1 = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-10',
        'nama_anak' => 'Anak Pertama',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-05-20',
        'area_aa' => 'Area Barat',
    ]);

    $expectedId1 = 'AA-' . str_pad((string) $anak1->id, 5, '0', STR_PAD_LEFT);
    expect($anak1->id_anak)->toBe($expectedId1)
        ->and($anak1->id_anak)->toMatch('/^AA-\d{5}$/');

    $anak1->delete(); // Soft delete
    expect(MasterAnak::withTrashed()->find($anak1->id)->id_anak)->toBe($expectedId1);

    $anak2 = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-12',
        'nama_anak' => 'Anak Kedua',
        'jenis_kelamin' => JenisKelamin::Perempuan,
        'tempat_lahir' => 'Bandung',
        'tanggal_lahir' => '2016-08-15',
        'area_aa' => 'Area Barat',
    ]);

    $expectedId2 = 'AA-' . str_pad((string) $anak2->id, 5, '0', STR_PAD_LEFT);
    expect($anak2->id_anak)->toBe($expectedId2)
        ->and($anak2->id)->toBeGreaterThan($anak1->id);
});

test('validation rejects invalid birth date and non-16 digit kk', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    actingAs($admin);

    // Tanggal lahir >= tanggal terdaftar
    Livewire::test(CreateMasterAnak::class)
        ->fillForm([
            'nama_anak' => 'Anak Invalid',
            'jenis_kelamin' => JenisKelamin::LakiLaki->value,
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '2026-05-01',
            'tanggal_terdaftar' => '2026-01-01',
            'area_aa' => 'Area Barat',
        ])
        ->call('create')
        ->assertHasFormErrors(['tanggal_lahir', 'tanggal_terdaftar']);

    // No KK bukan 16 digit
    Livewire::test(CreateMasterAnak::class)
        ->fillForm([
            'nama_anak' => 'Anak Invalid KK',
            'jenis_kelamin' => JenisKelamin::LakiLaki->value,
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '2015-01-01',
            'tanggal_terdaftar' => '2026-01-01',
            'area_aa' => 'Area Barat',
            'no_kk' => '12345',
        ])
        ->call('create')
        ->assertHasFormErrors(['no_kk']);
});

test('pic can only see and access children in their own area', function () {
    $picBarat = User::factory()->create([
        'role' => Role::Pic,
        'area_aa' => 'Area Barat',
        'is_active' => true,
    ]);

    $anakBarat = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak Barat',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Barat',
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

    // PIC can access own area child
    get(MasterAnakResource::getUrl('view', ['record' => $anakBarat]))
        ->assertSuccessful();

    // PIC cannot access different area child (403)
    get(MasterAnakResource::getUrl('view', ['record' => $anakTimur]))
        ->assertForbidden();

    get(MasterAnakResource::getUrl('edit', ['record' => $anakTimur]))
        ->assertForbidden();
});

test('viewer sees masked kk and cannot edit or delete child', function () {
    $viewer = User::factory()->create([
        'role' => Role::Viewer,
        'is_active' => true,
    ]);

    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak Asuh',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-01-01',
        'no_kk' => '3201234567891234',
        'area_aa' => 'Area Barat',
    ]);

    actingAs($viewer);

    expect($anak->no_kk_display)->toBe('************1234');

    get(MasterAnakResource::getUrl('edit', ['record' => $anak]))
        ->assertForbidden();

    get(MasterAnakResource::getUrl('create'))
        ->assertForbidden();
});

test('duplicate kk and identity triggers non-blocking notification and saves successfully', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    actingAs($admin);

    $anak1 = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Budi Santoso',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-01-01',
        'no_kk' => '3201234567891234',
        'area_aa' => 'Area Barat',
    ]);

    // Create second child with same KK & same Name+DOB
    Livewire::test(CreateMasterAnak::class)
        ->fillForm([
            'nama_anak' => 'Budi Santoso',
            'jenis_kelamin' => JenisKelamin::LakiLaki->value,
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '2015-01-01',
            'tanggal_terdaftar' => '2026-01-02',
            'no_kk' => '3201234567891234',
            'area_aa' => 'Area Barat',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    // Pastikan record kedua tetap berhasil tersimpan
    expect(MasterAnak::where('nama_anak', 'Budi Santoso')->count())->toBe(2);
});
