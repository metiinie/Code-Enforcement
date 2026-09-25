<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `employees` MODIFY `national_id` VARCHAR(255) NULL");
        DB::statement("ALTER TABLE `employees` MODIFY `salary` DECIMAL(10,2) NULL DEFAULT 0.00");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `employees` MODIFY `national_id` VARCHAR(255) NOT NULL");
        DB::statement("ALTER TABLE `employees` MODIFY `salary` DECIMAL(10,2) NOT NULL");
    }
};
