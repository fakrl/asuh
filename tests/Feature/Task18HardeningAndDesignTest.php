<?php

use App\Enums\Role;
use App\Http\Middleware\HstsMiddleware;
use App\Models\MasterAnak;
use App\Models\RiwayatPendidikan;
use App\Models\User;
use App\Support\MaskKk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

test('AuditLog tidak menyimpan no_kk asli saat update MasterAnak', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    $this->actingAs($admin);

    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2025-07-01',
        'nama_anak' => 'Budi Santoso',
        'jenis_kelamin' => 'Laki-laki',
        'tempat_lahir' => 'Jakarta',
        'tanggal_lahir' => '2015-05-10',
        'no_kk' => '3201010101011111',
        'area_aa' => 'Wilayah Barat',
    ]);

    $anak->update(['no_kk' => '3201010101019999']);

    $log = Activity::where('subject_type', MasterAnak::class)
        ->where('subject_id', $anak->id)
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull();
    $props = $log->properties->toArray();

    expect($props['attributes']['no_kk'] ?? null)->toBe('[diubah]')
        ->and($props['old']['no_kk'] ?? null)->toBe('[diubah]')
        ->and(json_encode($props))->not->toContain('3201010101011111')
        ->and(json_encode($props))->not->toContain('3201010101019999');
});

test('Password complexity menolak password lemah dan menerima kombinasi huruf besar, kecil, dan angka', function () {
    $rule = Password::min(10)->mixedCase()->numbers();

    $weak = Validator::make(['password' => 'passwordhuruf'], ['password' => ['required', $rule]]);
    $spaces = Validator::make(['password' => '          '], ['password' => ['required', $rule]]);
    $strong = Validator::make(['password' => 'P4ssword123'], ['password' => ['required', $rule]]);

    expect($weak->fails())->toBeTrue()
        ->and($spaces->fails())->toBeTrue()
        ->and($strong->passes())->toBeTrue();
});

test('MaskKk null-safe ketika no_kk bernilai null', function () {
    $viewer = User::factory()->create(['role' => Role::Viewer, 'is_active' => true]);

    expect(MaskKk::mask(null))->toBeNull()
        ->and(MaskKk::maskForUser(null, $viewer, 'Wilayah Barat'))->toBeNull();

    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2025-07-01',
        'nama_anak' => 'Siti Aminah',
        'jenis_kelamin' => 'Perempuan',
        'tempat_lahir' => 'Bogor',
        'tanggal_lahir' => '2016-02-14',
        'no_kk' => null,
        'area_aa' => 'Wilayah Barat',
    ]);

    $this->actingAs($viewer);
    expect($anak->no_kk_display)->toBeNull();
});

test('RateLimiter export dan wizard terdaftar', function () {
    expect(RateLimiter::limiter('export'))->not->toBeNull()
        ->and(RateLimiter::limiter('wizard'))->not->toBeNull();
});

test('MasterAnak withStatusTerkini tidak memicu N+1 query untuk 20 baris', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    $this->actingAs($admin);

    for ($i = 1; $i <= 20; $i++) {
        $anak = MasterAnak::create([
            'tanggal_terdaftar' => '2025-07-01',
            'nama_anak' => "Anak {$i}",
            'jenis_kelamin' => 'Laki-laki',
            'tempat_lahir' => 'Tangerang',
            'tanggal_lahir' => '2015-01-01',
            'area_aa' => 'Wilayah Barat',
        ]);

        RiwayatPendidikan::create([
            'anak_id' => $anak->id,
            'tahun_ajaran' => '2025/2026',
            'tanggal_penetapan' => '2025-07-01',
            'tingkat' => 'SD',
            'kelas' => '4',
            'nama_sekolah' => 'SDN 1',
            'status_program' => 'Aktif',
            'pic_input' => $admin->id,
        ]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    $rows = MasterAnak::visibleTo()->withStatusTerkini()->get();
    $statuses = $rows->map->status_terkini;

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($statuses)->toHaveCount(20)
        ->and(count($queries))->toBeLessThanOrEqual(4);
});

test('StatusBadge component merender variant dan label semantik yang benar', function () {
    $aktif = Blade::render('<x-status-badge status="Aktif" />');
    $lulus = Blade::render('<x-status-badge status="Lulus" />');
    $keluar = Blade::render('<x-status-badge status="Keluar" />');
    $cuti = Blade::render('<x-status-badge status="Cuti" />');

    expect($aktif)->toContain('badge-aktif')->toContain('Aktif')
        ->and($lulus)->toContain('badge-lulus')->toContain('Lulus')
        ->and($keluar)->toContain('badge-berhenti')->toContain('Keluar')
        ->and($cuti)->toContain('badge-cuti')->toContain('Cuti');
});

test('Custom theme CSS sudah ter-compile dan views error 403/404 tersedia', function () {
    $manifestPath = public_path('build/manifest.json');
    expect(file_exists($manifestPath))->toBeTrue();

    $manifest = json_decode(file_get_contents($manifestPath), true);
    expect($manifest)->toHaveKey('resources/css/filament/admin/theme.css')
        ->and(file_exists(resource_path('views/errors/403.blade.php')))->toBeTrue()
        ->and(file_exists(resource_path('views/errors/404.blade.php')))->toBeTrue()
        ->and(file_exists(public_path('images/favicon.svg')))->toBeTrue();
});

test('HstsMiddleware menambahkan Strict-Transport-Security saat production', function () {
    $middleware = new HstsMiddleware();
    $request = Request::create('/admin', 'GET');

    $originalEnv = app()->environment();
    app()->detectEnvironment(fn () => 'production');

    $response = $middleware->handle($request, fn () => new Response('ok'));

    app()->detectEnvironment(fn () => $originalEnv);

    expect($response->headers->get('Strict-Transport-Security'))
        ->toBe('max-age=31536000; includeSubDomains');
});

test('Dashboard menyimpan filter tahun_ajaran ke session', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    $this->actingAs($admin);

    $dashboard = new \App\Filament\Pages\Dashboard();
    $dashboard->filters = ['tahun_ajaran' => '2024/2025'];
    $dashboard->updatedFilters();

    expect(session('dashboard_filter_ta'))->toBe('2024/2025');

    $dashboardReloaded = new \App\Filament\Pages\Dashboard();
    $dashboardReloaded->mount();

    expect($dashboardReloaded->filters['tahun_ajaran'] ?? null)->toBe('2024/2025');
});
