<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mcp_api_tokens')) {
            Schema::table('mcp_api_tokens', function (Blueprint $table) {
                if (! Schema::hasColumn('mcp_api_tokens', 'scope')) {
                    $table->string('scope', 24)->default('tenant')->index()->after('name');
                }
            });
        }

        if (! Schema::hasTable('mcp_audit_logs')) {
            Schema::create('mcp_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('mcp_api_token_id')->nullable()->index();
                $table->unsignedBigInteger('actor_user_id')->nullable()->index();
                $table->string('scope', 24)->default('tenant');
                $table->string('tool_name', 80)->index();
                $table->unsignedBigInteger('target_gym_id')->nullable()->index();
                $table->json('arguments')->nullable();
                $table->json('before_state')->nullable();
                $table->json('after_state')->nullable();
                $table->string('status', 24)->default('ok');
                $table->text('error_message')->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'deleted_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('deleted_at')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        // Non-destructive rollback
    }
};
