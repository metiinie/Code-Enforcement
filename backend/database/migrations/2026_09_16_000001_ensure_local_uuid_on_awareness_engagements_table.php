<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('awareness_engagements', function (Blueprint $table) {
            if (!Schema::hasColumn('awareness_engagements', 'local_uuid')) {
                $table->uuid('local_uuid')->nullable()->unique()->after('engagement_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('awareness_engagements', function (Blueprint $table) {
            if (Schema::hasColumn('awareness_engagements', 'local_uuid')) {
                $table->dropColumn('local_uuid');
            }
        });
    }
};
