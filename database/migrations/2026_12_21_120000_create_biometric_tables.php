<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('biometric_devices')) {
            Schema::create('biometric_devices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->index();
                $table->string('outlet_id', 64)->nullable()->index();
                $table->string('name', 120);
                $table->string('model', 80)->default('eSSL F22 / ADMS');
                $table->string('serial_number', 120)->unique();
                $table->unsignedSmallInteger('grace_days')->default(0);
                $table->string('block_mode', 32)->default('disable_group'); // disable_group | delete_user
                $table->unsignedTinyInteger('active_group')->default(1);
                $table->unsignedTinyInteger('blocked_group')->default(0);
                $table->boolean('auto_sync_enabled')->default(true);
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_seen_at')->nullable();
                $table->string('last_ip', 64)->nullable();
                $table->string('firmware_version', 120)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('biometric_commands')) {
            Schema::create('biometric_commands', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->index();
                $table->unsignedBigInteger('device_id')->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('command_type', 40)->index(); // sync_user | enable_user | block_user | delete_user | unlock_door | reboot
                $table->text('command_payload');
                $table->string('status', 24)->default('pending')->index(); // pending | sent | completed | failed
                $table->integer('return_code')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('biometric_logs')) {
            Schema::create('biometric_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->index();
                $table->unsignedBigInteger('device_id')->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('biometric_pin', 40)->index();
                $table->timestamp('punched_at')->index();
                $table->string('verify_mode', 32)->default('fingerprint');
                $table->string('access_status', 32)->default('granted'); // granted | expired_warning | unmatched_pin
                $table->text('raw_line')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('trainee_details')) {
            Schema::table('trainee_details', function (Blueprint $table) {
                if (! Schema::hasColumn('trainee_details', 'biometric_pin')) {
                    $table->string('biometric_pin', 40)->nullable()->index();
                }
                if (! Schema::hasColumn('trainee_details', 'biometric_access_status')) {
                    $table->string('biometric_access_status', 24)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('trainee_details')) {
            Schema::table('trainee_details', function (Blueprint $table) {
                if (Schema::hasColumn('trainee_details', 'biometric_pin')) {
                    $table->dropColumn('biometric_pin');
                }
                if (Schema::hasColumn('trainee_details', 'biometric_access_status')) {
                    $table->dropColumn('biometric_access_status');
                }
            });
        }

        Schema::dropIfExists('biometric_logs');
        Schema::dropIfExists('biometric_commands');
        Schema::dropIfExists('biometric_devices');
    }
};
