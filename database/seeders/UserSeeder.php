<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the administrator and cashier test accounts.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@siven.com'],
            [
                'name' => 'Administrator SIVEN',
                'password' => 'password',
                'role' => UserRole::Admin,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'kasir@siven.com'],
            [
                'name' => 'Kasir SIVEN',
                'password' => 'password',
                'role' => UserRole::Kasir,
            ],
        );
    }
}
