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
        Schema::table('volunteer_tips', function (Blueprint $table) {
            if (!Schema::hasColumn('volunteer_tips', 'urgency_level')) {
                $table->string('urgency_level', 20)->default('medium')->after('reported_date');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('volunteer_tips', function (Blueprint $table) {
            if (Schema::hasColumn('volunteer_tips', 'urgency_level')) {
                $table->dropColumn('urgency_level');
            }
        });
    }
};
