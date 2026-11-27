<?php

use App\Enums\Role;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\RefOption;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

test('admin can access user resource list', function () {
    $admin = User::factory()->create([
        'role' => Role::Admin,
        'is_active' => true,
    ]);

    actingAs($admin);

    get(UserResource::getUrl('index'))
        ->assertSuccessful();
});

test('pic and viewer get 403 when accessing user resource list', function () {
    $pic = User::factory()->create([
        'role' => Role::Pic,
        'area_aa' => 'Area Timur',
        'is_active' => true,
    ]);

    actingAs($pic);
    get(UserResource::getUrl('index'))->assertForbidden();

    $viewer = User::factory()->create([
        'role' => Role::Viewer,
        'is_active' => true,
    ]);

    actingAs($viewer);
    get(UserResource::getUrl('index'))->assertForbidden();
});

test('inactive user cannot access admin panel', function () {
    $inactiveAdmin = User::factory()->create([
        'role' => Role::Admin,
        'is_active' => false,
    ]);

    expect($inactiveAdmin->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();

    actingAs($inactiveAdmin);
    get('/admin')->assertForbidden();
});

test('admin can create user with validation', function () {
    $admin = User::factory()->create([
        'role' => Role::Admin,
        'is_active' => true,
    ]);

    RefOption::create([
        'kategori' => 'area_aa',
        'nilai' => 'Area Selatan',
        'is_active' => true,
    ]);

    actingAs($admin);

    // Test creating PIC without area_aa fails
    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'PIC Baru',
            'email' => 'picbaru@asuh.test',
            'password' => 'Password1234',
            'role' => Role::Pic->value,
            'area_aa' => null,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['area_aa']);

    // Test creating PIC with non-existent or inactive area_aa fails
    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'PIC Salah Area',
            'email' => 'picsalah@asuh.test',
            'password' => 'Password1234',
            'role' => Role::Pic->value,
            'area_aa' => 'Area Tidak Ada',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['area_aa']);

    // Test creating PIC with active area_aa succeeds
    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'PIC Sukses',
            'email' => 'picsukses@asuh.test',
            'password' => 'Password1234',
            'role' => Role::Pic->value,
            'area_aa' => 'Area Selatan',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(User::where('email', 'picsukses@asuh.test')->exists())->toBeTrue();
});
