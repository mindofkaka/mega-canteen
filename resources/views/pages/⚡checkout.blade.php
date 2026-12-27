<?php

use App\Enums\MenuStatus;
use App\Enums\OrderStatus;
use App\Models\Menu;
use App\Models\Order;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Keranjang & Checkout')] class extends Component {
    public string $notes = '';

    public ?int $createdOrderId = null;

    public bool $showPaymentUnavailableMessage = false;

    /**
     * Open the checkout confirmation before creating an order.
     */
    public function confirmCheckout(): void
    {
        Flux::modal('confirm-checkout')->show();
    }

    /**
     * Cancel the checkout confirmation.
     */
    public function cancelCheckout(): void
    {
        Flux::modal('confirm-checkout')->close();
    }

    /**
     * Increment or decrement a menu quantity inside the session cart.
     */
    public function updateQuantity(int $menuId, int $delta): void
    {
        /** @var array<int, int> $cart */
        $cart = session()->get('canteen_cart', []);

        if (! isset($cart[$menuId])) {
            return;
        }

        $newQty = $cart[$menuId] + $delta;

        if ($newQty <= 0) {
            unset($cart[$menuId]);
        } else {
            $menu = Menu::query()->find($menuId);

            if (! $menu || ! $menu->isOrderable() || $newQty > $menu->stock) {
                Flux::toast(variant: 'danger', text: __('Jumlah melebihi stok yang tersedia.'));

                return;
            }

            $cart[$menuId] = $newQty;
        }

        session()->put('canteen_cart', $cart);
        unset($this->cartItems, $this->cartTotal);
    }

    /**
     * Remove a menu item from the session cart.
     */
    public function removeItem(int $menuId): void
    {
        /** @var array<int, int> $cart */
        $cart = session()->get('canteen_cart', []);
        unset($cart[$menuId]);

        session()->put('canteen_cart', $cart);
        unset($this->cartItems, $this->cartTotal);
    }

    /**
     * Convert the current session cart into a waiting-for-payment order.
     */
    public function checkout(): void
    {
        Flux::modal('confirm-checkout')->close();

        $this->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var array<int, int> $cart */
        $cart = session()->get('canteen_cart', []);

        if ($cart === []) {
            $this->addError('cart', __('Keranjang belanja masih kosong.'));

            return;
        }

        $order = DB::transaction(function () use ($cart): ?Order {
            $menus = Menu::query()
                ->whereIn('id', array_keys($cart))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $total = 0;
            $itemsPayload = [];

            foreach ($cart as $menuId => $quantity) {
                $menu = $menus->get($menuId);

                if (! $menu || ! $menu->isOrderable()) {
                    $this->addError('cart', __('Salah satu menu di keranjang sudah habis atau tidak tersedia.'));

                    return null;
                }

                if ($quantity < 1 || $menu->stock < $quantity) {
                    $this->addError('cart', __('Stok :menu tidak mencukupi.', ['menu' => $menu->name]));

                    return null;
                }

                $subtotal = $menu->price * $quantity;
                $total += $subtotal;

                $itemsPayload[] = [
                    'menu' => $menu,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                    'is_pre_order' => $menu->isPreOrder(),
                ];
            }

            $order = Order::query()->create([
                'user_id' => Auth::id(),
                'order_number' => Order::generateOrderNumber(),
                'total_price' => $total,
                'status' => OrderStatus::WaitingForPayment,
                'notes' => filled(trim($this->notes)) ? trim($this->notes) : null,
            ]);

            foreach ($itemsPayload as $item) {
                /** @var Menu $menu */
                $menu = $item['menu'];
                $newStock = $menu->stock - $item['quantity'];
                $newStatus = MenuStatus::resolve($newStock, $menu->isPreOrder());

                $menu->update([
                    'stock' => $newStock,
                    'status' => $newStatus,
                    'is_available' => $newStatus !== MenuStatus::SoldOut,
                ]);

                $order->items()->create([
                    'menu_id' => $menu->id,
                    'menu_name' => $menu->name,
                    'unit_price' => $menu->price,
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['subtotal'],
                    'is_pre_order' => $item['is_pre_order'],
                ]);
            }

            return $order;
        });

        if (! $order) {
            return;
        }

        session()->forget('canteen_cart');
        $this->notes = '';
        $this->createdOrderId = $order->id;
        $this->showPaymentUnavailableMessage = false;

        unset($this->cartItems, $this->cartTotal, $this->createdOrder);

        Flux::toast(variant: 'success', text: __('Pesanan berhasil dibuat dengan status waiting for payment.'));
    }

    /**
     * Show placeholder notice when user clicks the Pay button.
     */
    public function showPaymentNotice(): void
    {
        $this->showPaymentUnavailableMessage = true;
        Flux::toast(variant: 'warning', text: __('Pembayaran belum tersedia.'));
    }

    /**
     * Get the current cart items enriched with menu details.
     *
     * @return array<int, array{menu: Menu, quantity: int, subtotal: int}>
     */
    #[Computed]
    public function cartItems(): array
    {
        /** @var array<int, int> $cart */
        $cart = session()->get('canteen_cart', []);

        if ($cart === []) {
            return [];
        }

        $menus = Menu::query()
            ->whereIn('id', array_keys($cart))
            ->get()
            ->keyBy('id');

        $items = [];

        foreach ($cart as $menuId => $quantity) {
            $menu = $menus->get($menuId);

            if (! $menu) {
                continue;
            }

            $items[] = [
                'menu' => $menu,
                'quantity' => $quantity,
                'subtotal' => $menu->price * $quantity,
            ];
        }

        return $items;
    }

    /**
     * Get the calculated cart total.
     */
    #[Computed]
    public function cartTotal(): int
    {
        return array_sum(array_column($this->cartItems, 'subtotal'));
    }

    /**
     * Get the just-created order belonging to the authenticated user.
     */
    #[Computed]
    public function createdOrder(): ?Order
    {
        if ($this->createdOrderId === null) {
            return null;
        }

        return Order::query()
            ->with('items')
            ->where('user_id', Auth::id())
            ->find($this->createdOrderId);
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="arcade-panel flex flex-wrap items-center justify-between gap-3 p-5">
        <div>
            <flux:heading size="xl" class="arcade-pixel text-sm leading-relaxed">{{ __('CART & CHECKOUT') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Periksa pesanan Anda sebelum melakukan checkout.') }}</flux:text>
        </div>

        <flux:button size="sm" variant="outline" :href="route('menus')" wire:navigate class="arcade-button arcade-button-outline">
            {{ __('Kembali ke Katalog') }}
        </flux:button>
    </div>

    @if ($this->createdOrder)
        <flux:callout variant="success" :heading="__('Pesanan Berhasil Dibuat')">
            {{ __('Nomor pesanan: :number — Status: :status', [
                'number' => $this->createdOrder->order_number,
                'status' => $this->createdOrder->status->label(),
            ]) }}
        </flux:callout>

        <div class="arcade-panel p-6">
            <div class="flex items-center justify-between">
                <flux:heading size="lg">{{ $this->createdOrder->order_number }}</flux:heading>
                <flux:badge :color="$this->createdOrder->status->badgeColor()">
                    {{ $this->createdOrder->status->label() }}
                </flux:badge>
            </div>

            <div class="mt-4 divide-y divide-zinc-100 text-sm dark:divide-zinc-800">
                @foreach ($this->createdOrder->items as $item)
                    <div wire:key="created-item-{{ $item->id }}" class="flex items-center justify-between py-2">
                        <div>
                            <span class="font-medium">{{ $item->menu_name }}</span>
                            <span class="text-zinc-500"> × {{ $item->quantity }}</span>
                            @if ($item->is_pre_order)
                                <flux:badge size="sm" color="amber" class="ms-2">{{ __('Pre-Order') }}</flux:badge>
                            @endif
                        </div>
                        <span class="font-medium">{{ $item->formattedSubtotal() }}</span>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-zinc-200 pt-4 dark:border-zinc-700">
                <span class="font-medium">{{ __('Total') }}</span>
                <span class="text-lg font-semibold">{{ $this->createdOrder->formattedTotal() }}</span>
            </div>

            @if ($showPaymentUnavailableMessage)
                <flux:callout variant="warning" class="mt-4" :heading="__('Pembayaran belum tersedia.')" />
            @endif

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <flux:button variant="outline" disabled class="arcade-button" wire:loading.attr="disabled">
                    {{ __('Bayar - Belum Aktif') }}
                </flux:button>
                <flux:button variant="outline" :href="route('orders')" wire:navigate>
                    {{ __('Lihat Order History') }}
                </flux:button>
            </div>

            <flux:text class="mt-2 text-xs">
                {{ __('Integrasi pembayaran belum diaktifkan. Pesanan Anda tercatat dengan status waiting for payment.') }}
            </flux:text>
        </div>
    @else
        @error('cart')
            <flux:callout variant="danger" :heading="$message" />
        @enderror

        @if ($this->cartItems === [])
            <div class="arcade-inset p-8 text-center">
                <flux:heading size="lg" class="arcade-pixel text-xs">{{ __('CART KOSONG') }}</flux:heading>
                <flux:text class="mt-3">{{ __('Keranjang Anda masih kosong. Silakan pilih menu terlebih dahulu.') }}</flux:text>
                <div class="mt-4">
                    <flux:button variant="primary" :href="route('menus')" wire:navigate class="arcade-button arcade-button-primary">
                        {{ __('Lihat Katalog Menu') }}
                    </flux:button>
                </div>
            </div>
        @else
            <div class="arcade-panel p-6">
                <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($this->cartItems as $entry)
                        <div
                            wire:key="cart-item-{{ $entry['menu']->id }}"
                            class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $entry['menu']->name }}</span>
                                    <flux:badge size="sm" :color="$entry['menu']->status->badgeColor()">
                                        {{ $entry['menu']->status->label() }}
                                    </flux:badge>
                                </div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $entry['menu']->formattedPrice() }} • {{ __('Stok tersedia: :stock', ['stock' => $entry['menu']->stock]) }}
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="inline-flex items-center gap-1.5">
                                    <flux:button size="xs" variant="outline" wire:click="updateQuantity({{ $entry['menu']->id }}, -1)">-</flux:button>
                                    <span class="min-w-6 text-center text-sm font-medium">{{ $entry['quantity'] }}</span>
                                    <flux:button size="xs" variant="outline" wire:click="updateQuantity({{ $entry['menu']->id }}, 1)">+</flux:button>
                                </div>

                                <span class="min-w-24 text-right text-sm font-semibold">
                                    Rp {{ number_format($entry['subtotal'], 0, ',', '.') }}
                                </span>

                                <flux:button size="xs" variant="danger" wire:click="removeItem({{ $entry['menu']->id }})">
                                    {{ __('Hapus') }}
                                </flux:button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4 space-y-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                    <flux:textarea wire:model="notes" :label="__('Catatan Pesanan (opsional)')" rows="2" />

                    <div class="flex items-center justify-between text-lg font-semibold">
                        <span>{{ __('Total Pembayaran') }}</span>
                        <span>Rp {{ number_format($this->cartTotal, 0, ',', '.') }}</span>
                    </div>

                    @if ($showPaymentUnavailableMessage)
                        <flux:callout variant="warning" :heading="__('Pembayaran belum tersedia.')" />
                    @endif

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <flux:button variant="primary" wire:click="confirmCheckout" wire:loading.attr="disabled" class="arcade-button arcade-button-primary">
                            {{ __('Checkout Pesanan') }}
                        </flux:button>

                        <flux:button variant="outline" disabled class="arcade-button" wire:loading.attr="disabled">
                            {{ __('Bayar - Belum Aktif') }}
                        </flux:button>
                    </div>

                    <flux:text class="text-xs">
                        {{ __('Catatan: Tombol "Bayar" belum berfungsi (Pembayaran belum tersedia). Klik Checkout Pesanan untuk membuat pesanan dengan status waiting for payment.') }}
                    </flux:text>
                </div>
            </div>
        @endif
    @endif

    <flux:modal name="confirm-checkout" focusable class="max-w-lg">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('Konfirmasi Checkout') }}</flux:heading>
                <flux:subheading class="mt-2">
                    {{ __('Apakan yakin untuk melakukan checkout? Pesanan yang sudah di-checkout tidak bisa dibatalkan') }}
                </flux:subheading>
            </div>

            <div class="flex justify-end gap-2">
                <flux:button variant="filled" wire:click="cancelCheckout">
                    {{ __('Batal') }}
                </flux:button>

                <flux:button
                    variant="primary"
                    wire:click="checkout"
                    wire:loading.attr="disabled"
                >
                    {{ __('Ya, Checkout') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
