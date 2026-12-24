<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gym_review_settings')) {
            Schema::table('gym_review_settings', function (Blueprint $table) {
                if (! Schema::hasColumn('gym_review_settings', 'gym_location')) {
                    $table->string('gym_location', 160)->nullable()->after('gym_name');
                }
                if (! Schema::hasColumn('gym_review_settings', 'seo_keywords')) {
                    $table->string('seo_keywords', 300)->nullable()->after('gym_location');
                }
            });
        }
    }

    public function down(): void
    {
        // Non-destructive rollback
    }
};
