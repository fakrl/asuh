<?php

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Enums\StatusDokumen;
use App\Filament\Resources\DokumenAnaks\DokumenAnakResource;
use App\Filament\Resources\DokumenAnaks\Pages\CreateDokumenAnak;
use App\Models\DokumenAnak;
use App\Models\MasterAnak;
use App\Models\RefOption;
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
        'kategori' => 'jenis_dokumen',
        'nilai' => 'Rapor',
    ], ['is_active' => true]);

    RefOption::firstOrCreate([
        'kategori' => 'jenis_dokumen',
        'nilai' => 'Akta Kelahiran',
    ], ['is_active' => true]);
});

test('status tersedia without link or with non google link is rejected', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    actingAs($admin);

    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak Dokumen',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Barat',
    ]);

    // Status Tersedia tanpa link
    Livewire::test(CreateDokumenAnak::class)
        ->fillForm([
            'anak_id' => $anak->id,
            'jenis_dokumen' => 'Rapor',
            'status_dokumen' => StatusDokumen::Tersedia->value,
            'link_dokumen' => null,
        ])
        ->call('create')
        ->assertHasFormErrors(['link_dokumen' => 'required']);

    // Status Tersedia dengan host non-Google
    Livewire::test(CreateDokumenAnak::class)
        ->fillForm([
            'anak_id' => $anak->id,
            'jenis_dokumen' => 'Rapor',
            'status_dokumen' => StatusDokumen::Tersedia->value,
            'link_dokumen' => 'https://dropbox.com/s/12345/rapor.pdf',
        ])
        ->call('create')
        ->assertHasFormErrors(['link_dokumen']);

    // Status Tersedia dengan Google Drive link valid => Sukses
    Livewire::test(CreateDokumenAnak::class)
        ->fillForm([
            'anak_id' => $anak->id,
            'jenis_dokumen' => 'Rapor',
            'status_dokumen' => StatusDokumen::Tersedia->value,
            'link_dokumen' => 'https://drive.google.com/file/d/1ABCxyz/view',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(DokumenAnak::where('anak_id', $anak->id)->where('status_dokumen', StatusDokumen::Tersedia)->exists())->toBeTrue();
});

test('pic cannot access documents of children outside their area', function () {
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

    $dokumenTimur = DokumenAnak::create([
        'anak_id' => $anakTimur->id,
        'jenis_dokumen' => 'Akta Kelahiran',
        'status_dokumen' => StatusDokumen::BelumTersedia,
    ]);

    actingAs($picBarat);

    get(DokumenAnakResource::getUrl('edit', ['record' => $dokumenTimur]))
        ->assertForbidden();
});
