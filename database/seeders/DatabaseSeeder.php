<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            AdminUserSeeder::class,
            GuestCategorySeeder::class,
            NationalitySeeder::class,
            BcsIctFest2026Seeder::class,
            EventSeeder::class,
            RegistrationSeeder::class,
            NotificationSeeder::class,
            SystemConfigSeeder::class,
        ]);
    }
}
