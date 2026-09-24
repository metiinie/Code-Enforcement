<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('violators', function (Blueprint $table) {
            $table->index('full_name_am');
            $table->index('full_name_en');
            $table->index('id_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('violators', function (Blueprint $table) {
            $table->dropIndex(['full_name_am']);
            $table->dropIndex(['full_name_en']);
            $table->dropIndex(['id_number']);
        });
    }
};
