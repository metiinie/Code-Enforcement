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
        Schema::table('complaints', function (Blueprint $table) {
            if (! Schema::hasColumn('complaints', 'sub_city_id')) {
                $table->foreignId('sub_city_id')
                    ->nullable()
                    ->after('address')
                    ->constrained('sub_cities')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('complaints', 'woreda_id')) {
                $table->foreignId('woreda_id')
                    ->nullable()
                    ->after('sub_city_id')
                    ->constrained('woredas')
                    ->nullOnDelete();
            }
        });

        // Add composite performance indexes if not already present
        Schema::table('complaints', function (Blueprint $table) {
            $existingIndexes = collect(Schema::getIndexes('complaints'))->pluck('name')->all();

            if (! in_array('idx_complaints_sub_city_status', $existingIndexes, true)) {
                $table->index(['sub_city_id', 'status'], 'idx_complaints_sub_city_status');
            }

            if (! in_array('idx_complaints_woreda_status', $existingIndexes, true)) {
                $table->index(['woreda_id', 'status'], 'idx_complaints_woreda_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $existingIndexes = collect(Schema::getIndexes('complaints'))->pluck('name')->all();

            if (in_array('idx_complaints_woreda_status', $existingIndexes, true)) {
                $table->dropIndex('idx_complaints_woreda_status');
            }

            if (in_array('idx_complaints_sub_city_status', $existingIndexes, true)) {
                $table->dropIndex('idx_complaints_sub_city_status');
            }

            if (Schema::hasColumn('complaints', 'woreda_id')) {
                $table->dropConstrainedForeignId('woreda_id');
            }

            if (Schema::hasColumn('complaints', 'sub_city_id')) {
                $table->dropConstrainedForeignId('sub_city_id');
            }
        });
    }
};
