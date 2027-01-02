<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('subscription_plans')) {
            Schema::create('subscription_plans', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->unsignedInteger('max_users');
                $table->decimal('monthly_price', 12, 2);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            $now = now();
            DB::table('subscription_plans')->insert([
                ['name' => 'Plan 100 Usuarios', 'max_users' => 100, 'monthly_price' => 223000, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Plan 125 Usuarios', 'max_users' => 125, 'monthly_price' => 270000, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Plan 150 Usuarios', 'max_users' => 150, 'monthly_price' => 298000, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Plan 175 Usuarios', 'max_users' => 175, 'monthly_price' => 350000, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        Schema::table('institutions', function (Blueprint $table) {
            if (!Schema::hasColumn('institutions', 'subscription_plan_id')) {
                $table->foreignId('subscription_plan_id')->nullable()->after('monthly_fee')->constrained('subscription_plans')->nullOnDelete();
            }
            if (!Schema::hasColumn('institutions', 'max_users')) {
                $table->unsignedInteger('max_users')->default(100)->after('subscription_plan_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            if (Schema::hasColumn('institutions', 'subscription_plan_id')) {
                $table->dropConstrainedForeignId('subscription_plan_id');
            }
            if (Schema::hasColumn('institutions', 'max_users')) {
                $table->dropColumn('max_users');
            }
        });

        Schema::dropIfExists('subscription_plans');
    }
};
