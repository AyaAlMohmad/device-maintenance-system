<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with the demo institute.
     *
     * Every seeded account uses the password "password".
     */
    public function run(): void
    {
        $this->call([
            FaultTypeSeeder::class,
            SettingSeeder::class,
            DepartmentSeeder::class,
            UserSeeder::class,
            LabSeeder::class,
            ActivitySeeder::class,
        ]);
    }
}
