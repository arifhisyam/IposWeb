<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SuperAdminSeeder::class,
            RolePermissionSeeder::class,
            AccountSeeder::class,
            CompanySettingSeeder::class,
            NumberFormatSeeder::class,
            PeriodSeeder::class,
            MasterDataSeeder::class,
        ]);
    }
}
