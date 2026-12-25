<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            if (!Schema::hasColumn('quizzes', 'parts_config')) {
                $table->json('parts_config')->nullable()->after('max_grade');
            }
        });

        Schema::table('quiz_questions', function (Blueprint $table) {
            if (!Schema::hasColumn('quiz_questions', 'part_number')) {
                $table->integer('part_number')->default(1)->after('question_id');
            }
            if (!Schema::hasColumn('quiz_questions', 'part_title')) {
                $table->string('part_title')->nullable()->after('part_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->dropColumn(['part_number', 'part_title']);
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn('parts_config');
        });
    }
};

