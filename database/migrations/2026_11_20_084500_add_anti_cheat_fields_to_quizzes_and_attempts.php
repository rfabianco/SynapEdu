<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->boolean('enable_anti_cheat')->default(true)->after('show_score_to_student');
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->integer('expelled_count')->default(0)->after('total_score');
            $table->string('last_expelled_reason')->nullable()->after('expelled_count');
            $table->timestamp('last_expelled_at')->nullable()->after('last_expelled_reason');
            $table->boolean('pending_expulsion_notice')->default(false)->after('last_expelled_at');
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropColumn([
                'expelled_count',
                'last_expelled_reason',
                'last_expelled_at',
                'pending_expulsion_notice',
            ]);
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn('enable_anti_cheat');
        });
    }
};
