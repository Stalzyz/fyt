<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('subscriptions')) {
            return;
        }

        Schema::table('subscriptions', function (Blueprint $table) {
            if (! Schema::hasColumn('subscriptions', 'trial_days')) {
                $table->integer('trial_days')->default(0)->after('interval');
            }
            if (! Schema::hasColumn('subscriptions', 'outlet_limit')) {
                $table->integer('outlet_limit')->default(0)->after('trainee_limit');
            }
            if (! Schema::hasColumn('subscriptions', 'enabled_whitelabel')) {
                $table->tinyInteger('enabled_whitelabel')->default(1)->after('enabled_logged_history');
            }
            if (! Schema::hasColumn('subscriptions', 'enabled_automation')) {
                $table->tinyInteger('enabled_automation')->default(1)->after('enabled_whitelabel');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('subscriptions')) {
            return;
        }

        Schema::table('subscriptions', function (Blueprint $table) {
            foreach (['trial_days', 'outlet_limit', 'enabled_whitelabel', 'enabled_automation'] as $col) {
                if (Schema::hasColumn('subscriptions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
