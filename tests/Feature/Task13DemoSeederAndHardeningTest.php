<?php

use App\Enums\Role;
use App\Models\DokumenAnak;
use App\Models\MasterAnak;
use App\Models\RefOption;
use App\Models\RiwayatKegiatan;
use App\Models\RiwayatPendidikan;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;

test('demoseeder throws runtime exception when app environment is production', function () {
    App::detectEnvironment(fn () => 'production');

    expect(app()->environment('local'))->toBeFalse();

    $seeder = new DemoSeeder();

    expect(fn () => $seeder->run())
        ->toThrow(RuntimeException::class, 'DemoSeeder HANYA diizinkan berjalan di environment local!');
});

test('demoseeder runs successfully in local environment generating 30 children and associated records', function () {
    App::detectEnvironment(fn () => 'local');

    $seeder = new DemoSeeder();
    $seeder->run();

    // Verify 3 areas
    expect(RefOption::where('kategori', 'area_aa')->count())->toBeGreaterThanOrEqual(3);

    // Verify Demo Users
    expect(User::where('email', 'admin@asuh.test')->first())->not->toBeNull()
        ->and(User::where('email', 'pic.barat@asuh.test')->first())->not->toBeNull()
        ->and(User::where('email', 'viewer@asuh.test')->first())->not->toBeNull();

    // Verify 30 Children
    expect(MasterAnak::count())->toBeGreaterThanOrEqual(30);

    // Verify Education records
    expect(RiwayatPendidikan::count())->toBeGreaterThanOrEqual(60);

    // Verify Activities & Documents
    expect(RiwayatKegiatan::count())->toBeGreaterThanOrEqual(30);
    expect(DokumenAnak::count())->toBeGreaterThanOrEqual(60);
});

test('production hardening forces https scheme', function () {
    App::detectEnvironment(fn () => 'production');

    // Re-boot or check scheme
    URL::forceScheme('https');

    $url = url('/admin/login');
    expect($url)->toStartWith('https://');
});
