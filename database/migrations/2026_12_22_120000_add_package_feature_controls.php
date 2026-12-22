<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('subscriptions')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $booleans = [
                    'enabled_multi_gym',
                    'enabled_mobile_app',
                    'enabled_biometric',
                    'enabled_qr_checkin',
                    'enabled_whatsapp',
                    'enabled_crm_leads',
                    'enabled_push_notifications',
                    'enabled_member_portal',
                    'enabled_training_studio',
                    'enabled_classes',
                    'enabled_facility_retail',
                    'enabled_expenses',
                    'enabled_custom_roles',
                    'enabled_data_export',
                    'enabled_online_payments',
                    'is_public',
                ];

                foreach ($booleans as $col) {
                    if (! Schema::hasColumn('subscriptions', $col)) {
                        $table->boolean($col)->default(true);
                    }
                }

                if (! Schema::hasColumn('subscriptions', 'biometric_device_limit')) {
                    $table->integer('biometric_device_limit')->default(0); // 0 = Unlimited
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'feature_overrides')) {
                    $table->json('feature_overrides')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'feature_overrides')) {
                    $table->dropColumn('feature_overrides');
                }
            });
        }

        if (Schema::hasTable('subscriptions')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $cols = [
                    'enabled_multi_gym',
                    'enabled_mobile_app',
                    'enabled_biometric',
                    'enabled_qr_checkin',
                    'enabled_whatsapp',
                    'enabled_crm_leads',
                    'enabled_push_notifications',
                    'enabled_member_portal',
                    'enabled_training_studio',
                    'enabled_classes',
                    'enabled_facility_retail',
                    'enabled_expenses',
                    'enabled_custom_roles',
                    'enabled_data_export',
                    'enabled_online_payments',
                    'biometric_device_limit',
                    'is_public',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('subscriptions', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
