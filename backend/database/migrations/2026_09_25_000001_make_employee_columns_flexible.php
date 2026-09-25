<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Change enum columns to flexible varchars to support all employee categories without truncation
        DB::statement("ALTER TABLE `employees` MODIFY `employee_type` VARCHAR(100) NOT NULL DEFAULT 'para_military_officer'");
        DB::statement("ALTER TABLE `employees` MODIFY `education_level` VARCHAR(100) NULL");
        DB::statement("ALTER TABLE `employees` MODIFY `status` VARCHAR(50) NOT NULL DEFAULT 'active'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `employees` MODIFY `employee_type` ENUM('para_military_officer','civil_employee','district_para_military') NOT NULL DEFAULT 'para_military_officer'");
        DB::statement("ALTER TABLE `employees` MODIFY `education_level` ENUM('below_12','complete_12','certificate','diploma','degree','masters','phd') NULL");
        DB::statement("ALTER TABLE `employees` MODIFY `status` ENUM('active','suspended','on_leave','retired','terminated') NOT NULL DEFAULT 'active'");
    }
};
