<?php

use App\Enums\MenuStatus;
use App\Enums\OrderStatus;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('siswa can add menu to cart and checkout creating waiting for payment order', function () {
    $siswa = User::factory()->siswa()->create();
    $menu = Menu::factory()->create([
        'name' => 'Nasi Uduk',
        'price' => 10000,
        'stock' => 2,
        'status' => MenuStatus::Available,
    ]);

    Livewire::actingAs($siswa)
        ->test('pages::menus')
        ->call('addToCart', $menu->id)
        ->call('addToCart', $menu->id)
        ->assertSet('cartCount', 2);

    Livewire::actingAs($siswa)
        ->test('pages::checkout')
        ->assertSee('Nasi Uduk')
        ->set('notes', 'Tanpa sambal')
        ->call('checkout')
        ->assertHasNoErrors()
        ->call('showPaymentNotice')
        ->assertSee('Pembayaran belum tersedia.');

    $order = Order::query()->with('items')->where('user_id', $siswa->id)->firstOrFail();

    expect($order->status)->toBe(OrderStatus::WaitingForPayment);
    expect($order->total_price)->toBe(20000);
    expect($order->notes)->toBe('Tanpa sambal');
    expect($order->items)->toHaveCount(1);
    expect($order->items->first()?->quantity)->toBe(2);

    $menu->refresh();
    expect($menu->stock)->toBe(0);
    expect($menu->status)->toBe(MenuStatus::SoldOut);
});

test('sold out menu cannot be added to cart', function () {
    $siswa = User::factory()->siswa()->create();
    $soldOutMenu = Menu::factory()->soldOut()->create(['name' => 'Sate Habis']);

    Livewire::actingAs($siswa)
        ->test('pages::menus')
        ->call('addToCart', $soldOutMenu->id)
        ->assertSet('cartCount', 0);

    expect(session('canteen_cart', []))->toBe([]);
});

test('pre_order checkout keeps menu status as pre_order when stock hits zero', function () {
    $siswa = User::factory()->siswa()->create();
    $menu = Menu::factory()->preOrder(1)->create(['name' => 'Bento Spesial', 'price' => 25000]);

    Livewire::actingAs($siswa)
        ->test('pages::menus')
        ->call('addToCart', $menu->id);

    Livewire::actingAs($siswa)
        ->test('pages::checkout')
        ->call('checkout')
        ->assertHasNoErrors();

    $menu->refresh();
    expect($menu->stock)->toBe(0);
    expect($menu->status)->toBe(MenuStatus::PreOrder);

    $order = Order::query()->with('items')->firstOrFail();
    expect($order->items->first()?->is_pre_order)->toBeTrue();
});

test('siswa order history shows only their own orders', function () {
    $siswaA = User::factory()->siswa()->create();
    $siswaB = User::factory()->siswa()->create();

    $orderA = Order::factory()->create(['user_id' => $siswaA->id, 'order_number' => 'ORD-SISWA-A']);
    Order::factory()->create(['user_id' => $siswaB->id, 'order_number' => 'ORD-SISWA-B']);

    $orderA->items()->create([
        'menu_name' => 'Roti Bakar',
        'unit_price' => 8000,
        'quantity' => 1,
        'subtotal' => 8000,
        'is_pre_order' => false,
    ]);

    Livewire::actingAs($siswaA)
        ->test('pages::orders')
        ->assertSee('ORD-SISWA-A')
        ->assertSee('Roti Bakar')
        ->assertDontSee('ORD-SISWA-B');
});

test('order history displays placeholder state when siswa has no orders', function () {
    $siswa = User::factory()->siswa()->create();

    $this->actingAs($siswa)
        ->get(route('orders'))
        ->assertOk()
        ->assertSee('Belum ada riwayat pesanan');
});
