<?php

use App\Enums\Role;
use App\Models\MasterAnak;
use App\Models\RiwayatPendidikan;
use App\Models\User;
use App\Policies\MasterAnakPolicy;
use App\Policies\RiwayatPendidikanPolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function makeUser(Role $role, ?string $area = null): User
{
    return User::factory()->create([
        'role' => $role,
        'area_aa' => $area,
        'is_active' => true,
    ]);
}

function makeAnak(string $area = 'Wilayah Barat'): MasterAnak
{
    return MasterAnak::create([
        'tanggal_terdaftar' => '2025-07-01',
        'nama_anak' => 'Anak Uji',
        'jenis_kelamin' => 'Laki-laki',
        'tempat_lahir' => 'Tangerang',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => $area,
    ]);
}

// ── MasterAnakPolicy ────────────────────────────────────────────────

test('MasterAnakPolicy: admin memiliki akses penuh CRUD, restore, dan forceDelete', function () {
    $policy = new MasterAnakPolicy();
    $admin = makeUser(Role::Admin);
    $anak = makeAnak('Wilayah Barat');

    expect($policy->viewAny($admin))->toBeTrue()
        ->and($policy->view($admin, $anak))->toBeTrue()
        ->and($policy->create($admin))->toBeTrue()
        ->and($policy->update($admin, $anak))->toBeTrue()
        ->and($policy->delete($admin, $anak))->toBeTrue()
        ->and($policy->restore($admin, $anak))->toBeTrue()
        ->and($policy->forceDelete($admin, $anak))->toBeTrue();
});

test('MasterAnakPolicy: PIC hanya bisa view dan update anak di areanya sendiri', function () {
    $policy = new MasterAnakPolicy();
    $picBarat = makeUser(Role::Pic, 'Wilayah Barat');
    $anakBarat = makeAnak('Wilayah Barat');
    $anakTimur = makeAnak('Wilayah Timur');

    expect($policy->viewAny($picBarat))->toBeTrue()
        ->and($policy->create($picBarat))->toBeTrue()
        ->and($policy->view($picBarat, $anakBarat))->toBeTrue()
        ->and($policy->update($picBarat, $anakBarat))->toBeTrue()
        ->and($policy->view($picBarat, $anakTimur))->toBeFalse()
        ->and($policy->update($picBarat, $anakTimur))->toBeFalse();
});

test('MasterAnakPolicy: PIC tidak boleh delete, restore, atau forceDelete anak', function () {
    $policy = new MasterAnakPolicy();
    $pic = makeUser(Role::Pic, 'Wilayah Barat');
    $anak = makeAnak('Wilayah Barat');

    expect($policy->delete($pic, $anak))->toBeFalse()
        ->and($policy->restore($pic, $anak))->toBeFalse()
        ->and($policy->forceDelete($pic, $anak))->toBeFalse();
});

test('MasterAnakPolicy: Viewer hanya boleh viewAny dan view (read-only)', function () {
    $policy = new MasterAnakPolicy();
    $viewer = makeUser(Role::Viewer);
    $anak = makeAnak('Wilayah Barat');

    expect($policy->viewAny($viewer))->toBeTrue()
        ->and($policy->view($viewer, $anak))->toBeTrue()
        ->and($policy->create($viewer))->toBeFalse()
        ->and($policy->update($viewer, $anak))->toBeFalse()
        ->and($policy->delete($viewer, $anak))->toBeFalse()
        ->and($policy->restore($viewer, $anak))->toBeFalse()
        ->and($policy->forceDelete($viewer, $anak))->toBeFalse();
});

// ── RiwayatPendidikanPolicy ─────────────────────────────────────────

test('RiwayatPendidikanPolicy: admin boleh CRUD dan hapus riwayat', function () {
    $policy = new RiwayatPendidikanPolicy();
    $admin = makeUser(Role::Admin);
    $anak = makeAnak('Wilayah Barat');
    $riwayat = RiwayatPendidikan::create([
        'anak_id' => $anak->id,
        'tahun_ajaran' => '2025/2026',
        'tanggal_penetapan' => '2025-07-01',
        'tingkat' => 'SD',
        'kelas' => '4',
        'nama_sekolah' => 'SDN 1',
        'status_program' => 'Aktif',
        'pic_input' => $admin->id,
    ]);

    expect($policy->view($admin, $riwayat))->toBeTrue()
        ->and($policy->create($admin))->toBeTrue()
        ->and($policy->update($admin, $riwayat))->toBeTrue()
        ->and($policy->delete($admin, $riwayat))->toBeTrue();
});

test('RiwayatPendidikanPolicy: PIC ditolak view/update riwayat anak area lain dan tidak bisa delete', function () {
    $policy = new RiwayatPendidikanPolicy();
    $picBarat = makeUser(Role::Pic, 'Wilayah Barat');
    $anakTimur = makeAnak('Wilayah Timur');
    $riwayatTimur = RiwayatPendidikan::create([
        'anak_id' => $anakTimur->id,
        'tahun_ajaran' => '2025/2026',
        'tanggal_penetapan' => '2025-07-01',
        'tingkat' => 'SD',
        'kelas' => '4',
        'nama_sekolah' => 'SDN 2',
        'status_program' => 'Aktif',
        'pic_input' => $picBarat->id,
    ]);

    expect($policy->view($picBarat, $riwayatTimur))->toBeFalse()
        ->and($policy->update($picBarat, $riwayatTimur))->toBeFalse()
        ->and($policy->delete($picBarat, $riwayatTimur))->toBeFalse();
});

test('RiwayatPendidikanPolicy: Viewer tidak bisa create, update, atau delete', function () {
    $policy = new RiwayatPendidikanPolicy();
    $viewer = makeUser(Role::Viewer);
    $anak = makeAnak('Wilayah Barat');
    $riwayat = RiwayatPendidikan::create([
        'anak_id' => $anak->id,
        'tahun_ajaran' => '2025/2026',
        'tanggal_penetapan' => '2025-07-01',
        'tingkat' => 'SD',
        'kelas' => '4',
        'nama_sekolah' => 'SDN 1',
        'status_program' => 'Aktif',
        'pic_input' => $viewer->id,
    ]);

    expect($policy->view($viewer, $riwayat))->toBeTrue()
        ->and($policy->create($viewer))->toBeFalse()
        ->and($policy->update($viewer, $riwayat))->toBeFalse()
        ->and($policy->delete($viewer, $riwayat))->toBeFalse();
});

// ── UserPolicy ──────────────────────────────────────────────────────

test('UserPolicy: hanya Admin yang bisa viewAny, create, update, dan delete user lain', function () {
    $policy = new UserPolicy();
    $admin = makeUser(Role::Admin);
    $otherUser = makeUser(Role::Pic, 'Wilayah Barat');
    $viewer = makeUser(Role::Viewer);

    expect($policy->viewAny($admin))->toBeTrue()
        ->and($policy->create($admin))->toBeTrue()
        ->and($policy->update($admin, $otherUser))->toBeTrue()
        ->and($policy->delete($admin, $otherUser))->toBeTrue()
        ->and($policy->delete($admin, $admin))->toBeFalse()
        ->and($policy->viewAny($otherUser))->toBeFalse()
        ->and($policy->create($otherUser))->toBeFalse()
        ->and($policy->update($otherUser, $viewer))->toBeFalse()
        ->and($policy->viewAny($viewer))->toBeFalse()
        ->and($policy->create($viewer))->toBeFalse();
});
