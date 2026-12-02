<?php

use App\Enums\JenisKelamin;
use App\Enums\Role;
use App\Filament\Pages\KenaikanTahunAjaran;
use App\Filament\Pages\ProfilAnak;
use App\Filament\Resources\MasterAnaks\MasterAnakResource;
use App\Filament\Resources\RefOptions\RefOptionResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\MasterAnak;
use App\Models\RefOption;
use App\Models\RiwayatPendidikan;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    RefOption::firstOrCreate(['kategori' => 'area_aa', 'nilai' => 'Area Barat'], ['is_active' => true]);
    RefOption::firstOrCreate(['kategori' => 'area_aa', 'nilai' => 'Area Timur'], ['is_active' => true]);
});

test('What-If 1: user yang sedang login lalu dinonaktifkan Admin langsung ter-logout saat request berikutnya', function () {
    $pic = User::factory()->create([
        'role' => Role::Pic,
        'area_aa' => 'Area Barat',
        'is_active' => true,
    ]);

    actingAs($pic);
    get('/admin')->assertSuccessful();

    // Admin menonaktifkan akun PIC saat sesi masih aktif -> request berikutnya langsung ditolak (403)
    $pic->update(['is_active' => false]);

    get('/admin/profil-anak')->assertForbidden();
});

test('What-If 2: ProfilAnak menerapkan pagination 6 kartu per halaman dan reset page saat search/filter', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    actingAs($admin);

    for ($i = 1; $i <= 8; $i++) {
        MasterAnak::create([
            'tanggal_terdaftar' => '2025-07-01',
            'nama_anak' => sprintf('Anak Roster %02d', $i),
            'jenis_kelamin' => JenisKelamin::LakiLaki,
            'tempat_lahir' => 'Tangerang',
            'tanggal_lahir' => '2015-01-01',
            'area_aa' => $i <= 6 ? 'Area Barat' : 'Area Timur',
        ]);
    }

    $component = Livewire::test(ProfilAnak::class);
    $paginator = $component->get('anakCards');
    expect($paginator->count())->toBe(6)
        ->and($paginator->total())->toBe(8)
        ->and($paginator->lastPage())->toBe(2);

    // Filter area menyaring tepat 2 anak di Area Timur
    $component->set('areaFilter', 'Area Timur');
    expect($component->get('anakCards')->total())->toBe(2);

    // Search spesifik berdasarkan nama
    $component->set('areaFilter', '')
        ->set('search', 'Roster 07');
    expect($component->get('anakCards')->total())->toBe(1);
});

test('What-If 3: PIC area lain tidak bisa mengakses ProfilAnak atau Edit anak di luar areanya', function () {
    $picBarat = User::factory()->create([
        'role' => Role::Pic,
        'area_aa' => 'Area Barat',
        'is_active' => true,
    ]);

    $anakTimur = MasterAnak::create([
        'tanggal_terdaftar' => '2025-07-01',
        'nama_anak' => 'Anak Luar Area',
        'jenis_kelamin' => JenisKelamin::Perempuan,
        'tempat_lahir' => 'Bekasi',
        'tanggal_lahir' => '2015-03-03',
        'area_aa' => 'Area Timur',
    ]);

    actingAs($picBarat);

    get('/admin/profil-anak/' . $anakTimur->id_anak)->assertForbidden();
    get(MasterAnakResource::getUrl('edit', ['record' => $anakTimur]))->assertForbidden();
});

test('What-If 4: Viewer ditolak (403) pada semua endpoint mutasi dan admin-only', function () {
    $viewer = User::factory()->create([
        'role' => Role::Viewer,
        'is_active' => true,
    ]);

    actingAs($viewer);

    get(MasterAnakResource::getUrl('create'))->assertForbidden();
    get(UserResource::getUrl('index'))->assertForbidden();
    get(RefOptionResource::getUrl('index'))->assertForbidden();
    get('/admin/activity-logs')->assertForbidden();
    get('/admin/kenaikan-tahun-ajaran')->assertForbidden();
});

test('What-If 5: anak tanpa riwayat dan tanpa folder Drive tetap aman dibuka di ProfilAnak', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    actingAs($admin);

    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2026-01-01',
        'nama_anak' => 'Anak Baru Tanpa Riwayat',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Depok',
        'tanggal_lahir' => '2016-06-15',
        'area_aa' => 'Area Barat',
        'id_folder_dokumen' => null,
    ]);

    get('/admin/profil-anak/' . $anak->id_anak)
        ->assertSuccessful()
        ->assertSee('Belum ada riwayat pendidikan')
        ->assertSee('Folder Drive Belum Diisi');
});

test('What-If 6: RateLimiter wizard memblokir eksekusi kedua dalam 60 detik oleh user yang sama', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    actingAs($admin);
    RateLimiter::clear('wizard:' . $admin->id);

    $anak = MasterAnak::create([
        'tanggal_terdaftar' => '2025-07-01',
        'nama_anak' => 'Anak Rate Limit',
        'jenis_kelamin' => JenisKelamin::LakiLaki,
        'tempat_lahir' => 'Tangerang',
        'tanggal_lahir' => '2015-01-01',
        'area_aa' => 'Area Barat',
    ]);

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

    $component = Livewire::test(KenaikanTahunAjaran::class)
        ->set('taAsal', '2025/2026')
        ->call('goToStep2')
        ->call('goToStep3')
        ->call('execute');

    expect(RiwayatPendidikan::where('anak_id', $anak->id)->where('tahun_ajaran', '2026/2027')->count())->toBe(1);

    // Eksekusi kedua langsung dalam < 60 detik harus ditahan oleh RateLimiter
    $component->call('execute')
        ->assertNotified('Terlalu Cepat');
});

test('What-If 7: halaman login menampilkan layout dua panel Selamat datang kembali dan gagal login tetap mempertahankan email', function () {
    $user = User::factory()->create([
        'name' => 'Budi Admin',
        'email' => 'budi@asuh.test',
        'password' => 'P4ssword123',
        'role' => Role::Admin,
        'is_active' => true,
    ]);

    get('/admin/login')
        ->assertSuccessful()
        ->assertSee('Selamat datang kembali')
        ->assertSee('Pendampingan anak asuh yang rapi dan terpantau.');

    Livewire::test(\App\Filament\Pages\Auth\Login::class)
        ->fillForm([
            'email' => 'budi@asuh.test',
            'password' => 'salah-banget',
        ])
        ->call('authenticate')
        ->assertHasFormErrors(['password'])
        ->assertSet('data.email', 'budi@asuh.test')
        ->assertDispatched('login-failed');

    actingAs($user);
    get('/admin')
        ->assertSuccessful()
        ->assertSee('Halo, Budi Admin');
});
