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
        // 1. Optimize Complaints Table for Field Officer Queries & Call Center Dispatch
        Schema::table('complaints', function (Blueprint $table) {
            // Accelerates field officer assigned complaints query:
            // where('assigned_to', $user->id)->whereIn('status', [...])->latest('assigned_at')
            if (Schema::hasColumn('complaints', 'assigned_to') && Schema::hasColumn('complaints', 'assigned_at')) {
                $table->index(['assigned_to', 'status', 'assigned_at'], 'idx_complaints_assigned_status');
            }

            // Accelerates municipal dashboard & call center dispatch queries by sub-city
            if (Schema::hasColumn('complaints', 'sub_city_id')) {
                $table->index(['sub_city_id', 'status'], 'idx_complaints_sub_city_status');
            }

            // Accelerates alerts and high-priority triage
            $table->index(['status', 'priority', 'created_at'], 'idx_complaints_status_priority');
        });

        // 2. Optimize Volunteer Tips Table for Mobile Urgency Alerts
        Schema::table('volunteer_tips', function (Blueprint $table) {
            // Accelerates alerts() query: whereIn('urgency_level', ['high', 'immediate'])->where('woreda_id', ...)
            $table->index(['woreda_id', 'urgency_level'], 'idx_tips_woreda_urgency');
            $table->index(['sub_city_id', 'urgency_level'], 'idx_tips_sub_city_urgency');
            $table->index(['urgency_level', 'created_at'], 'idx_tips_urgency_created');
        });

        // 3. Optimize Confiscated Assets Table for Chain-of-Custody Inquiries
        Schema::table('confiscated_assets', function (Blueprint $table) {
            // Accelerates officer seizure queries and daily reconciliation
            $table->index(['seized_by', 'seized_date'], 'idx_assets_seized_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('confiscated_assets', function (Blueprint $table) {
            $table->dropIndex('idx_assets_seized_by');
        });

        Schema::table('volunteer_tips', function (Blueprint $table) {
            $table->dropIndex('idx_tips_woreda_urgency');
            $table->dropIndex('idx_tips_sub_city_urgency');
            $table->dropIndex('idx_tips_urgency_created');
        });

        Schema::table('complaints', function (Blueprint $table) {
            $table->dropIndex('idx_complaints_assigned_status');
            if (Schema::hasColumn('complaints', 'sub_city_id')) {
                $table->dropIndex('idx_complaints_sub_city_status');
            }
            $table->dropIndex('idx_complaints_status_priority');
        });
    }
};
