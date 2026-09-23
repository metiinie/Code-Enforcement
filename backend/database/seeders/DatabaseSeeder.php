<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Addis Ababa sub-cities and woredas first so jurisdictions exist.
        $this->call(AddisAbabaLocationSeeder::class);

        // 2. Make sure the 8 core roles, permissions & aligned demo users exist.
        $this->call(RolesAndPermissionsSeeder::class);
        $this->call(ModuleOneRolesSeeder::class);
        $this->call(StrictSeparationOfDutySeeder::class);

        // 3. Seed municipal site settings.
        $this->call(SiteSettingSeeder::class);

        // 4. Seed shift types (Morning, Afternoon, Night).
        $this->call(ShiftsSeeder::class);

        // 5. Seed penalty schedules, violation types, and demo scenarios.
        $this->call(PenaltyModuleSeeder::class);
    }
}