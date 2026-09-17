<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('confiscated_assets', function (Blueprint $table) {
            if (!Schema::hasColumn('confiscated_assets', 'local_uuid')) {
                $table->uuid('local_uuid')->nullable()->unique()->after('seizure_receipt_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('confiscated_assets', function (Blueprint $table) {
            if (Schema::hasColumn('confiscated_assets', 'local_uuid')) {
                $table->dropColumn('local_uuid');
            }
        });
    }
};
