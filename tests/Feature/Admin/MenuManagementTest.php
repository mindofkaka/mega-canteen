<?php

use App\Enums\MenuStatus;
use App\Enums\UserRole;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('admin can add a menu with stock and it appears in the siswa catalog', function () {
    $admin = User::factory()->admin()->create();
    $siswa = User::factory()->siswa()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.menus')
        ->set('name', 'Nasi Goreng Spesial')
        ->set('description', 'Dengan telur dan ayam suwir')
        ->set('price', 15000)
        ->set('category', 'makanan')
        ->set('stock', 12)
        ->set('is_pre_order', false)
        ->call('save')
        ->assertHasNoErrors();

    $menu = Menu::query()->where('name', 'Nasi Goreng Spesial')->firstOrFail();

    expect($menu->stock)->toBe(12);
    expect($menu->status)->toBe(MenuStatus::Available);

    Livewire::actingAs($siswa)
        ->test('pages::menus')
        ->assertSee('Nasi Goreng Spesial')
        ->assertSee('Rp 15.000');
});

test('menu status automatically resolves to sold_out when stock is zero and not pre_order', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.menus')
        ->set('name', 'Bakso Kosong')
        ->set('price', 12000)
        ->set('category', 'makanan')
        ->set('stock', 0)
        ->set('is_pre_order', false)
        ->call('save')
        ->assertHasNoErrors();

    $menu = Menu::query()->where('name', 'Bakso Kosong')->firstOrFail();

    expect($menu->status)->toBe(MenuStatus::SoldOut);
});

test('admin can mark menu as pre_order even with custom stock and siswa sees only available or pre_order', function () {
    $admin = User::factory()->admin()->create();
    $siswa = User::factory()->siswa()->create();

    Menu::factory()->create(['name' => 'Es Teh Manis', 'stock' => 5, 'status' => MenuStatus::Available]);
    Menu::factory()->soldOut()->create(['name' => 'Bakso Habis']);

    Livewire::actingAs($admin)
        ->test('pages::admin.menus')
        ->set('name', 'Paket Ayam Geprek')
        ->set('price', 20000)
        ->set('category', 'makanan')
        ->set('stock', 8)
        ->set('is_pre_order', true)
        ->call('save')
        ->assertHasNoErrors();

    $preOrderMenu = Menu::query()->where('name', 'Paket Ayam Geprek')->firstOrFail();
    expect($preOrderMenu->status)->toBe(MenuStatus::PreOrder);
    expect($preOrderMenu->stock)->toBe(8);

    Livewire::actingAs($siswa)
        ->test('pages::menus')
        ->assertSee('Es Teh Manis')
        ->assertSee('Paket Ayam Geprek')
        ->assertDontSee('Bakso Habis');
});

test('admin can adjust stock inline, toggle pre_order, edit, and delete a menu', function () {
    $admin = User::factory()->admin()->create();
    $menu = Menu::factory()->create(['name' => 'Soto Ayam', 'stock' => 1, 'status' => MenuStatus::Available]);

    Livewire::actingAs($admin)
        ->test('pages::admin.menus')
        ->call('adjustStock', $menu->id, -1)
        ->assertHasNoErrors();

    $menu->refresh();
    expect($menu->stock)->toBe(0);
    expect($menu->status)->toBe(MenuStatus::SoldOut);

    Livewire::actingAs($admin)
        ->test('pages::admin.menus')
        ->call('togglePreOrder', $menu->id)
        ->assertHasNoErrors();

    $menu->refresh();
    expect($menu->status)->toBe(MenuStatus::PreOrder);

    Livewire::actingAs($admin)
        ->test('pages::admin.menus')
        ->call('edit', $menu->id)
        ->set('name', 'Soto Lamongan')
        ->set('price', 18000)
        ->set('stock', 5)
        ->set('is_pre_order', false)
        ->call('save')
        ->assertHasNoErrors();

    $menu->refresh();
    expect($menu->name)->toBe('Soto Lamongan');
    expect($menu->price)->toBe(18000);
    expect($menu->stock)->toBe(5);
    expect($menu->status)->toBe(MenuStatus::Available);

    Livewire::actingAs($admin)
        ->test('pages::admin.menus')
        ->call('delete', $menu->id)
        ->assertHasNoErrors();

    expect(Menu::query()->find($menu->id))->toBeNull();
});

test('siswa catalog filters menus by category', function () {
    $siswa = User::factory()->siswa()->create();
    Menu::factory()->create(['name' => 'Mie Ayam', 'category' => 'makanan', 'stock' => 5]);
    Menu::factory()->create(['name' => 'Jus Jeruk', 'category' => 'minuman', 'stock' => 5]);

    Livewire::actingAs($siswa)
        ->test('pages::menus')
        ->set('category', 'minuman')
        ->assertSee('Jus Jeruk')
        ->assertDontSee('Mie Ayam');
});

test('admin menu management validates input', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.menus')
        ->set('name', '')
        ->set('price', 100)
        ->set('category', 'tidak-valid')
        ->set('stock', -1)
        ->call('save')
        ->assertHasErrors(['name', 'price', 'category', 'stock']);
});

test('siswa cannot mount or mutate admin menu management component', function () {
    $siswa = User::factory()->siswa()->create();

    Livewire::actingAs($siswa)
        ->test('pages::admin.menus')
        ->assertForbidden();
});

test('demoted admin cannot delete a menu via livewire action', function () {
    $user = User::factory()->admin()->create();
    $menu = Menu::factory()->create();

    $component = Livewire::actingAs($user)
        ->test('pages::admin.menus')
        ->assertOk();

    $user->role = UserRole::Siswa;
    $user->save();

    $component
        ->call('delete', $menu->id)
        ->assertForbidden();

    expect(Menu::query()->find($menu->id))->not->toBeNull();
});
