<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('outlets')) {
            Schema::table('outlets', function (Blueprint $table) {
                if (! Schema::hasColumn('outlets', 'address')) {
                    $table->string('address')->nullable()->after('name');
                }
                if (! Schema::hasColumn('outlets', 'phone')) {
                    $table->string('phone', 50)->nullable()->after('address');
                }
                if (! Schema::hasColumn('outlets', 'operating_hours')) {
                    $table->string('operating_hours')->nullable()->after('timezone');
                }
                if (! Schema::hasColumn('outlets', 'manager_id')) {
                    $table->unsignedBigInteger('manager_id')->nullable()->after('operating_hours');
                }
                if (! Schema::hasColumn('outlets', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('manager_id');
                }
            });
        }

        if (Schema::hasTable('trainee_details')) {
            Schema::table('trainee_details', function (Blueprint $table) {
                if (! Schema::hasColumn('trainee_details', 'outlet_id')) {
                    $table->uuid('outlet_id')->nullable()->index();
                }
                if (! Schema::hasColumn('trainee_details', 'emergency_contact')) {
                    $table->string('emergency_contact')->nullable();
                }
            });
        }

        if (Schema::hasTable('trainer_details')) {
            Schema::table('trainer_details', function (Blueprint $table) {
                if (! Schema::hasColumn('trainer_details', 'outlet_id')) {
                    $table->uuid('outlet_id')->nullable()->index();
                }
                if (! Schema::hasColumn('trainer_details', 'availability')) {
                    $table->string('availability')->nullable();
                }
            });
        }

        if (Schema::hasTable('classes')) {
            Schema::table('classes', function (Blueprint $table) {
                if (! Schema::hasColumn('classes', 'outlet_id')) {
                    $table->uuid('outlet_id')->nullable()->index();
                }
                if (! Schema::hasColumn('classes', 'category_id')) {
                    $table->unsignedBigInteger('category_id')->nullable()->index();
                }
                if (! Schema::hasColumn('classes', 'capacity')) {
                    $table->unsignedInteger('capacity')->nullable();
                }
                if (! Schema::hasColumn('classes', 'status')) {
                    $table->string('status', 30)->default('active');
                }
            });
        }

        if (Schema::hasTable('contacts')) {
            Schema::table('contacts', function (Blueprint $table) {
                if (! Schema::hasColumn('contacts', 'status')) {
                    $table->string('status', 40)->default('new')->index();
                }
                if (! Schema::hasColumn('contacts', 'source')) {
                    $table->string('source', 80)->nullable();
                }
                if (! Schema::hasColumn('contacts', 'follow_up_date')) {
                    $table->date('follow_up_date')->nullable();
                }
                if (! Schema::hasColumn('contacts', 'trial_date')) {
                    $table->date('trial_date')->nullable();
                }
                if (! Schema::hasColumn('contacts', 'converted_user_id')) {
                    $table->unsignedBigInteger('converted_user_id')->nullable()->index();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('contacts')) {
            Schema::table('contacts', function (Blueprint $table) {
                $cols = array_filter(['status', 'source', 'follow_up_date', 'trial_date', 'converted_user_id'], fn ($c) => Schema::hasColumn('contacts', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
        if (Schema::hasTable('classes')) {
            Schema::table('classes', function (Blueprint $table) {
                $cols = array_filter(['outlet_id', 'category_id', 'capacity', 'status'], fn ($c) => Schema::hasColumn('classes', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
        if (Schema::hasTable('trainer_details')) {
            Schema::table('trainer_details', function (Blueprint $table) {
                $cols = array_filter(['outlet_id', 'availability'], fn ($c) => Schema::hasColumn('trainer_details', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
        if (Schema::hasTable('trainee_details')) {
            Schema::table('trainee_details', function (Blueprint $table) {
                $cols = array_filter(['outlet_id', 'emergency_contact'], fn ($c) => Schema::hasColumn('trainee_details', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
        if (Schema::hasTable('outlets')) {
            Schema::table('outlets', function (Blueprint $table) {
                $cols = array_filter(['address', 'phone', 'operating_hours', 'manager_id', 'is_active'], fn ($c) => Schema::hasColumn('outlets', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
