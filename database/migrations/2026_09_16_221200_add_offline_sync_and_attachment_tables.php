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
        // 1. Ensure volunteer_tips has local_uuid, local_updated_at, and server_version
        Schema::table('volunteer_tips', function (Blueprint $table) {
            if (!Schema::hasColumn('volunteer_tips', 'local_uuid')) {
                $table->uuid('local_uuid')->nullable()->unique()->after('tip_code');
            }
            if (!Schema::hasColumn('volunteer_tips', 'local_updated_at')) {
                $table->timestamp('local_updated_at')->nullable()->after('local_uuid');
            }
            if (!Schema::hasColumn('volunteer_tips', 'server_version')) {
                $table->unsignedInteger('server_version')->default(1)->after('local_updated_at');
            }
        });

        // 2. Ensure awareness_engagements has local_updated_at and server_version
        Schema::table('awareness_engagements', function (Blueprint $table) {
            if (!Schema::hasColumn('awareness_engagements', 'local_updated_at')) {
                $table->timestamp('local_updated_at')->nullable()->after('local_uuid');
            }
            if (!Schema::hasColumn('awareness_engagements', 'server_version')) {
                $table->unsignedInteger('server_version')->default(1)->after('local_updated_at');
            }
        });

        // 3. Create field_attachments table
        if (!Schema::hasTable('field_attachments')) {
            Schema::create('field_attachments', function (Blueprint $table) {
                $table->id();
                $table->uuid('local_uuid')->unique();
                $table->string('entity_type'); // 'awareness_engagement' | 'volunteer_tip'
                $table->uuid('entity_uuid');   // local_uuid of parent entity
                $table->string('file_path');
                $table->string('file_name');
                $table->string('mime_type');
                $table->unsignedBigInteger('file_size');
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('caption')->nullable();
                $table->timestamps();

                $table->index(['entity_type', 'entity_uuid']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('field_attachments');

        Schema::table('awareness_engagements', function (Blueprint $table) {
            if (Schema::hasColumn('awareness_engagements', 'server_version')) {
                $table->dropColumn('server_version');
            }
            if (Schema::hasColumn('awareness_engagements', 'local_updated_at')) {
                $table->dropColumn('local_updated_at');
            }
        });

        Schema::table('volunteer_tips', function (Blueprint $table) {
            if (Schema::hasColumn('volunteer_tips', 'server_version')) {
                $table->dropColumn('server_version');
            }
            if (Schema::hasColumn('volunteer_tips', 'local_updated_at')) {
                $table->dropColumn('local_updated_at');
            }
            if (Schema::hasColumn('volunteer_tips', 'local_uuid')) {
                $table->dropColumn('local_uuid');
            }
        });
    }
};
