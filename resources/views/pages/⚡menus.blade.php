<?php

use App\Enums\MenuStatus;
use App\Models\Menu;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Katalog Menu Kantin')] class extends Component {
    public string $category = 'semua';

    /**
     * Add one unit of the given menu to the session cart.
     */
    public function addToCart(int $menuId): void
    {
        $menu = Menu::query()->find($menuId);

        if (! $menu || ! $menu->isOrderable()) {
            Flux::toast(variant: 'danger', text: __('Menu ini sedang habis dan tidak dapat dipesan.'));

            return;
        }

        /** @var array<int, int> $cart */
        $cart = session()->get('canteen_cart', []);
        $currentQty = $cart[$menu->id] ?? 0;

        if ($menu->stock <= $currentQty) {
            Flux::toast(variant: 'danger', text: __('Stok :menu tidak mencukupi.', ['menu' => $menu->name]));

            return;
        }

        $cart[$menu->id] = $currentQty + 1;
        session()->put('canteen_cart', $cart);

        unset($this->cartCount);

        Flux::toast(variant: 'success', text: __(':menu ditambahkan ke keranjang.', ['menu' => $menu->name]));
    }

    /**
     * Get the total item count currently in the session cart.
     */
    #[Computed]
    public function cartCount(): int
    {
        /** @var array<int, int> $cart */
        $cart = session()->get('canteen_cart', []);

        return array_sum($cart);
    }

    /**
     * Get menus that are available or pre-order for siswa (sold_out is hidden).
     *
     * @return Collection<int, Menu>
     */
    #[Computed]
    public function menus(): Collection
    {
        return Menu::query()
            ->whereIn('status', [MenuStatus::Available->value, MenuStatus::PreOrder->value])
            ->when(
                in_array($this->category, ['makanan', 'minuman', 'snack'], true),
                fn ($query) => $query->where('category', $this->category),
            )
            ->orderBy('name')
            ->get();
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="arcade-panel flex flex-col gap-4 p-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <flux:heading size="xl" class="arcade-pixel text-sm leading-relaxed">{{ __('KATALOG MENU') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Pilih menu tersedia atau pre-order untuk ditambahkan ke keranjang.') }}</flux:text>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @foreach (['semua' => 'Semua', 'makanan' => 'Makanan', 'minuman' => 'Minuman', 'snack' => 'Snack'] as $value => $label)
                <flux:button
                    wire:key="filter-{{ $value }}"
                    size="sm"
                    :variant="$category === $value ? 'primary' : 'outline'"
                    wire:click="$set('category', '{{ $value }}')"
                    class="arcade-button {{ $category === $value ? 'arcade-button-primary' : 'arcade-button-outline' }}"
                >
                    {{ __($label) }}
                </flux:button>
            @endforeach

            <flux:button size="sm" variant="filled" icon="shopping-cart" :href="route('checkout')" wire:navigate class="arcade-button arcade-button-primary">
                {{ __('Keranjang') }} ({{ $this->cartCount }})
            </flux:button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($this->menus as $menu)
            <div
                wire:key="catalog-menu-{{ $menu->id }}"
                class="arcade-panel flex flex-col justify-between gap-4 p-5"
            >
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <flux:heading size="lg" class="arcade-hud">{{ $menu->name }}</flux:heading>
                        <flux:badge :color="$menu->status->badgeColor()" class="arcade-hud">
                            {{ $menu->status->label() }}
                        </flux:badge>
                    </div>

                    <div class="mt-1 flex items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                        <span class="capitalize">{{ $menu->category }}</span>
                        <span>•</span>
                        <span>{{ __('Stok: :stock', ['stock' => $menu->stock]) }}</span>
                    </div>

                    @if ($menu->description)
                        <flux:text class="mt-2">{{ $menu->description }}</flux:text>
                    @endif
                </div>

                <div class="flex items-center justify-between gap-2 pt-2">
                    <div class="arcade-hud border-2 border-[var(--arcade-border)] bg-[var(--arcade-yellow)] px-2 py-1 text-sm text-black">
                        {{ $menu->formattedPrice() }}
                    </div>

                    <flux:button
                        size="sm"
                        variant="primary"
                        wire:click="addToCart({{ $menu->id }})"
                        :disabled="$menu->stock < 1"
                        wire:loading.attr="disabled"
                        class="arcade-button arcade-button-primary"
                    >
                        {{ $menu->stock < 1 ? __('Stok Habis') : __('Tambah') }}
                    </flux:button>
                </div>
            </div>
        @empty
            <div class="arcade-inset col-span-full p-8 text-center">
                <flux:heading size="lg" class="arcade-pixel text-xs">{{ __('ZONE KOSONG') }}</flux:heading>
                <flux:text class="mt-3">{{ __('Belum ada menu yang tersedia pada kategori ini.') }}</flux:text>
            </div>
        @endforelse
    </div>
</div>
