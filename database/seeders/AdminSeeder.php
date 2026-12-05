<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_SEED_EMAIL', 'admin@freshmart.local');
        $password = env('ADMIN_SEED_PASSWORD');

        if (empty($password)) {
            $this->command?->warn('Skipping AdminSeeder: set ADMIN_SEED_PASSWORD in .env or complete the /admin/setup screen.');
            return;
        }

        Admin::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_SEED_NAME', 'Super Admin'),
                'password' => Hash::make($password),
                'role' => Admin::ROLE_SUPER_ADMIN,
                'is_active' => true,
            ]
        );
    }
}
