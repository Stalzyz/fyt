<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('trainee_details')) {
            Schema::table('trainee_details', function (Blueprint $table) {
                if (! Schema::hasColumn('trainee_details', 'biometric_override')) {
                    $table->string('biometric_override', 24)->default('auto'); // auto | force_allow | force_block
                }
            });
        }

        if (Schema::hasTable('trainer_details')) {
            Schema::table('trainer_details', function (Blueprint $table) {
                if (! Schema::hasColumn('trainer_details', 'biometric_pin')) {
                    $table->string('biometric_pin', 40)->nullable()->index();
                }
            });
        }

        if (Schema::hasTable('biometric_devices')) {
            Schema::table('biometric_devices', function (Blueprint $table) {
                if (! Schema::hasColumn('biometric_devices', 'notify_on_expired_scan')) {
                    $table->boolean('notify_on_expired_scan')->default(true);
                }
                if (! Schema::hasColumn('biometric_devices', 'sync_staff_enabled')) {
                    $table->boolean('sync_staff_enabled')->default(true);
                }
                if (! Schema::hasColumn('biometric_devices', 'staff_group')) {
                    $table->unsignedTinyInteger('staff_group')->default(1);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('biometric_devices')) {
            Schema::table('biometric_devices', function (Blueprint $table) {
                foreach (['notify_on_expired_scan', 'sync_staff_enabled', 'staff_group'] as $col) {
                    if (Schema::hasColumn('biometric_devices', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('trainer_details')) {
            Schema::table('trainer_details', function (Blueprint $table) {
                if (Schema::hasColumn('trainer_details', 'biometric_pin')) {
                    $table->dropColumn('biometric_pin');
                }
            });
        }

        if (Schema::hasTable('trainee_details')) {
            Schema::table('trainee_details', function (Blueprint $table) {
                if (Schema::hasColumn('trainee_details', 'biometric_override')) {
                    $table->dropColumn('biometric_override');
                }
            });
        }
    }
};
