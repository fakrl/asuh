<?php

use function Pest\Laravel\get;

test('panel admin login is accessible', function () {
    $response = get('/admin/login');

    $response->assertSuccessful();
});

test('application has correct timezone and locale', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta')
        ->and(config('app.locale'))->toBe('id');
});

test('anak_asuh configuration is loaded properly', function () {
    expect(config('anak_asuh.bulan_awal_ta'))->toBe(7)
        ->and(config('anak_asuh.kelas_akhir'))->toBe([
            'SD' => 6,
            'SMP' => 9,
            'SMA' => 12,
            'SMK' => 12,
        ]);
});
