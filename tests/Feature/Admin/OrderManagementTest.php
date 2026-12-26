<?php

use App\Enums\MenuStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('admin can view all orders and update order status', function () {
    $admin = User::factory()->admin()->create();
    $siswa = User::factory()->siswa()->create(['name' => 'Andi Pratama', 'nis' => '2026301']);
    $order = Order::factory()->create([
        'user_id' => $siswa->id,
        'order_number' => 'ORD-TEST-001',
        'status' => OrderStatus::WaitingForPayment,
    ]);

    Livewire::actingAs($admin)
        ->test('pages::admin.orders')
        ->assertSee('ORD-TEST-001')
        ->assertSee('Andi Pratama')
        ->call('updateStatus', $order->id, OrderStatus::WaitingForConfirmation->value)
        ->assertHasNoErrors();

    expect($order->refresh()->status)->toBe(OrderStatus::WaitingForConfirmation);

    Livewire::actingAs($admin)
        ->test('pages::admin.orders')
        ->call('updateStatus', $order->id, OrderStatus::ReadyToPickUp->value)
        ->call('updateStatus', $order->id, OrderStatus::Finished->value)
        ->assertHasNoErrors();

    expect($order->refresh()->status)->toBe(OrderStatus::Finished);

    Livewire::actingAs($siswa)
        ->test('pages::orders')
        ->assertSee('Finished');
});

test('admin can filter pre_order list and delete order via confirmation flow restoring stock', function () {
    $admin = User::factory()->admin()->create();
    $siswa = User::factory()->siswa()->create(['name' => 'Dina Sari', 'nis' => '2026302']);

    $preOrderMenu = Menu::factory()->preOrder(0)->create(['name' => 'Sushi Box']);
    $regularOrder = Order::factory()->create(['order_number' => 'ORD-REGULAR']);
    $regularOrder->items()->create([
        'menu_name' => 'Es Teh',
        'unit_price' => 5000,
        'quantity' => 1,
        'subtotal' => 5000,
        'is_pre_order' => false,
    ]);

    $preOrder = Order::factory()->create([
        'user_id' => $siswa->id,
        'order_number' => 'ORD-PO-001',
    ]);
    $preOrder->items()->create([
        'menu_id' => $preOrderMenu->id,
        'menu_name' => $preOrderMenu->name,
        'unit_price' => $preOrderMenu->price,
        'quantity' => 2,
        'subtotal' => $preOrderMenu->price * 2,
        'is_pre_order' => true,
    ]);

    Livewire::actingAs($admin)
        ->test('pages::admin.orders')
        ->set('tab', 'pre_order')
        ->assertSee('ORD-PO-001')
        ->assertSee('Dina Sari')
        ->assertDontSee('ORD-REGULAR')
        ->call('confirmDeleteOrder', $preOrder->id)
        ->assertSet('confirmingDeleteOrderId', $preOrder->id)
        ->assertSee('Konfirmasi Pembatalan Pesanan')
        ->call('deleteOrder')
        ->assertHasNoErrors();

    expect(Order::query()->find($preOrder->id))->toBeNull();
    expect($preOrderMenu->refresh()->stock)->toBe(2);
    expect($preOrderMenu->status)->toBe(MenuStatus::PreOrder);
});

test('siswa cannot access admin order list route or livewire component', function () {
    $siswa = User::factory()->siswa()->create();

    $this->actingAs($siswa)
        ->get(route('admin.orders'))
        ->assertForbidden();

    Livewire::actingAs($siswa)
        ->test('pages::admin.orders')
        ->assertForbidden();
});

test('demoted admin cannot update order status via livewire action', function () {
    $user = User::factory()->admin()->create();
    $order = Order::factory()->create(['status' => OrderStatus::WaitingForPayment]);

    $component = Livewire::actingAs($user)
        ->test('pages::admin.orders')
        ->assertOk();

    $user->role = UserRole::Siswa;
    $user->save();

    $component
        ->call('updateStatus', $order->id, OrderStatus::Finished->value)
        ->assertForbidden();

    expect($order->refresh()->status)->toBe(OrderStatus::WaitingForPayment);
});
