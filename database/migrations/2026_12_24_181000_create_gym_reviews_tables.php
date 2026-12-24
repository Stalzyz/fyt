<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gym_review_settings')) {
            Schema::create('gym_review_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->unique();
                $table->string('slug', 120)->unique();
                $table->boolean('is_enabled')->default(true);
                $table->string('google_place_id', 160)->nullable();
                $table->string('google_review_url', 500)->nullable();
                $table->string('headline', 200)->default('How was your workout with us?');
                $table->string('subheadline', 300)->nullable();
                $table->json('questions')->nullable();
                $table->boolean('allow_photo_upload')->default(true);
                $table->boolean('allow_ai_drafts')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('gym_reviews')) {
            Schema::create('gym_reviews', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->index();
                $table->string('reviewer_name', 120)->nullable();
                $table->string('reviewer_phone', 40)->nullable();
                $table->string('reviewer_email', 160)->nullable();
                $table->unsignedTinyInteger('rating');
                $table->json('answers')->nullable();
                $table->text('review_text');
                $table->boolean('ai_generated')->default(false);
                $table->string('photo_path', 300)->nullable();
                $table->string('routing', 32)->default('private_feedback')->index();
                $table->string('status', 24)->default('new')->index();
                $table->text('owner_notes')->nullable();
                $table->timestamp('copied_to_google_at')->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gym_reviews');
        Schema::dropIfExists('gym_review_settings');
    }
};
