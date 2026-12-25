<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Categorías de Cursos (Jerárquico)
        Schema::create('course_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('course_categories')->nullOnDelete();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // 2. Cursos
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('course_categories')->nullOnDelete();
            $table->string('fullname');
            $table->string('shortname')->unique();
            $table->string('slug')->unique();
            $table->text('summary')->nullable();
            $table->string('cover_image')->nullable();
            $table->enum('format', ['topics', 'weeks'])->default('topics');
            $table->dateTime('start_date')->nullable();
            $table->dateTime('end_date')->nullable();
            $table->string('enrollment_key')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        // 3. Matriculaciones / Inscripciones de Cursos
        Schema::create('course_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role')->default('student'); // student, teacher, non_editing_teacher
            $table->string('status')->default('active'); // active, suspended, completed
            $table->timestamp('enrolled_at')->useCurrent();
            $table->timestamps();

            $table->unique(['course_id', 'user_id', 'role']);
        });

        // 4. Secciones / Temas del Curso
        Schema::create('course_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->integer('order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        // 5. Actividades y Recursos (Contenedor general polimórfico estilo Moodle)
        Schema::create('course_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_section_id')->constrained('course_sections')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type'); // assignment, quiz, resource, page, forum
            $table->nullableMorphs('actable'); // asignación polimórfica a tabla específica
            $table->integer('order')->default(0);
            $table->dateTime('due_date')->nullable();
            $table->decimal('max_score', 8, 2)->default(100.00);
            $table->boolean('is_visible')->default(true);
            $table->boolean('require_completion')->default(false);
            $table->timestamps();
        });

        // 6. Actividad: Tareas (Assignments)
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->dateTime('allow_submissions_from')->nullable();
            $table->dateTime('due_date')->nullable();
            $table->dateTime('cutoff_date')->nullable();
            $table->boolean('allow_online_text')->default(true);
            $table->boolean('allow_file_upload')->default(true);
            $table->integer('max_files')->default(3);
            $table->integer('max_file_size_mb')->default(50);
            $table->decimal('max_grade', 8, 2)->default(100.00);
            $table->timestamps();
        });

        // 7. Entregas de Tareas
        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status')->default('draft'); // draft, submitted, graded
            $table->longText('online_text')->nullable();
            $table->json('attachments')->nullable(); // array de rutas de archivos
            $table->decimal('grade', 8, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['assignment_id', 'user_id']);
        });

        // 8. Banco de Preguntas (Question Bank)
        Schema::create('question_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->nullable()->constrained('courses')->cascadeOnDelete();
            $table->string('name');
            $table->text('info')->nullable();
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('question_categories')->cascadeOnDelete();
            $table->string('name'); // Título descriptivo de la pregunta
            $table->longText('question_text');
            $table->enum('type', ['multiple_choice', 'true_false', 'short_answer', 'essay'])->default('multiple_choice');
            $table->decimal('default_mark', 8, 2)->default(1.00);
            $table->text('general_feedback')->nullable();
            $table->json('options'); // Opciones estructuradas, respuestas correctas y feedback por opción
            $table->timestamps();
        });

        // 9. Cuestionarios / Exámenes (Quizzes)
        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->dateTime('time_open')->nullable();
            $table->dateTime('time_close')->nullable();
            $table->integer('time_limit_minutes')->nullable(); // Límite de tiempo
            $table->integer('attempts_allowed')->default(1); // 0 = ilimitados
            $table->decimal('passing_score', 8, 2)->default(50.00);
            $table->boolean('shuffle_questions')->default(false);
            $table->boolean('shuffle_answers')->default(true);
            $table->decimal('max_grade', 8, 2)->default(100.00);
            $table->timestamps();
        });

        // Relación Quiz - Preguntas
        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->integer('order')->default(0);
            $table->decimal('max_mark', 8, 2)->default(1.00);
            $table->timestamps();
        });

        // Intentos de examen
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->integer('attempt_number')->default(1);
            $table->enum('status', ['in_progress', 'finished', 'abandoned'])->default('in_progress');
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();
            $table->decimal('total_score', 8, 2)->default(0.00);
            $table->timestamps();
        });

        // Respuestas de cada intento
        Schema::create('quiz_attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('quiz_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->json('student_response')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->decimal('score_awarded', 8, 2)->default(0.00);
            $table->text('feedback')->nullable();
            $table->timestamps();
        });

        // 10. Foros y Debates
        Schema::create('forums', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['general', 'news', 'q_and_a'])->default('general');
            $table->timestamps();
        });

        Schema::create('forum_discussions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forum_id')->constrained('forums')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name'); // Asunto del debate
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
        });

        Schema::create('forum_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discussion_id')->constrained('forum_discussions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('forum_posts')->cascadeOnDelete(); // Hilos anidados
            $table->string('subject');
            $table->longText('message');
            $table->timestamps();
        });

        // 11. Rastreo de Finalización (Completion Tracking)
        Schema::create('activity_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_activity_id')->constrained('course_activities')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['course_activity_id', 'user_id']);
        });

        // 12. Libro de Calificaciones (Gradebook)
        Schema::create('grade_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('item_name');
            $table->string('item_type'); // course, activity, manual
            $table->foreignId('course_activity_id')->nullable()->constrained('course_activities')->nullOnDelete();
            $table->decimal('weight', 5, 2)->default(1.00); // Ponderación / porcentaje
            $table->decimal('grademin', 8, 2)->default(0.00);
            $table->decimal('grademax', 8, 2)->default(100.00);
            $table->timestamps();
        });

        Schema::create('grade_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_item_id')->constrained('grade_items')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('final_grade', 8, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['grade_item_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grade_grades');
        Schema::dropIfExists('grade_items');
        Schema::dropIfExists('activity_completions');
        Schema::dropIfExists('forum_posts');
        Schema::dropIfExists('forum_discussions');
        Schema::dropIfExists('forums');
        Schema::dropIfExists('quiz_attempt_answers');
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('quizzes');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('question_categories');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('course_activities');
        Schema::dropIfExists('course_sections');
        Schema::dropIfExists('course_enrollments');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('course_categories');
    }
};

