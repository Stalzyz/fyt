<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gym_review_settings')) {
            // Make parent_id nullable so standalone free Review Studio pages (parent_id = NULL) coexist with tenant pages
            try {
                DB::statement('ALTER TABLE gym_review_settings MODIFY parent_id BIGINT UNSIGNED NULL');
            } catch (\Throwable $e) {
                // Ignore on non-MySQL drivers
            }

            Schema::table('gym_review_settings', function (Blueprint $table) {
                if (! Schema::hasColumn('gym_review_settings', 'gym_name')) {
                    $table->string('gym_name', 160)->nullable()->after('slug');
                }
                if (! Schema::hasColumn('gym_review_settings', 'owner_email')) {
                    $table->string('owner_email', 160)->nullable()->after('gym_name');
                }
                if (! Schema::hasColumn('gym_review_settings', 'owner_phone')) {
                    $table->string('owner_phone', 40)->nullable()->after('owner_email');
                }
                if (! Schema::hasColumn('gym_review_settings', 'default_language')) {
                    $table->string('default_language', 8)->default('en')->after('allow_ai_drafts');
                }
                if (! Schema::hasColumn('gym_review_settings', 'page_visits')) {
                    $table->unsignedBigInteger('page_visits')->default(0)->after('default_language');
                }
                if (! Schema::hasColumn('gym_review_settings', 'drafts_generated')) {
                    $table->unsignedBigInteger('drafts_generated')->default(0)->after('page_visits');
                }
                if (! Schema::hasColumn('gym_review_settings', 'is_public_tool')) {
                    $table->boolean('is_public_tool')->default(false)->after('drafts_generated');
                }
            });
        }

        if (Schema::hasTable('gym_reviews')) {
            try {
                DB::statement('ALTER TABLE gym_reviews MODIFY parent_id BIGINT UNSIGNED NULL');
            } catch (\Throwable $e) {
                // Ignore on non-MySQL drivers
            }

            Schema::table('gym_reviews', function (Blueprint $table) {
                if (! Schema::hasColumn('gym_reviews', 'review_setting_id')) {
                    $table->unsignedBigInteger('review_setting_id')->nullable()->index()->after('parent_id');
                }
                if (! Schema::hasColumn('gym_reviews', 'language')) {
                    $table->string('language', 8)->default('en')->after('ai_generated');
                }
                if (! Schema::hasColumn('gym_reviews', 'tone')) {
                    $table->string('tone', 24)->default('natural')->after('language');
                }
                if (! Schema::hasColumn('gym_reviews', 'notify_manager')) {
                    $table->boolean('notify_manager')->default(false)->after('routing');
                }
            });
        }
    }

    public function down(): void
    {
        // Non-destructive rollback
    }
};
