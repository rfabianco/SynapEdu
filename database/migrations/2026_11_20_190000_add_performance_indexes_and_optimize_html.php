<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Support\HtmlMediaOptimizer;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Índices compuestos de alto rendimiento para consultas frecuentes
        Schema::table('users', function (Blueprint $table) {
            $table->index('institution_id', 'idx_users_institution');
        });

        Schema::table('course_categories', function (Blueprint $table) {
            $table->index(['institution_id', 'sort_order'], 'idx_categories_inst_order');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->index(['institution_id', 'is_published'], 'idx_courses_inst_pub');
            $table->index('category_id', 'idx_courses_category');
        });

        Schema::table('course_enrollments', function (Blueprint $table) {
            $table->index(['user_id', 'status'], 'idx_enrollments_user_status');
            $table->index(['course_id', 'role', 'status'], 'idx_enrollments_course_role');
        });

        Schema::table('course_sections', function (Blueprint $table) {
            $table->index(['course_id', 'order'], 'idx_sections_course_order');
        });

        Schema::table('course_activities', function (Blueprint $table) {
            $table->index(['course_section_id', 'type', 'order'], 'idx_activities_sec_type');
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->index(['quiz_id', 'user_id', 'status'], 'idx_attempts_quiz_user_status');
        });

        Schema::table('quiz_attempt_answers', function (Blueprint $table) {
            $table->index(['attempt_id', 'question_id'], 'idx_attempt_answers_pair');
        });

        Schema::table('student_quiz_payments', function (Blueprint $table) {
            $table->index(['quiz_id', 'user_id', 'status'], 'idx_quiz_payments_lookup');
            $table->index(['institution_id', 'status'], 'idx_quiz_payments_inst');
        });

        Schema::table('activity_completions', function (Blueprint $table) {
            $table->index(['user_id', 'course_activity_id'], 'idx_completions_user_act');
        });

        // 2. Extraer imágenes Base64 existentes en descripciones y preguntas a archivos estáticos en disco
        $activities = DB::table('course_activities')->where('description', 'like', '%data:image/%')->get(['id', 'description']);
        foreach ($activities as $act) {
            $cleaned = HtmlMediaOptimizer::clean($act->description);
            if ($cleaned !== $act->description) {
                DB::table('course_activities')->where('id', $act->id)->update(['description' => $cleaned]);
            }
        }

        $questions = DB::table('questions')
            ->where('question_text', 'like', '%data:image/%')
            ->orWhere('general_feedback', 'like', '%data:image/%')
            ->get(['id', 'question_text', 'general_feedback']);

        foreach ($questions as $q) {
            $cleanText = HtmlMediaOptimizer::clean($q->question_text);
            $cleanFb = HtmlMediaOptimizer::clean($q->general_feedback);
            DB::table('questions')->where('id', $q->id)->update([
                'question_text'    => $cleanText,
                'general_feedback' => $cleanFb,
            ]);
        }
    }

    public function down(): void
    {
        //
    }
};
