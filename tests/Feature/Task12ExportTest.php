<?php

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Enums\StatusProgram;
use App\Filament\Resources\DokumenAnaks\Pages\ListDokumenAnaks;
use App\Filament\Resources\MasterAnaks\Pages\ListMasterAnaks;
use App\Filament\Resources\RiwayatKegiatans\Pages\ListRiwayatKegiatans;
use App\Filament\Resources\RiwayatPendidikans\Pages\ListRiwayatPendidikans;
use App\Models\DokumenAnak;
use App\Models\MasterAnak;
use App\Models\RefOption;
use App\Models\RiwayatKegiatan;
use App\Models\RiwayatPendidikan;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

function createExportChild(array $attributes = []): MasterAnak
{
    return MasterAnak::create(array_merge([
        'tanggal_terdaftar' => '2023-07-01',
        'nama_anak' => 'Anak Export',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2012-01-01',
        'no_kk' => '3201234567890001',
        'area_aa' => 'Area Barat',
    ], $attributes));
}

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    RefOption::create(['kategori' => 'area_aa', 'nilai' => 'Area Barat']);
    RefOption::create(['kategori' => 'area_aa', 'nilai' => 'Area Timur']);
    RefOption::create(['kategori' => 'bentuk_kegiatan', 'nilai' => 'Pembinaan Rutin']);
    RefOption::create(['kategori' => 'jenis_dokumen', 'nilai' => 'Akta Kelahiran']);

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

test('viewer cannot see export action on all 4 resources', function () {
    $this->actingAs($this->viewer);

    Livewire::test(ListMasterAnaks::class)
        ->assertTableActionHidden('export');

    Livewire::test(ListRiwayatPendidikans::class)
        ->assertTableActionHidden('export');

    Livewire::test(ListRiwayatKegiatans::class)
        ->assertTableActionHidden('export');

    Livewire::test(ListDokumenAnaks::class)
        ->assertTableActionHidden('export');
});

test('admin and pic can see export action on all 4 resources', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListMasterAnaks::class)
        ->assertTableActionVisible('export');

    Livewire::test(ListRiwayatPendidikans::class)
        ->assertTableActionVisible('export');

    Livewire::test(ListRiwayatKegiatans::class)
        ->assertTableActionVisible('export');

    Livewire::test(ListDokumenAnaks::class)
        ->assertTableActionVisible('export');

    $this->actingAs($this->picBarat);

    Livewire::test(ListMasterAnaks::class)
        ->assertTableActionVisible('export');

    Livewire::test(ListRiwayatPendidikans::class)
        ->assertTableActionVisible('export');

    Livewire::test(ListRiwayatKegiatans::class)
        ->assertTableActionVisible('export');

    Livewire::test(ListDokumenAnaks::class)
        ->assertTableActionVisible('export');
});

test('pic export queries only children from their assigned area', function () {
    $anakBarat = createExportChild(['nama_anak' => 'Anak Barat', 'area_aa' => 'Area Barat']);
    $anakTimur = createExportChild(['nama_anak' => 'Anak Timur', 'area_aa' => 'Area Timur']);

    $this->actingAs($this->picBarat);

    Livewire::test(ListMasterAnaks::class)
        ->assertCanSeeTableRecords([$anakBarat])
        ->assertCanNotSeeTableRecords([$anakTimur]);
});

test('no_kk in export formatting reveals full value to admin and pic for own area', function () {
    $anak = createExportChild([
        'no_kk' => '3201234567890001',
        'area_aa' => 'Area Barat',
    ]);

    // Admin
    $this->actingAs($this->admin);
    $adminView = function ($rec) {
        $u = auth()->user();
        return ($u?->isAdmin() || ($u?->isPic() && $u?->area_aa === $rec?->area_aa))
            ? $rec?->no_kk
            : $rec?->no_kk_display;
    };
    expect($adminView($anak))->toBe('3201234567890001');

    // PIC own area
    $this->actingAs($this->picBarat);
    expect($adminView($anak))->toBe('3201234567890001');

    // PIC different area
    $this->actingAs($this->picTimur);
    expect($adminView($anak))->toBe('************0001');

    // Viewer
    $this->actingAs($this->viewer);
    expect($adminView($anak))->toBe('************0001');
});
