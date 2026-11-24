<?php

use App\Enums\Role;
use App\Filament\Resources\RefOptions\Pages\CreateRefOption;
use App\Filament\Resources\RefOptions\RefOptionResource;
use App\Models\RefOption;
use App\Models\User;
use App\Support\DriveLink;
use App\Support\MaskKk;
use App\Support\TahunAjaran;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

test('tahun ajaran helper handles transition dates and validation accurately', function () {
    // Batas 30 Juni vs 1 Juli
    expect(TahunAjaran::fromDate('2026-06-30'))->toBe('2025/2026')
        ->and(TahunAjaran::fromDate('2026-07-01'))->toBe('2026/2027')
        ->and(TahunAjaran::fromDate('2026-11-24'))->toBe('2026/2027')
        ->and(TahunAjaran::fromDate('2027-03-10'))->toBe('2026/2027');

    // Next & Previous
    expect(TahunAjaran::next('2026/2027'))->toBe('2027/2028')
        ->and(TahunAjaran::previous('2026/2027'))->toBe('2025/2026');

    // Range
    [$start, $end] = TahunAjaran::range('2026/2027');
    expect($start->toDateString())->toBe('2026-07-01')
        ->and($end->toDateString())->toBe('2027-06-30');

    // Validation
    expect(TahunAjaran::isValid('2026/2027'))->toBeTrue()
        ->and(TahunAjaran::isValid('2026/2028'))->toBeFalse()
        ->and(TahunAjaran::isValid('2026-2027'))->toBeFalse()
        ->and(TahunAjaran::isValid('random-string'))->toBeFalse();
});

test('drive link helper extracts folder id and rejects non-drive links', function () {
    $folderId = '1ABC123xyz_test-abc99';

    // Standard folder URL
    expect(DriveLink::extractFolderId("https://drive.google.com/drive/folders/{$folderId}"))
        ->toBe($folderId);

    // URL with u/0
    expect(DriveLink::extractFolderId("https://drive.google.com/drive/u/0/folders/{$folderId}"))
        ->toBe($folderId);

    // Raw ID
    expect(DriveLink::extractFolderId($folderId))
        ->toBe($folderId);

    // Non-Drive URL returns null
    expect(DriveLink::extractFolderId('https://dropbox.com/s/12345/folder'))
        ->toBeNull()
        ->and(DriveLink::extractFolderId('https://onedrive.live.com/view/123'))
        ->toBeNull();

    // Drive URL validation
    expect(DriveLink::isValidDriveUrl('https://drive.google.com/file/d/123/view'))->toBeTrue()
        ->and(DriveLink::isValidDriveUrl('https://docs.google.com/document/d/123/edit'))->toBeTrue()
        ->and(DriveLink::isValidDriveUrl('https://example.com/file'))->toBeFalse();
});

test('mask kk helper correctly masks 16-digit kk for viewers and exposes for admin/pic', function () {
    $kk = '3201234567891234';
    expect(MaskKk::mask($kk))->toBe('************1234');

    $admin = User::factory()->make(['role' => Role::Admin]);
    $pic = User::factory()->make(['role' => Role::Pic]);
    $viewer = User::factory()->make(['role' => Role::Viewer]);

    expect(MaskKk::maskForUser($kk, $admin))->toBe($kk)
        ->and(MaskKk::maskForUser($kk, $pic))->toBe($kk)
        ->and(MaskKk::maskForUser($kk, $viewer))->toBe('************1234')
        ->and(MaskKk::maskForUser($kk, null))->toBe('************1234');
});

test('ref option enforces unique kategori and nilai constraint', function () {
    RefOption::create([
        'kategori' => 'area_aa',
        'nilai' => 'Area Barat',
        'urutan' => 1,
        'is_active' => true,
    ]);

    expect(fn () => RefOption::create([
        'kategori' => 'area_aa',
        'nilai' => 'Area Barat',
        'urutan' => 2,
        'is_active' => true,
    ]))->toThrow(QueryException::class);
});

test('admin can manage ref options and pic/viewer get 403', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    $pic = User::factory()->create(['role' => Role::Pic, 'area_aa' => 'Area Barat', 'is_active' => true]);
    $viewer = User::factory()->create(['role' => Role::Viewer, 'is_active' => true]);

    actingAs($admin);
    get(RefOptionResource::getUrl('index'))->assertSuccessful();

    actingAs($pic);
    get(RefOptionResource::getUrl('index'))->assertForbidden();

    actingAs($viewer);
    get(RefOptionResource::getUrl('index'))->assertForbidden();
});
