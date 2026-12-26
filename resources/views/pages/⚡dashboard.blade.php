<?php

use App\Enums\MenuStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Menu;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component {
    /** @var array<string, int> */
    public array $adminStats = [];

    /** @var array<int, array<string, mixed>> */
    public array $recentOrders = [];

    /** @var array<int, array<string, mixed>> */
    public array $lowStockMenus = [];

    /** @var array<int, array<string, mixed>> */
    public array $recommendations = [];

    /** @var array<string, mixed>|null */
    public ?array $activeOrder = null;

    public int $cartCount = 0;

    public function mount(): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        /** @var array<int, int> $cart */
        $cart = session()->get('canteen_cart', []);
        $this->cartCount = array_sum($cart);

        if ($user->role === UserRole::Admin) {
            $this->loadAdminData();

            return;
        }

        $this->loadStudentData($user);
    }

    private function loadStudentData(\App\Models\User $user): void
    {
        $order = Order::query()
            ->with('items')
            ->where('user_id', $user->id)
            ->where('status', '!=', OrderStatus::Finished->value)
            ->latest()
            ->first();

        $this->activeOrder = $order ? [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'status_color' => $order->status->badgeColor(),
            'total' => $order->formattedTotal(),
            'created_at' => $order->created_at?->format('d M Y H:i'),
        ] : null;

        $this->recommendations = Menu::query()
            ->where('status', MenuStatus::Available->value)
            ->where('stock', '>', 0)
            ->where('is_available', true)
            ->latest()
            ->limit(3)
            ->get()
            ->map(fn (Menu $menu): array => [
                'id' => $menu->id,
                'name' => $menu->name,
                'category' => $menu->category,
                'stock' => $menu->stock,
                'price' => $menu->formattedPrice(),
            ])
            ->all();
    }

    private function loadAdminData(): void
    {
        $this->adminStats = [
            'today' => Order::query()->whereDate('created_at', today())->count(),
            'confirmation' => Order::query()->where('status', OrderStatus::WaitingForConfirmation->value)->count(),
            'ready' => Order::query()->where('status', OrderStatus::ReadyToPickUp->value)->count(),
            'sold_out' => Menu::query()->where('status', MenuStatus::SoldOut->value)->count(),
        ];

        $this->recentOrders = Order::query()
            ->with(['user', 'items'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'student_name' => $order->user->name,
                'nis' => $order->user->nis,
                'items' => $order->items->map(fn ($item): string => $item->menu_name.' × '.$item->quantity)->implode(', '),
                'status' => $order->status->label(),
                'status_color' => $order->status->badgeColor(),
            ])
            ->all();

        $this->lowStockMenus = Menu::query()
            ->where('stock', '<=', 2)
            ->orderBy('stock')
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(fn (Menu $menu): array => [
                'id' => $menu->id,
                'name' => $menu->name,
                'stock' => $menu->stock,
            ])
            ->all();
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    @if (auth()->user()->role === UserRole::Admin)
        <div class="arcade-panel p-5">
            <flux:heading size="xl" class="arcade-pixel text-sm leading-relaxed">{{ __('ADMIN DASHBOARD') }}</flux:heading>
            <flux:text class="mt-2">{{ __('Ringkasan operasional kantin hari ini.') }}</flux:text>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @php
                $statColors = [
                    'cyan' => 'var(--arcade-cyan)',
                    'amber' => 'var(--arcade-yellow)',
                    'green' => 'var(--arcade-green)',
                    'red' => '#ef4444',
                ];
            @endphp
            @foreach ([
                'today' => [__('Pesanan Hari Ini'), 'cyan'],
                'confirmation' => [__('Perlu Konfirmasi'), 'amber'],
                'ready' => [__('Siap Diambil'), 'green'],
                'sold_out' => [__('Menu Sold Out'), 'red'],
            ] as $key => [$label, $accent])
                <flux:card wire:key="admin-stat-{{ $key }}" class="arcade-panel">
                    <div class="arcade-hud text-xs text-[var(--arcade-muted)]">{{ $label }}</div>
                    <div class="arcade-pixel mt-4 text-2xl" style="color: {{ $statColors[$accent] }}">{{ $adminStats[$key] ?? 0 }}</div>
                </flux:card>
            @endforeach
        </div>

        <div class="flex flex-wrap gap-3">
            <flux:button :href="route('admin.menus')" wire:navigate class="arcade-button arcade-button-primary">{{ __('Kelola Menu & Stok') }}</flux:button>
            <flux:button :href="route('admin.orders')" wire:navigate class="arcade-button arcade-button-outline">{{ __('Order List') }}</flux:button>
            <flux:button :href="route('admin.users')" wire:navigate class="arcade-button arcade-button-outline">{{ __('Kelola Siswa/User') }}</flux:button>
        </div>

        <flux:card class="arcade-table p-4">
            <div class="flex items-center justify-between gap-3">
                <flux:heading size="lg" class="arcade-hud">{{ __('Pesanan Terbaru') }}</flux:heading>
                <flux:button size="sm" :href="route('admin.orders')" wire:navigate variant="outline">{{ __('Lihat Semua') }}</flux:button>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr>
                            <th class="p-3">{{ __('Siswa') }}</th>
                            <th class="p-3">{{ __('Ringkasan Item') }}</th>
                            <th class="p-3">{{ __('Status') }}</th>
                            <th class="p-3 text-right">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentOrders as $order)
                            <tr wire:key="dashboard-recent-order-{{ $order['id'] }}">
                                <td class="p-3">
                                    <div class="font-medium">{{ $order['student_name'] }}</div>
                                    <div class="arcade-hud text-xs">{{ $order['nis'] }}</div>
                                </td>
                                <td class="p-3">{{ $order['items'] ?: __('Tidak ada item') }}</td>
                                <td class="p-3"><flux:badge :color="$order['status_color']">{{ $order['status'] }}</flux:badge></td>
                                <td class="p-3 text-right">
                                    <flux:button size="sm" :href="route('admin.orders')" wire:navigate variant="outline">{{ __('Order List') }}</flux:button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-8 text-center">
                                    <div class="arcade-pixel text-xs">{{ __('NO QUESTS FOUND') }}</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </flux:card>

        @if ($lowStockMenus !== [])
            <flux:card class="arcade-panel p-5">
                <flux:heading size="lg" class="arcade-hud">{{ __('Stok Menipis') }}</flux:heading>
                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    @foreach ($lowStockMenus as $menu)
                        <div wire:key="dashboard-low-stock-{{ $menu['id'] }}" class="arcade-inset flex items-center justify-between p-3">
                            <span>{{ $menu['name'] }}</span>
                            <flux:badge color="amber">{{ __('Stok') }} {{ $menu['stock'] }}</flux:badge>
                        </div>
                    @endforeach
                </div>
            </flux:card>
        @endif
    @else
        @php
            $statusSteps = [
                OrderStatus::WaitingForPayment->value,
                OrderStatus::WaitingForConfirmation->value,
                OrderStatus::ReadyToPickUp->value,
                OrderStatus::Finished->value,
            ];
            $activeStatusIndex = $activeOrder ? array_search($activeOrder['status'], $statusSteps, true) : false;
        @endphp

        <div class="arcade-panel p-5">
            <flux:heading size="xl" class="arcade-pixel text-sm leading-relaxed">{{ __('STUDENT DASHBOARD') }}</flux:heading>
            <flux:text class="mt-3">{{ __('Halo, :name!', ['name' => auth()->user()->name]) }}</flux:text>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <span class="arcade-hud">{{ __('NIS') }} {{ auth()->user()->nis }}</span>
                <flux:badge color="cyan">{{ auth()->user()->role->label() }}</flux:badge>
            </div>
        </div>

        <flux:card class="arcade-panel p-5">
            <flux:heading size="lg" class="arcade-hud">{{ __('Status Pesanan Aktif') }}</flux:heading>

            @if ($activeOrder)
                <div class="mt-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="font-mono font-semibold">{{ $activeOrder['order_number'] }}</div>
                            <div class="text-sm text-[var(--arcade-muted)]">{{ $activeOrder['created_at'] }} · {{ $activeOrder['total'] }}</div>
                        </div>
                        <flux:badge :color="$activeOrder['status_color']">{{ $activeOrder['status_label'] }}</flux:badge>
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-4">
                        @foreach ($statusSteps as $index => $statusValue)
                            @php
                                $status = OrderStatus::from($statusValue);
                                $completed = $activeStatusIndex !== false && $index <= $activeStatusIndex;
                            @endphp
                            <div wire:key="student-status-step-{{ $statusValue }}" class="arcade-inset p-3 {{ $completed ? 'bg-[color-mix(in_srgb,var(--arcade-cyan)_18%,var(--arcade-panel))]' : 'opacity-60' }}">
                                <div class="arcade-hud text-[11px]">{{ $status->label() }}</div>
                                <div class="mt-2 text-lg">{{ $completed ? '■' : '□' }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="arcade-inset mt-4 p-8 text-center">
                    <div class="arcade-pixel text-xs">{{ __('BELUM ADA MISI AKTIF') }}</div>
                    <flux:text class="mt-3">{{ __('Belum ada pesanan aktif. Pilih menu favoritmu dan mulai pesanan baru.') }}</flux:text>
                </div>
            @endif
        </flux:card>

        <div class="grid gap-3 sm:grid-cols-3">
            <flux:button :href="route('menus')" wire:navigate class="arcade-button arcade-button-primary">{{ __('Buka Katalog Menu') }}</flux:button>
            <flux:button :href="route('checkout')" wire:navigate class="arcade-button arcade-button-outline">
                {{ __('Keranjang') }} <flux:badge color="cyan">{{ $cartCount }}</flux:badge>
            </flux:button>
            <flux:button :href="route('orders')" wire:navigate class="arcade-button arcade-button-outline">{{ __('Riwayat Pesanan') }}</flux:button>
        </div>

        @if ($recommendations !== [])
            <div>
                <flux:heading size="lg" class="arcade-hud">{{ __('Rekomendasi Menu') }}</flux:heading>
                <div class="mt-3 grid gap-4 md:grid-cols-3">
                    @foreach ($recommendations as $menu)
                        <flux:card wire:key="dashboard-recommendation-{{ $menu['id'] }}" class="arcade-panel">
                            <div class="arcade-hud text-lg">{{ $menu['name'] }}</div>
                            <flux:text class="mt-2 capitalize">{{ $menu['category'] }} · {{ __('Stok') }} {{ $menu['stock'] }}</flux:text>
                            <div class="arcade-hud mt-4 text-[var(--arcade-yellow)]">{{ $menu['price'] }}</div>
                        </flux:card>
                    @endforeach
                </div>
            </div>
        @endif
    @endif
</div>
