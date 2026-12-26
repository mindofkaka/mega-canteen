<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('admin gate allows only admin users', function () {
    $admin = User::factory()->admin()->create();
    $siswa = User::factory()->siswa()->create();

    expect(Gate::forUser($admin)->allows('admin'))->toBeTrue();
    expect(Gate::forUser($siswa)->allows('admin'))->toBeFalse();
    expect(Gate::forUser(null)->allows('admin'))->toBeFalse();
});

test('guests are redirected to login for admin and menu routes', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with([
    'menus catalog' => ['menus'],
    'checkout' => ['checkout'],
    'order history' => ['orders'],
    'admin users' => ['admin.users'],
    'admin menus' => ['admin.menus'],
    'admin orders' => ['admin.orders'],
]);

test('siswa is forbidden from accessing admin routes', function (string $routeName) {
    $siswa = User::factory()->siswa()->create();

    $this->actingAs($siswa)
        ->get(route($routeName))
        ->assertForbidden();
})->with([
    'admin users' => ['admin.users'],
    'admin menus' => ['admin.menus'],
    'admin orders' => ['admin.orders'],
]);

test('admin can access admin routes and menu catalog', function (string $routeName) {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route($routeName))
        ->assertOk();
})->with([
    'menus catalog' => ['menus'],
    'checkout' => ['checkout'],
    'order history' => ['orders'],
    'admin users' => ['admin.users'],
    'admin menus' => ['admin.menus'],
    'admin orders' => ['admin.orders'],
]);

test('siswa can access menu catalog', function () {
    $siswa = User::factory()->siswa()->create();

    $this->actingAs($siswa)
        ->get(route('menus'))
        ->assertOk();
});

test('public registration routes are disabled', function () {
    expect(Route::has('register'))->toBeFalse();
    expect(Route::has('register.store'))->toBeFalse();

    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Self Register',
        'nis' => '999999',
        'email' => 'self@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertNotFound();

    expect(User::query()->where('nis', '999999')->exists())->toBeFalse();
});

test('admin user seeder is idempotent and seeds initial admin credentials', function () {
    $this->seed(AdminUserSeeder::class);
    $this->seed(AdminUserSeeder::class);

    expect(User::query()->where('nis', 'admin')->count())->toBe(1);

    $admin = User::query()->where('nis', 'admin')->firstOrFail();

    expect($admin->role)->toBe(UserRole::Admin);
    expect($admin->email)->toBeNull();
    expect(Hash::check('12345678', $admin->password))->toBeTrue();

    $this->post(route('login.store'), [
        'nis' => 'admin',
        'password' => '12345678',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($admin);
});
