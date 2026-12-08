<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    /**
     * Seed the default super admin account.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Super Admin',
                'email' => 'admin@iposweb.local',
                'password' => 'admin123',
                'is_active' => true,
                'is_super_admin' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
