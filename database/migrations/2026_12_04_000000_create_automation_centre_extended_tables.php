<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('outlets', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('organization_id');
            $t->string('name');
            $t->string('city')->nullable();
            $t->string('country')->nullable();
            $t->string('timezone')->default('UTC');
            $t->timestamps();
            $t->index('organization_id');
            $t->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('automation_tasks', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('organization_id');
            $t->uuid('automation_execution_id')->nullable();
            $t->string('kind')->default('internal_task');
            $t->string('status')->default('pending');
            $t->json('payload')->nullable();
            $t->timestamps();
            $t->index(['organization_id','status']);
            $t->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $t->foreign('automation_execution_id')->references('id')->on('automation_executions')->nullOnDelete();
        });

        Schema::create('automation_tags', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('organization_id');
            $t->string('name');
            $t->string('channel')->default('both');
            $t->string('category')->default('operational');
            $t->timestamps();
            $t->unique(['organization_id','name','channel']);
            $t->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('automation_tag_maps', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('organization_id');
            $t->uuid('automation_tag_id');
            $t->string('taggable_type');
            $t->string('taggable_id');
            $t->timestamps();
            $t->unique(['automation_tag_id','taggable_type','taggable_id'],'automation_tag_map_unique');
            $t->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $t->foreign('automation_tag_id')->references('id')->on('automation_tags')->cascadeOnDelete();
        });

        Schema::create('automation_custom_fields', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('organization_id');
            $t->string('field_key');
            $t->string('label');
            $t->string('data_type')->default('string');
            $t->string('applies_to')->default('member');
            $t->timestamps();
            $t->unique(['organization_id','field_key','applies_to'],'automation_custom_field_unique');
            $t->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('automation_custom_values', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('organization_id');
            $t->uuid('automation_custom_field_id');
            $t->string('owner_type');
            $t->string('owner_id');
            $t->json('value')->nullable();
            $t->timestamps();
            $t->unique(['automation_custom_field_id','owner_type','owner_id'],'automation_custom_value_unique');
            $t->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
            $t->foreign('automation_custom_field_id','acv_field_fk')->references('id')->on('automation_custom_fields')->cascadeOnDelete();
        });

        Schema::create('communication_suppressions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('organization_id');
            $t->string('channel');
            $t->string('recipient');
            $t->string('category')->default('all');
            $t->string('reason');
            $t->timestamps();
            $t->unique(['organization_id','channel','recipient','category'],'comm_suppression_unique');
            $t->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('tenant_keys', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('organization_id');
            $t->string('provider');
            $t->string('key_type');
            $t->string('key_id')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
            $t->index(['organization_id','provider','key_type']);
            $t->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('tenant_provisioning', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('organization_id');
            $t->json('feature_flags')->nullable();
            $t->json('notification_preferences')->nullable();
            $t->json('crm_settings')->nullable();
            $t->json('default_timezone_locale')->nullable();
            $t->json('queue_prefix_rate_limit')->nullable();
            $t->json('webhook_secrets_refs')->nullable();
            $t->timestamps();
            $t->unique('organization_id');
            $t->foreign('organization_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['tenant_provisioning','tenant_keys','communication_suppressions','automation_custom_values','automation_custom_fields','automation_tag_maps','automation_tags','automation_tasks','outlets'] as $t) Schema::dropIfExists($t);
    }
};
