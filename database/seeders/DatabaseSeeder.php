<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $this->call(AdminUserSeeder::class);

        $siswa = User::query()->firstOrNew(['nis' => '2026001']);
        $siswa->forceFill([
            'name' => 'Siswa Contoh',
            'email' => 'siswa@example.com',
            'email_verified_at' => now(),
            'password' => 'password',
            'role' => UserRole::Siswa,
        ])->save();
    }
}
