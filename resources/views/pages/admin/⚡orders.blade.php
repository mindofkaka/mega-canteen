<?php

use App\Enums\MenuStatus;
use App\Enums\OrderStatus;
use App\Models\Menu;
use App\Models\Order;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Authorize;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Order List')] class extends Component {
    public string $tab = 'all';

    public string $statusFilter = 'all';

    public ?int $confirmingDeleteOrderId = null;

    public string $confirmingDeleteOrderNumber = '';

    public string $confirmingDeleteStudentName = '';

    /**
     * Authorize every request (mount and subsequent Livewire updates).
     */
    public function boot(): void
    {
        $this->authorize('admin');
    }

    /**
     * Update an order's status.
     */
    #[Authorize('admin')]
    public function updateStatus(Order $order, string $status): void
    {
        Validator::make(
            ['status' => $status],
            ['status' => ['required', Rule::enum(OrderStatus::class)]],
        )->validate();

        $order->update([
            'status' => OrderStatus::from($status),
        ]);

        unset($this->orders, $this->preOrderCount);

        Flux::toast(variant: 'success', text: __('Status pesanan :number diperbarui.', ['number' => $order->order_number]));
    }

    /**
     * Open confirmation modal before cancelling/deleting an order.
     */
    #[Authorize('admin')]
    public function confirmDeleteOrder(Order $order): void
    {
        $order->loadMissing('user');

        $this->confirmingDeleteOrderId = $order->id;
        $this->confirmingDeleteOrderNumber = $order->order_number;
        $this->confirmingDeleteStudentName = $order->user->name;

        Flux::modal('confirm-delete-order')->show();
    }

    /**
     * Close the delete confirmation modal and reset state.
     */
    #[Authorize('admin')]
    public function cancelDeleteOrder(): void
    {
        $this->reset(['confirmingDeleteOrderId', 'confirmingDeleteOrderNumber', 'confirmingDeleteStudentName']);
        Flux::modal('confirm-delete-order')->close();
    }

    /**
     * Delete/cancel the confirmed order and restore menu stock.
     */
    #[Authorize('admin')]
    public function deleteOrder(): void
    {
        if ($this->confirmingDeleteOrderId === null) {
            return;
        }

        $orderNumber = $this->confirmingDeleteOrderNumber;

        DB::transaction(function (): void {
            $order = Order::query()
                ->with('items')
                ->find($this->confirmingDeleteOrderId);

            if (! $order) {
                return;
            }

            foreach ($order->items as $item) {
                if ($item->menu_id === null) {
                    continue;
                }

                $menu = Menu::query()->lockForUpdate()->find($item->menu_id);

                if (! $menu) {
                    continue;
                }

                $restoredStock = $menu->stock + $item->quantity;
                $newStatus = MenuStatus::resolve($restoredStock, $menu->isPreOrder());

                $menu->update([
                    'stock' => $restoredStock,
                    'status' => $newStatus,
                    'is_available' => $newStatus !== MenuStatus::SoldOut,
                ]);
            }

            $order->delete();
        });

        $this->reset(['confirmingDeleteOrderId', 'confirmingDeleteOrderNumber', 'confirmingDeleteStudentName']);
        Flux::modal('confirm-delete-order')->close();

        unset($this->orders, $this->preOrderCount);

        Flux::toast(variant: 'success', text: __('Pesanan :number berhasil dibatalkan dan dihapus.', ['number' => $orderNumber]));
    }

    /**
     * Count orders that include at least one pre-order item.
     */
    #[Computed]
    public function preOrderCount(): int
    {
        return Order::query()
            ->whereHas('items', fn ($query) => $query->where('is_pre_order', true))
            ->count();
    }

    /**
     * Get orders filtered by tab and status.
     *
     * @return Collection<int, Order>
     */
    #[Computed]
    public function orders(): Collection
    {
        $validStatuses = array_map(
            fn (OrderStatus $status): string => $status->value,
            OrderStatus::cases(),
        );

        return Order::query()
            ->with(['user', 'items.menu'])
            ->when(
                $this->tab === 'pre_order',
                fn ($query) => $query->whereHas('items', fn ($itemQuery) => $itemQuery->where('is_pre_order', true)),
            )
            ->when(
                in_array($this->statusFilter, $validStatuses, true),
                fn ($query) => $query->where('status', $this->statusFilter),
            )
            ->latest()
            ->get();
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="arcade-panel p-5">
        <flux:heading size="xl" class="arcade-pixel text-sm leading-relaxed">{{ __('ORDER LIST') }}</flux:heading>
        <flux:text class="mt-1">
            {{ __('Kelola semua pesanan masuk, ubah status pesanan, dan batalkan pesanan pre-order jika stok habis.') }}
        </flux:text>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap gap-2">
            <flux:button
                size="sm"
                :variant="$tab === 'all' ? 'primary' : 'outline'"
                wire:click="$set('tab', 'all')"
            >
                {{ __('Semua Pesanan') }}
            </flux:button>

            <flux:button
                size="sm"
                :variant="$tab === 'pre_order' ? 'primary' : 'outline'"
                wire:click="$set('tab', 'pre_order')"
            >
                {{ __('Pre-Order') }} ({{ $this->preOrderCount }})
            </flux:button>
        </div>

        <div class="w-full sm:w-64">
            <flux:select wire:model.live="statusFilter" :placeholder="__('Filter Status')">
                <flux:select.option value="all">{{ __('Semua Status') }}</flux:select.option>
                @foreach (\App\Enums\OrderStatus::cases() as $statusOption)
                    <flux:select.option :value="$statusOption->value">
                        {{ $statusOption->label() }}
                    </flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    <div class="arcade-table overflow-hidden p-4">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-200 text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                    <tr>
                        <th class="py-2 pe-4 font-medium">{{ __('Order') }}</th>
                        <th class="py-2 pe-4 font-medium">{{ __('Siswa') }}</th>
                        <th class="py-2 pe-4 font-medium">{{ __('Item') }}</th>
                        <th class="py-2 pe-4 font-medium">{{ __('Total') }}</th>
                        <th class="py-2 pe-4 font-medium">{{ __('Status') }}</th>
                        <th class="py-2 text-right font-medium">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($this->orders as $order)
                        <tr wire:key="admin-order-{{ $order->id }}">
                            <td class="py-3 pe-4 align-top">
                                <div class="font-mono text-xs font-semibold">{{ $order->order_number }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $order->created_at?->format('d M Y H:i') }}
                                </div>
                            </td>
                            <td class="py-3 pe-4 align-top">
                                <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $order->user->name }}</div>
                                <div class="font-mono text-xs text-zinc-500 dark:text-zinc-400">{{ $order->user->nis }}</div>
                            </td>
                            <td class="py-3 pe-4 align-top">
                                <ul class="space-y-1">
                                    @foreach ($order->items as $item)
                                        <li wire:key="admin-order-item-{{ $item->id }}" class="text-xs">
                                            <span class="font-medium">{{ $item->menu_name }}</span>
                                            <span class="text-zinc-500"> × {{ $item->quantity }}</span>
                                            @if ($item->is_pre_order)
                                                <flux:badge size="sm" color="amber" class="ms-1">{{ __('PO') }}</flux:badge>
                                                @if ($item->menu && $item->menu->stock === 0)
                                                    <span class="ms-1 text-red-600 dark:text-red-400">{{ __('(Stok PO habis)') }}</span>
                                                @endif
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($order->notes)
                                    <div class="mt-1 text-xs italic text-zinc-500 dark:text-zinc-400">
                                        {{ __('Catatan: :notes', ['notes' => $order->notes]) }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 pe-4 align-top font-medium text-zinc-900 dark:text-zinc-100">
                                {{ $order->formattedTotal() }}
                            </td>
                            <td class="py-3 pe-4 align-top">
                                <flux:badge :color="$order->status->badgeColor()" class="mb-2">
                                    {{ $order->status->label() }}
                                </flux:badge>

                                <flux:select
                                    size="sm"
                                    wire:change="updateStatus({{ $order->id }}, $event.target.value)"
                                    :aria-label="__('Ubah status pesanan')"
                                >
                                    @foreach (\App\Enums\OrderStatus::cases() as $statusOption)
                                        <flux:select.option
                                            :value="$statusOption->value"
                                            :selected="$order->status === $statusOption"
                                        >
                                            {{ $statusOption->label() }}
                                        </flux:select.option>
                                    @endforeach
                                </flux:select>
                            </td>
                            <td class="py-3 text-right align-top">
                                <flux:button
                                    size="xs"
                                    variant="danger"
                                    wire:click="confirmDeleteOrder({{ $order->id }})"
                                    wire:loading.attr="disabled"
                                    class="arcade-button arcade-button-danger"
                                >
                                    {{ __('Hapus / Batalkan') }}
                                </flux:button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center">
                                <div class="arcade-pixel text-xs">{{ __('NO QUESTS FOUND') }}</div>
                                <div class="mt-3">{{ __('Belum ada petualangan/pesanan pada filter ini.') }}</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <flux:modal name="confirm-delete-order" focusable class="max-w-lg">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">{{ __('Konfirmasi Pembatalan Pesanan') }}</flux:heading>
                <flux:subheading class="mt-2">
                    {{ __('Apakah Anda yakin ingin membatalkan dan menghapus pesanan :number milik :student? Tindakan ini tidak dapat dibatalkan dan stok menu akan dikembalikan.', [
                        'number' => $confirmingDeleteOrderNumber,
                        'student' => $confirmingDeleteStudentName,
                    ]) }}
                </flux:subheading>
            </div>

            <div class="flex justify-end gap-2">
                <flux:button variant="filled" wire:click="cancelDeleteOrder">
                    {{ __('Batal') }}
                </flux:button>

                <flux:button variant="danger" wire:click="deleteOrder" data-test="confirm-delete-order-button">
                    {{ __('Ya, Hapus Pesanan') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
