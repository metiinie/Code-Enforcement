<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('escalations', function (Blueprint $table) {
            // Make complaint_id nullable so non-complaint escalations (e.g. violations) can be stored
            $table->unsignedBigInteger('complaint_id')->nullable()->change();

            if (! Schema::hasColumn('escalations', 'escalatable_type')) {
                $table->string('escalatable_type')->nullable()->after('complaint_id');
            }

            if (! Schema::hasColumn('escalations', 'escalatable_id')) {
                $table->unsignedBigInteger('escalatable_id')->nullable()->after('escalatable_type');
            }

            if (! Schema::hasColumn('escalations', 'escalation_type')) {
                $table->string('escalation_type', 40)->default('administrative_review')->after('escalatable_id');
            }

            if (! Schema::hasColumn('escalations', 'court_case_number')) {
                $table->string('court_case_number', 100)->nullable()->after('escalation_type');
            }

            if (! Schema::hasColumn('escalations', 'hearing_date')) {
                $table->date('hearing_date')->nullable()->after('court_case_number');
            }

            $table->index(['escalatable_type', 'escalatable_id'], 'idx_escalations_escalatable');
            $table->index(['escalation_type'], 'idx_escalations_type');
        });

        // Backfill existing rows with Complaint polymorphic relationship
        DB::table('escalations')
            ->whereNotNull('complaint_id')
            ->whereNull('escalatable_id')
            ->update([
                'escalatable_type' => 'App\\Models\\Complaint',
                'escalatable_id'   => DB::raw('complaint_id'),
                'escalation_type'   => 'administrative_review',
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('escalations', function (Blueprint $table) {
            $table->dropIndex('idx_escalations_type');
            $table->dropIndex('idx_escalations_escalatable');

            $table->dropColumn([
                'hearing_date',
                'court_case_number',
                'escalation_type',
                'escalatable_id',
                'escalatable_type',
            ]);

            $table->unsignedBigInteger('complaint_id')->nullable(false)->change();
        });
    }
};
