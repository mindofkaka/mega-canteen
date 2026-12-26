<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('admin can create a new user with explicit role and nis', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.users')
        ->set('name', 'Budi Santoso')
        ->set('nis', '2026101')
        ->set('email', 'budi@example.com')
        ->set('role', 'admin')
        ->set('password', 'Password123!')
        ->set('password_confirmation', 'Password123!')
        ->call('save')
        ->assertHasNoErrors();

    $created = User::query()->where('nis', '2026101')->firstOrFail();

    expect($created->name)->toBe('Budi Santoso');
    expect($created->email)->toBe('budi@example.com');
    expect($created->role)->toBe(UserRole::Admin);
});

test('admin can create siswa without email and siswa can log in with nis', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.users')
        ->set('name', 'Siti Aminah')
        ->set('nis', '2026102')
        ->set('email', '')
        ->set('role', 'siswa')
        ->set('password', 'Password123!')
        ->set('password_confirmation', 'Password123!')
        ->call('save')
        ->assertHasNoErrors();

    $created = User::query()->where('nis', '2026102')->firstOrFail();
    expect($created->email)->toBeNull();
    expect($created->role)->toBe(UserRole::Siswa);

    $this->post(route('login.store'), [
        'nis' => '2026102',
        'password' => 'Password123!',
    ])->assertRedirect(route('dashboard', absolute: false));
});

test('admin can update user details and role without changing password', function () {
    $admin = User::factory()->admin()->create();
    $siswa = User::factory()->siswa()->create(['name' => 'Nama Lama']);
    $originalPassword = $siswa->password;

    Livewire::actingAs($admin)
        ->test('pages::admin.users')
        ->call('edit', $siswa->id)
        ->set('name', 'Nama Baru')
        ->set('role', 'admin')
        ->call('save')
        ->assertHasNoErrors();

    $siswa->refresh();

    expect($siswa->name)->toBe('Nama Baru');
    expect($siswa->role)->toBe(UserRole::Admin);
    expect($siswa->password)->toBe($originalPassword);
});

test('admin can delete another user but cannot delete themselves', function () {
    $admin = User::factory()->admin()->create();
    $siswa = User::factory()->siswa()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.users')
        ->call('delete', $siswa->id)
        ->assertHasNoErrors();

    expect(User::query()->find($siswa->id))->toBeNull();

    Livewire::actingAs($admin)
        ->test('pages::admin.users')
        ->call('delete', $admin->id)
        ->assertHasErrors(['delete']);

    expect(User::query()->find($admin->id))->not->toBeNull();
});

test('admin user management validates duplicate nis, invalid role, and duplicate email', function () {
    User::factory()->admin()->create(['nis' => '2026555', 'email' => 'taken@example.com']);
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.users')
        ->set('name', 'Test')
        ->set('nis', '2026555')
        ->set('email', 'taken@example.com')
        ->set('role', 'superadmin')
        ->set('password', 'Password123!')
        ->set('password_confirmation', 'Password123!')
        ->call('save')
        ->assertHasErrors(['nis', 'email', 'role']);
});

test('siswa cannot mount or call actions on admin user management component', function () {
    $siswa = User::factory()->siswa()->create();

    Livewire::actingAs($siswa)
        ->test('pages::admin.users')
        ->assertForbidden();
});

test('demoted admin cannot invoke livewire actions after component has mounted', function () {
    $user = User::factory()->admin()->create();

    $component = Livewire::actingAs($user)
        ->test('pages::admin.users')
        ->assertOk();

    $user->role = UserRole::Siswa;
    $user->save();

    $component
        ->call('save')
        ->assertForbidden();

    expect(User::query()->count())->toBe(1);
});

test('demoted admin cannot update search property to leak user list', function () {
    $user = User::factory()->admin()->create();

    $component = Livewire::actingAs($user)
        ->test('pages::admin.users')
        ->assertOk();

    $user->role = UserRole::Siswa;
    $user->save();

    $component
        ->set('search', 'a')
        ->assertForbidden();
});
