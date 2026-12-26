<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::query()->firstOrNew(['nis' => 'admin']);

        if (! $admin->exists) {
            $admin->forceFill([
                'name' => 'Administrator',
                'email' => null,
                'email_verified_at' => now(),
                'password' => Hash::make('12345678'),
                'role' => UserRole::Admin,
            ])->save();
        }
    }
}
