<?php

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Models\MasterAnak;
use App\Models\RefOption;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    RefOption::create(['kategori' => 'area_aa', 'nilai' => 'Area Barat']);
    RefOption::create(['kategori' => 'area_aa', 'nilai' => 'Area Timur']);

    $this->admin = User::factory()->create([
        'role' => Role::Admin,
        'is_active' => true,
    ]);

    $this->pic = User::factory()->create([
        'role' => Role::Pic,
        'area_aa' => 'Area Barat',
        'is_active' => true,
    ]);

    $this->viewer = User::factory()->create([
        'role' => Role::Viewer,
        'is_active' => true,
    ]);
});

test('checklist 1: guests accessing root or admin pages are redirected to login', function () {
    // Root redirects to /admin which redirects unauthenticated to /admin/login
    $this->get('/')
        ->assertRedirect('/admin');

    $this->get('/admin')
        ->assertRedirect('/admin/login');

    $this->get('/admin/master-anaks')
        ->assertRedirect('/admin/login');
});

test('checklist 2: login rate limiting is configured at 5 attempts per minute', function () {
    $limiter = RateLimiter::limiter('login');
    expect($limiter)->not->toBeNull();

    $request = Request::create('/admin/login', 'POST', ['email' => 'test@asuh.test']);
    $limit = $limiter($request);

    expect($limit->maxAttempts)->toBe(5);
});

test('checklist 3: audit log NEVER stores raw 16-digit no_kk in database', function () {
    $this->actingAs($this->admin);

    $rawKk = '3201999988887777';

    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2024-01-01',
        'nama_anak' => 'Audit Protected Child',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Bandung',
        'tanggal_lahir' => '2012-05-15',
        'no_kk' => $rawKk,
        'area_aa' => 'Area Barat',
    ]);

    $anak->update([
        'no_kk' => '3201000011112222',
        'nama_anak' => 'Audit Protected Child Edited',
    ]);

    // Inspect direct database table activity_log
    $logs = Activity::where('subject_type', MasterAnak::class)
        ->where('subject_id', $anak->id)
        ->get();

    expect($logs)->not->toBeEmpty();

    foreach ($logs as $log) {
        $rawJson = json_encode($log->properties);
        expect($rawJson)->not->toContain($rawKk)
            ->and($rawJson)->not->toContain('3201000011112222');
    }
});

test('checklist 4: zero phase 2 modules exist in codebase', function () {
    // Phase 2 (§3.12) checks:
    // No direct payment gateway integration
    expect(class_exists('Midtrans\Snap'))->toBeFalse()
        ->and(class_exists('Xendit\Xendit'))->toBeFalse();

    // No donor portal or WhatsApp notification classes
    expect(class_exists('App\Notifications\WhatsAppNotification'))->toBeFalse()
        ->and(class_exists('App\Filament\Resources\DonaturResource'))->toBeFalse();
});
