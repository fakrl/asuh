<?php

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Models\MasterAnak;
use App\Models\RefOption;
use App\Models\User;
use Filament\Facades\Filament;
use Spatie\Activitylog\Models\Activity;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    RefOption::firstOrCreate([
        'kategori' => 'area_aa',
        'nilai' => 'Area Barat',
    ], ['is_active' => true]);
});

test('changes to child name are recorded in activity log with causer and dirty values', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    actingAs($admin);

    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Nama Awal',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Barat',
    ]);

    $anak->update(['nama_anak' => 'Nama Baru']);

    $log = Activity::forSubject($anak)
        ->where('event', 'updated')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->causer_id)->toBe($admin->id)
        ->and($log->properties['old']['nama_anak'])->toBe('Nama Awal')
        ->and($log->properties['attributes']['nama_anak'])->toBe('Nama Baru');
});

test('no_kk is never recorded with real digits in activity log and always replaced with diubah', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    actingAs($admin);

    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak KK Rahasia',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-01-01',
        'no_kk' => '3201234567891111',
        'area_aa' => 'Area Barat',
    ]);

    $anak->update(['no_kk' => '3201234567892222']);

    $log = Activity::forSubject($anak)
        ->where('event', 'updated')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->properties['attributes']['no_kk'])->toBe('[diubah]')
        ->and($log->properties['old']['no_kk'])->toBe('[diubah]');

    // Pastikan tidak ada string digit asli di seluruh kolom properties JSON
    $rawLog = Activity::find($log->id);
    expect((string) $rawLog)->not->toContain('3201234567891111')
        ->and((string) $rawLog)->not->toContain('3201234567892222');
});

test('admin can access activity logs while pic and viewer get 403', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    $pic = User::factory()->create(['role' => Role::Pic, 'area_aa' => 'Area Barat', 'is_active' => true]);
    $viewer = User::factory()->create(['role' => Role::Viewer, 'is_active' => true]);

    actingAs($admin);
    get(ActivityLogResource::getUrl('index'))->assertSuccessful();

    actingAs($pic);
    get(ActivityLogResource::getUrl('index'))->assertForbidden();

    actingAs($viewer);
    get(ActivityLogResource::getUrl('index'))->assertForbidden();
});
