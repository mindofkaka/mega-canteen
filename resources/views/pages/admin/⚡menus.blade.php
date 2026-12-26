<?php

use App\Enums\MenuStatus;
use App\Models\Menu;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Authorize;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Kelola Menu Kantin')] class extends Component {
    public ?int $editingMenuId = null;

    public string $name = '';

    public string $description = '';

    public int|string $price = '';

    public string $category = 'makanan';

    public int|string $stock = 0;

    public bool $is_pre_order = false;

    /**
     * Authorize every request (mount and subsequent Livewire updates).
     */
    public function boot(): void
    {
        $this->authorize('admin');
    }

    /**
     * Load a menu item into the form for editing.
     */
    #[Authorize('admin')]
    public function edit(Menu $menu): void
    {
        $this->resetValidation();

        $this->editingMenuId = $menu->id;
        $this->name = $menu->name;
        $this->description = $menu->description ?? '';
        $this->price = $menu->price;
        $this->category = $menu->category;
        $this->stock = $menu->stock;
        $this->is_pre_order = $menu->isPreOrder();
    }

    /**
     * Reset the form back to create mode.
     */
    #[Authorize('admin')]
    public function resetForm(): void
    {
        $this->resetValidation();
        $this->reset(['editingMenuId', 'name', 'description', 'price']);
        $this->category = 'makanan';
        $this->stock = 0;
        $this->is_pre_order = false;
    }

    /**
     * Preview the resolved status based on current stock and pre-order flag.
     */
    #[Computed]
    public function previewStatus(): MenuStatus
    {
        return MenuStatus::resolve(max(0, (int) $this->stock), $this->is_pre_order);
    }

    /**
     * Store a new menu item or update an existing one.
     */
    #[Authorize('admin')]
    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'integer', 'min:500', 'max:1000000'],
            'category' => ['required', 'string', Rule::in(['makanan', 'minuman', 'snack'])],
            'stock' => ['required', 'integer', 'min:0', 'max:10000'],
            'is_pre_order' => ['boolean'],
        ]);

        $status = MenuStatus::resolve((int) $validated['stock'], (bool) $validated['is_pre_order']);

        $payload = [
            'name' => $validated['name'],
            'description' => $validated['description'],
            'price' => (int) $validated['price'],
            'category' => $validated['category'],
            'stock' => (int) $validated['stock'],
            'status' => $status,
            'is_available' => $status !== MenuStatus::SoldOut,
        ];

        if ($this->editingMenuId !== null) {
            Menu::query()->findOrFail($this->editingMenuId)->update($payload);
            Flux::toast(variant: 'success', text: __('Menu berhasil diperbarui.'));
        } else {
            Menu::query()->create($payload);
            Flux::toast(variant: 'success', text: __('Menu berhasil ditambahkan ke katalog.'));
        }

        $this->resetForm();
        unset($this->menus);
    }

    /**
     * Adjust a menu's stock directly from the list and recalculate status automatically.
     */
    #[Authorize('admin')]
    public function adjustStock(Menu $menu, int $delta): void
    {
        $newStock = max(0, $menu->stock + $delta);
        $status = MenuStatus::resolve($newStock, $menu->isPreOrder());

        $menu->update([
            'stock' => $newStock,
            'status' => $status,
            'is_available' => $status !== MenuStatus::SoldOut,
        ]);

        unset($this->menus);
    }

    /**
     * Toggle a menu between pre-order mode and stock-driven status.
     */
    #[Authorize('admin')]
    public function togglePreOrder(Menu $menu): void
    {
        $status = MenuStatus::resolve($menu->stock, ! $menu->isPreOrder());

        $menu->update([
            'status' => $status,
            'is_available' => $status !== MenuStatus::SoldOut,
        ]);

        unset($this->menus);
    }

    /**
     * Delete a menu item.
     */
    #[Authorize('admin')]
    public function delete(Menu $menu): void
    {
        $menu->delete();

        if ($this->editingMenuId === $menu->id) {
            $this->resetForm();
        }

        unset($this->menus);

        Flux::toast(variant: 'success', text: __('Menu berhasil dihapus.'));
    }

    /**
     * Get all menus ordered from newest to oldest.
     *
     * @return Collection<int, Menu>
     */
    #[Computed]
    public function menus(): Collection
    {
        return Menu::query()->latest()->get();
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="arcade-panel p-5">
        <flux:heading size="xl" class="arcade-pixel text-sm leading-relaxed">{{ __('KELOLA MENU') }}</flux:heading>
        <flux:text class="mt-1">
            {{ __('Atur stok dan status menu. Stok 0 otomatis menjadi sold_out kecuali ditandai pre_order.') }}
        </flux:text>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="arcade-panel p-6">
            <flux:heading size="lg">
                {{ $editingMenuId ? __('Edit Menu') : __('Tambah Menu') }}
            </flux:heading>

            <form wire:submit="save" class="mt-4 space-y-4">
                <flux:input wire:model="name" :label="__('Nama Menu')" type="text" required />

                <flux:select wire:model="category" :label="__('Kategori')" required>
                    <flux:select.option value="makanan">{{ __('Makanan') }}</flux:select.option>
                    <flux:select.option value="minuman">{{ __('Minuman') }}</flux:select.option>
                    <flux:select.option value="snack">{{ __('Snack') }}</flux:select.option>
                </flux:select>

                <flux:input wire:model="price" :label="__('Harga (Rp)')" type="number" min="500" step="500" required />

                <flux:input wire:model.live="stock" :label="__('Stok')" type="number" min="0" required />

                <flux:switch wire:model.live="is_pre_order" :label="__('Tandai sebagai Pre-Order')" />

                <div class="flex items-center justify-between rounded-lg border border-zinc-200 px-3 py-2 text-sm dark:border-zinc-700">
                    <span class="text-zinc-600 dark:text-zinc-400">{{ __('Status otomatis:') }}</span>
                    <flux:badge :color="$this->previewStatus->badgeColor()">
                        {{ $this->previewStatus->label() }}
                    </flux:badge>
                </div>

                <flux:textarea wire:model="description" :label="__('Deskripsi (opsional)')" rows="3" />

                <div class="flex items-center gap-2 pt-2">
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" class="arcade-button arcade-button-primary">
                        {{ $editingMenuId ? __('Simpan Perubahan') : __('Tambah Menu') }}
                    </flux:button>

                    @if ($editingMenuId)
                        <flux:button type="button" variant="ghost" wire:click="resetForm">
                            {{ __('Batal') }}
                        </flux:button>
                    @endif
                </div>
            </form>
        </div>

        <div class="arcade-table p-6 lg:col-span-2">
            <flux:heading size="lg">{{ __('Daftar Menu') }}</flux:heading>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                        <tr>
                            <th class="py-2 pe-4 font-medium">{{ __('Menu') }}</th>
                            <th class="py-2 pe-4 font-medium">{{ __('Harga') }}</th>
                            <th class="py-2 pe-4 font-medium">{{ __('Stok') }}</th>
                            <th class="py-2 pe-4 font-medium">{{ __('Status') }}</th>
                            <th class="py-2 text-right font-medium">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @forelse ($this->menus as $menu)
                            <tr wire:key="admin-menu-{{ $menu->id }}">
                                <td class="py-3 pe-4">
                                    <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $menu->name }}</div>
                                    <div class="text-xs capitalize text-zinc-500 dark:text-zinc-400">
                                        {{ $menu->category }}
                                        @if ($menu->description)
                                            — {{ $menu->description }}
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 pe-4 font-medium text-zinc-900 dark:text-zinc-100">
                                    {{ $menu->formattedPrice() }}
                                </td>
                                <td class="py-3 pe-4">
                                    <div class="inline-flex items-center gap-1.5">
                                        <flux:button size="xs" variant="outline" wire:click="adjustStock({{ $menu->id }}, -1)" wire:loading.attr="disabled">-</flux:button>
                                        <span class="min-w-8 text-center font-medium">{{ $menu->stock }}</span>
                                        <flux:button size="xs" variant="outline" wire:click="adjustStock({{ $menu->id }}, 1)" wire:loading.attr="disabled">+</flux:button>
                                    </div>
                                </td>
                                <td class="py-3 pe-4">
                                    <flux:badge :color="$menu->status->badgeColor()">
                                        {{ $menu->status->label() }}
                                    </flux:badge>
                                </td>
                                <td class="py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <flux:button size="xs" variant="outline" wire:click="togglePreOrder({{ $menu->id }})">
                                            {{ $menu->isPreOrder() ? __('Nonaktifkan PO') : __('Jadikan PO') }}
                                        </flux:button>
                                        <flux:button size="xs" variant="ghost" wire:click="edit({{ $menu->id }})">
                                            {{ __('Edit') }}
                                        </flux:button>
                                        <flux:button
                                            size="xs"
                                            variant="danger"
                                            wire:click="delete({{ $menu->id }})"
                                            wire:confirm="{{ __('Hapus menu ini?') }}"
                                            wire:loading.attr="disabled"
                                        >
                                            {{ __('Hapus') }}
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center">
                                    <div class="arcade-pixel text-xs">{{ __('MENU ZONE EMPTY') }}</div>
                                    <div class="mt-3">{{ __('Belum ada menu yang ditambahkan.') }}</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
