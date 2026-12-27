<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            if (!Schema::hasColumn('quiz_attempts', 'institution_id')) {
                $table->unsignedBigInteger('institution_id')->nullable()->after('user_id');
            }
            if (!Schema::hasColumn('quiz_attempts', 'snapshot_quiz_title')) {
                $table->string('snapshot_quiz_title')->nullable()->after('recognition_download_enabled');
            }
            if (!Schema::hasColumn('quiz_attempts', 'snapshot_course_name')) {
                $table->string('snapshot_course_name')->nullable()->after('snapshot_quiz_title');
            }
            if (!Schema::hasColumn('quiz_attempts', 'snapshot_max_points')) {
                $table->decimal('snapshot_max_points', 8, 2)->nullable()->after('snapshot_course_name');
            }
            if (!Schema::hasColumn('quiz_attempts', 'snapshot_total_questions')) {
                $table->unsignedInteger('snapshot_total_questions')->nullable()->after('snapshot_max_points');
            }
            if (!Schema::hasColumn('quiz_attempts', 'snapshot_correct_count')) {
                $table->unsignedInteger('snapshot_correct_count')->nullable()->after('snapshot_total_questions');
            }
            if (!Schema::hasColumn('quiz_attempts', 'snapshot_show_score')) {
                $table->boolean('snapshot_show_score')->nullable()->after('snapshot_correct_count');
            }
        });

        // Cambiar FK de quiz_attempts.quiz_id de CASCADE a SET NULL y hacerla nullable
        // para conservar reportes y reconocimientos aunque se elimine el examen o curso
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropForeign(['quiz_id']);
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->unsignedBigInteger('quiz_id')->nullable()->change();
            $table->foreign('quiz_id')->references('id')->on('quizzes')->nullOnDelete();
        });

        // Rellenar snapshot histórico para todos los intentos existentes
        $attempts = \App\Models\QuizAttempt::with([
            'user',
            'quiz.activity.section.course',
            'quiz.questions',
            'answers',
        ])->get();

        foreach ($attempts as $att) {
            $att->update($att->buildHistoricalSnapshotData());
        }
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            foreach ([
                'institution_id',
                'snapshot_quiz_title',
                'snapshot_course_name',
                'snapshot_max_points',
                'snapshot_total_questions',
                'snapshot_correct_count',
                'snapshot_show_score',
            ] as $col) {
                if (Schema::hasColumn('quiz_attempts', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
