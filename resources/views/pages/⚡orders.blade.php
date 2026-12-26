<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Order History')] class extends Component {
    /**
     * Show placeholder notice when user clicks the Pay button.
     */
    public function showPaymentNotice(): void
    {
        Flux::toast(variant: 'warning', text: __('Pembayaran belum tersedia.'));
    }

    /**
     * Get orders belonging strictly to the authenticated user.
     *
     * @return Collection<int, Order>
     */
    #[Computed]
    public function orders(): Collection
    {
        return Order::query()
            ->with('items')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();
    }
}; ?>

<div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
    <div class="arcade-panel flex flex-wrap items-center justify-between gap-3 p-5">
        <div>
            <flux:heading size="xl" class="arcade-pixel text-sm leading-relaxed">{{ __('ORDER HISTORY') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Riwayat pesanan dan status terbaru pesanan Anda.') }}</flux:text>
        </div>

        <flux:button size="sm" variant="primary" :href="route('menus')" wire:navigate class="arcade-button arcade-button-primary">
            {{ __('Pesan Menu') }}
        </flux:button>
    </div>

    <div class="space-y-4">
        @forelse ($this->orders as $order)
            <div
                wire:key="history-order-{{ $order->id }}"
                class="arcade-panel p-5"
            >
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="font-mono text-sm font-semibold">{{ $order->order_number }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">
                            {{ $order->created_at?->format('d M Y H:i') }}
                        </div>
                    </div>

                    <flux:badge :color="$order->status->badgeColor()">
                        {{ $order->status->label() }}
                    </flux:badge>
                </div>

                <div class="mt-4 divide-y divide-zinc-100 text-sm dark:divide-zinc-800">
                    @foreach ($order->items as $item)
                        <div wire:key="history-item-{{ $item->id }}" class="flex items-center justify-between py-2">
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

                @if ($order->notes)
                    <flux:text class="mt-2 text-xs italic">
                        {{ __('Catatan: :notes', ['notes' => $order->notes]) }}
                    </flux:text>
                @endif

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 pt-3 dark:border-zinc-700">
                    <div class="text-base font-semibold">
                        {{ __('Total: :total', ['total' => $order->formattedTotal()]) }}
                    </div>

                    @if ($order->status === \App\Enums\OrderStatus::WaitingForPayment)
                        <flux:button size="sm" variant="outline" disabled class="arcade-button">
                            {{ __('Bayar - Belum Aktif') }}
                        </flux:button>
                    @endif
                </div>
            </div>
        @empty
            <div class="arcade-inset p-10 text-center">
                <flux:heading size="lg" class="arcade-pixel text-xs">{{ __('BELUM ADA PETUALANGAN') }}</flux:heading>
                <flux:text class="mt-2">
                    {{ __('Pesanan yang Anda buat akan muncul di sini beserta status terbarunya.') }}
                </flux:text>
                <div class="mt-4">
                    <flux:button variant="primary" :href="route('menus')" wire:navigate class="arcade-button arcade-button-primary">
                        {{ __('Lihat Katalog Menu') }}
                    </flux:button>
                </div>
            </div>
        @endforelse
    </div>
</div>
