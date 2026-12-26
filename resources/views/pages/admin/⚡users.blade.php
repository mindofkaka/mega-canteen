<?php

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Authorize;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Kelola Pengguna')] class extends Component {
    use PasswordValidationRules, ProfileValidationRules;

    public string $search = '';

    public ?int $editingUserId = null;

    public string $name = '';

    public string $nis = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $role = 'siswa';

    /**
     * Authorize every request (mount and subsequent Livewire updates).
     */
    public function boot(): void
    {
        $this->authorize('admin');
    }

    /**
     * Load a user into the form for editing.
     */
    #[Authorize('admin')]
    public function edit(User $user): void
    {
        $this->resetValidation();

        $this->editingUserId = $user->id;
        $this->name = $user->name;
        $this->nis = $user->nis;
        $this->email = $user->email ?? '';
        $this->role = $user->role->value;
        $this->password = '';
        $this->password_confirmation = '';
    }

    /**
     * Reset the form to create mode.
     */
    #[Authorize('admin')]
    public function resetForm(): void
    {
        $this->resetValidation();
        $this->reset(['editingUserId', 'name', 'nis', 'email', 'password', 'password_confirmation']);
        $this->role = UserRole::Siswa->value;
    }

    /**
     * Create a new user or update an existing user.
     */
    #[Authorize('admin')]
    public function save(): void
    {
        $isEditing = $this->editingUserId !== null;

        $this->nis = Str::lower(trim($this->nis));
        $this->email = Str::lower(trim($this->email));

        $rules = [
            'name' => $this->nameRules(),
            'nis' => $this->nisRules($this->editingUserId),
            'email' => $this->emailRules($this->editingUserId, required: false),
            'role' => ['required', Rule::enum(UserRole::class)],
        ];

        if (! $isEditing || $this->password !== '') {
            $rules['password'] = $this->passwordRules();
        }

        $validated = $this->validate($rules);
        $email = filled($validated['email'] ?? null) ? $validated['email'] : null;

        if ($isEditing) {
            $user = User::query()->findOrFail($this->editingUserId);
            $user->name = $validated['name'];
            $user->nis = $validated['nis'];
            $user->email = $email;
            $user->role = UserRole::from($validated['role']);

            if (isset($validated['password'])) {
                $user->password = $validated['password'];
            }

            $user->save();

            Flux::toast(variant: 'success', text: __('Pengguna berhasil diperbarui.'));
        } else {
            $user = new User([
                'name' => $validated['name'],
                'nis' => $validated['nis'],
                'email' => $email,
                'password' => $validated['password'],
            ]);
            $user->role = UserRole::from($validated['role']);
            $user->email_verified_at = now();
            $user->save();

            Flux::toast(variant: 'success', text: __('Pengguna berhasil ditambahkan.'));
        }

        $this->resetForm();
        unset($this->users);
    }

    /**
     * Delete the specified user.
     */
    #[Authorize('admin')]
    public function delete(User $user): void
    {
        if ($user->id === Auth::id()) {
            $this->addError('delete', __('Anda tidak dapat menghapus akun sendiri.'));

            return;
        }

        $user->delete();

        if ($this->editingUserId === $user->id) {
            $this->resetForm();
        }

        unset($this->users);

        Flux::toast(variant: 'success', text: __('Pengguna berhasil dihapus.'));
    }

    /**
     * Get the filtered list of users.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function users(): Collection
    {
        $search = trim($this->search);

        return User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->get();
    }
}; ?>

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <div class="arcade-panel p-5">
        <flux:heading size="xl" class="arcade-pixel text-sm leading-relaxed">{{ __('KELOLA PENGGUNA') }}</flux:heading>
        <flux:text class="mt-1">
            {{ __('Registrasi publik ditutup. Tambahkan, ubah, dan hapus akun admin maupun siswa di sini.') }}
        </flux:text>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="arcade-panel p-6">
            <flux:heading size="lg">
                {{ $editingUserId ? __('Edit Pengguna') : __('Tambah Pengguna') }}
            </flux:heading>

            <form wire:submit="save" class="mt-4 space-y-4">
                <flux:input wire:model="name" :label="__('Nama Lengkap')" type="text" required />

                <flux:input wire:model="nis" :label="__('NIS')" type="text" required :placeholder="__('Contoh: 2026001')" />

                <flux:input
                    wire:model="email"
                    :label="__('Email (opsional, untuk reset password)')"
                    type="email"
                    :placeholder="__('siswa@sekolah.sch.id')"
                />

                <flux:select wire:model="role" :label="__('Role')" required>
                    @foreach (\App\Enums\UserRole::cases() as $roleOption)
                        <flux:select.option :value="$roleOption->value">
                            {{ $roleOption->label() }}
                        </flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input
                    wire:model="password"
                    :label="$editingUserId ? __('Password Baru (opsional)') : __('Password')"
                    type="password"
                    :required="! $editingUserId"
                />

                <flux:input
                    wire:model="password_confirmation"
                    :label="__('Konfirmasi Password')"
                    type="password"
                    :required="! $editingUserId"
                />

                <div class="flex items-center gap-2 pt-2">
                    <flux:button type="submit" variant="primary">
                        {{ $editingUserId ? __('Simpan Perubahan') : __('Tambah Pengguna') }}
                    </flux:button>

                    @if ($editingUserId)
                        <flux:button type="button" variant="ghost" wire:click="resetForm">
                            {{ __('Batal') }}
                        </flux:button>
                    @endif
                </div>
            </form>
        </div>

        <div class="arcade-table p-6 lg:col-span-2">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <flux:heading size="lg">{{ __('Daftar Pengguna') }}</flux:heading>

                <div class="w-full sm:w-64">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        :placeholder="__('Cari nama, NIS, atau email...')"
                        icon="magnifying-glass"
                    />
                </div>
            </div>

            @error('delete')
                <flux:callout variant="danger" class="mt-4" :heading="$message" />
            @enderror

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                        <tr>
                            <th class="py-2 pe-4 font-medium">{{ __('NIS') }}</th>
                            <th class="py-2 pe-4 font-medium">{{ __('Nama') }}</th>
                            <th class="py-2 pe-4 font-medium">{{ __('Email') }}</th>
                            <th class="py-2 pe-4 font-medium">{{ __('Role') }}</th>
                            <th class="py-2 text-right font-medium">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @forelse ($this->users as $user)
                            <tr wire:key="user-{{ $user->id }}">
                                <td class="py-3 pe-4 font-mono text-xs text-zinc-700 dark:text-zinc-300">
                                    {{ $user->nis }}
                                </td>
                                <td class="py-3 pe-4 font-medium text-zinc-900 dark:text-zinc-100">
                                    {{ $user->name }}
                                </td>
                                <td class="py-3 pe-4 text-zinc-600 dark:text-zinc-400">
                                    {{ $user->email ?? '—' }}
                                </td>
                                <td class="py-3 pe-4">
                                    <flux:badge :color="$user->isAdmin() ? 'amber' : 'zinc'">
                                        {{ $user->role->label() }}
                                    </flux:badge>
                                </td>
                                <td class="py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <flux:button size="sm" variant="ghost" wire:click="edit({{ $user->id }})">
                                            {{ __('Edit') }}
                                        </flux:button>

                                        @if ($user->id !== auth()->id())
                                            <flux:button
                                                size="sm"
                                                variant="danger"
                                                wire:click="delete({{ $user->id }})"
                                                wire:confirm="{{ __('Hapus pengguna ini?') }}"
                                            >
                                                {{ __('Hapus') }}
                                            </flux:button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-zinc-500 dark:text-zinc-400">
                                    {{ __('Belum ada pengguna yang cocok.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
